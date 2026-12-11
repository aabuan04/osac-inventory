<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PastDelivery;
use App\Models\Supplier;
use App\Services\PastDeliveryDuplicates;
use App\Services\PastDeliveryService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PastDeliveryController extends Controller
{
    // Delivery Records: list first, with search, month and supplier filters, and totals for what is shown.
    // Records are history only. They never change stock, cash or supplier payables.
    public function index(Request $request)
    {
        $suppliers = Supplier::orderBy('name')->get();
        $q = trim((string) $request->q);
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->month) ? (string) $request->month : '';
        $supplierId = (int) $request->supplier_id;

        $base = PastDelivery::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('commodity', 'like', "%{$q}%")
                        ->orWhere('notes', 'like', "%{$q}%")
                        ->orWhereHas('supplier', function ($s) use ($q) {
                            $s->where('name', 'like', "%{$q}%");
                        });
                });
            })
            ->when($month !== '', function ($query) use ($month) {
                $start = Carbon::createFromFormat('Y-m-d', $month . '-01')->startOfMonth();
                $query->whereBetween('delivery_date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()]);
            })
            ->when($supplierId > 0, function ($query) use ($supplierId) {
                $query->where('supplier_id', $supplierId);
            });

        // Totals for the filtered records (voided lines are not counted)
        $totals = (clone $base)->active()
            ->selectRaw('COUNT(*) as row_count, COALESCE(SUM(delivered * unit_price), 0) as delivered_value, COALESCE(SUM(sold_amount), 0) as sold_total')
            ->first();

        $rows = (clone $base)->with('supplier', 'user')
            ->orderByDesc('delivery_date')->orderByDesc('id')
            ->paginate(30)
            ->appends($request->only('q', 'month', 'supplier_id'));

        $monthLabel = $month !== '' ? Carbon::createFromFormat('Y-m-d', $month . '-01')->format('F Y') : null;

        return view('Admin.past_deliveries', compact('suppliers', 'rows', 'q', 'month', 'supplierId', 'totals', 'monthLabel'));
    }

    // Quick one-line save (kept for compatibility). The normal way to add records is New Receiving > Old record.
    public function store(Request $request)
    {
        $request->merge(['supplier_name' => trim((string) $request->supplier_name), 'commodity' => trim((string) $request->commodity)]);

        $request->validate($this->rules());

        $service = app(PastDeliveryService::class);
        $n = $service->numbers($this->lineFrom($request));

        DB::transaction(function () use ($request, $service, $n) {
            $supplier = $service->supplier($request->supplier_name);
            $service->create($supplier, $request->delivery_date, $request->commodity, $request->unit, $n, $request->notes);
        });

        $request->session()->put('last_past_date', $request->delivery_date);

        return redirect()->route('past.index')->with('success', 'Delivery record saved (history only: stock and money are not changed).');
    }

    public function edit($id)
    {
        $row = PastDelivery::with('supplier')->findOrFail($id);

        if ($row->voided_at) {
            return redirect()->route('past.index')->withErrors(['void' => 'A voided record cannot be edited.']);
        }

        $suppliers = Supplier::orderBy('name')->get();

        return view('Admin.past_delivery_edit', compact('row', 'suppliers'));
    }

    public function update(Request $request, $id)
    {
        $request->merge(['supplier_name' => trim((string) $request->supplier_name), 'commodity' => trim((string) $request->commodity)]);

        $request->validate($this->rules() + ['reason' => 'nullable|string|max:200']);

        $service = app(PastDeliveryService::class);
        $n = $service->numbers($this->lineFrom($request));

        DB::transaction(function () use ($request, $service, $n, $id) {
            $row = PastDelivery::lockForUpdate()->findOrFail($id);
            $row->load('supplier');

            if ($row->voided_at) {
                throw ValidationException::withMessages(['reason' => 'A voided record cannot be edited.']);
            }

            $before = $this->snapshot($row);

            $supplier = $service->supplier($request->supplier_name);
            $row->update([
                'supplier_id'   => $supplier->id,
                'delivery_date' => $request->delivery_date,
                'commodity'     => trim($request->commodity),
                'unit'          => trim($request->unit),
                'delivered'     => $n['delivered'],
                'unit_price'    => $n['price'],
                'sold_qty'      => $n['sold'],
                'sold_amount'   => $n['amount'],
                'left_qty'      => $n['left'],
                'notes'         => $request->notes ?: null,
            ]);
            $row->load('supplier');

            $after = $this->snapshot($row);

            if ($before == $after) {
                return;
            }

            // Changing a quantity or a price needs a reason, like the other edit forms
            foreach (['delivered', 'unit_price', 'sold_qty', 'sold_amount', 'left_qty'] as $key) {
                if ($before[$key] != $after[$key] && trim((string) $request->reason) === '') {
                    throw ValidationException::withMessages(['reason' => 'Please write the reason for changing a quantity or a price.']);
                }
            }

            AuditLog::record('edit', $row, $before, $after, $request->reason);
        });

        $warnings = app(PastDeliveryDuplicates::class)->find($request->supplier_name, $request->delivery_date, [$request->commodity], $id);

        return redirect()->route('past.index')->with('success', 'Delivery record updated.')->with('warnings', $warnings);
    }

    public function void(Request $request, $id)
    {
        $request->validate(['void_reason' => 'required|string|max:200']);

        DB::transaction(function () use ($request, $id) {
            $row = PastDelivery::lockForUpdate()->findOrFail($id);

            if (!$row->voided_at) {
                $row->markVoid($request->void_reason);
                AuditLog::record('void', $row, [
                    'supplier' => optional($row->supplier)->name, 'date' => substr($row->delivery_date, 0, 10), 'commodity' => $row->commodity,
                ], null, $request->void_reason);
            }
        });

        return back()->with('success', 'The delivery record has been voided.');
    }

    private function rules()
    {
        return [
            'supplier_name' => 'required|string|max:150',
            'delivery_date' => 'required|date|before_or_equal:today',
            'commodity'     => 'required|string|max:150',
            'unit'          => 'required|string|max:50',
            'delivered'     => 'required|numeric|min:0.01',
            'unit_price'    => 'required|numeric|min:0',
            'sold_qty'      => 'required|numeric|min:0',
            'sold_amount'   => 'nullable|numeric|min:0',
            'left_qty'      => 'nullable|numeric|min:0',
            'notes'         => 'nullable|string|max:200',
        ];
    }

    private function lineFrom(Request $request)
    {
        return [
            'delivered'   => $request->delivered,
            'sold_qty'    => $request->sold_qty,
            'unit_price'  => $request->unit_price,
            'sold_amount' => $request->sold_amount,
            'left_qty'    => $request->left_qty,
        ];
    }

    private function snapshot(PastDelivery $row)
    {
        return [
            'supplier'    => optional($row->supplier)->name,
            'date'        => substr($row->delivery_date, 0, 10),
            'commodity'   => $row->commodity,
            'unit'        => $row->unit,
            'delivered'   => round((float) $row->delivered, 2),
            'unit_price'  => round((float) $row->unit_price, 2),
            'sold_qty'    => round((float) $row->sold_qty, 2),
            'sold_amount' => round((float) $row->sold_amount, 2),
            'left_qty'    => round((float) $row->left_qty, 2),
            'notes'       => $row->notes,
        ];
    }
}