<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PastDelivery;
use App\Models\Supplier;
use App\Services\PastDeliveryService;
use App\Services\SupplierRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Supplier Records: delivery records typed straight from the paper, as history only.
// They never change stock or cash. They show on the supplier's Inventory Control Sheet.
class PastDeliveryController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->q);
        $supplierId = (int) $request->supplier_id;
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->month) ? $request->month : '';
        $status = in_array($request->status, ['void', 'all']) ? $request->status : 'active';

        $base = PastDelivery::with('supplier', 'user')
            ->when($supplierId > 0, function ($query) use ($supplierId) { $query->where('supplier_id', $supplierId); })
            ->when($status === 'active', function ($query) { $query->whereNull('voided_at'); })
            ->when($status === 'void', function ($query) { $query->whereNotNull('voided_at'); })
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('commodity', 'like', "%{$q}%")->orWhereHas('supplier', function ($s) use ($q) { $s->where('name', 'like', "%{$q}%"); });
                });
            })
            ->when($month !== '', function ($query) use ($month) {
                $query->whereDate('delivery_date', '>=', $month . '-01')->whereDate('delivery_date', '<=', date('Y-m-t', strtotime($month . '-01')));
            });

        $active = (clone $base)->whereNull('voided_at')->get();
        $tiles = [
            'records' => $active->count(), 'suppliers' => $active->pluck('supplier_id')->unique()->count(),
            'sales' => round((float) $active->sum('sold_amount'), 2),
        ];

        $rows = $base->orderByDesc('delivery_date')->orderByDesc('id')->paginate(30)->appends($request->only('q', 'month', 'status', 'supplier_id'));

        $months = PastDelivery::selectRaw("substr(delivery_date, 1, 7) as m")->distinct()->orderByDesc('m')->pluck('m');

        return view('Admin.supplier_records', compact('rows', 'q', 'month', 'months', 'status', 'tiles', 'supplierId'));
    }

    public function create()
    {
        return view('Admin.supplier_record_form', ['record' => null, 'selectedSupplierId' => (int) request('supplier_id'), 'suppliers' => Supplier::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $this->validateRecord($request);
        $service = app(PastDeliveryService::class);
        $n = $service->numbers($this->numbersInput($request));

        $supplierId = DB::transaction(function () use ($request, $service, $n) {
            $supplier = app(SupplierRegistry::class)->fromRequest($request);
            $service->create($supplier, $request->delivery_date, $request->commodity, $request->unit, $n, $request->notes);
            return $supplier->id;
        });

        $request->session()->put('last_past_date', $request->delivery_date);

        // "Save and add another" keeps the supplier and date, so a paper with many items is quick to enter
        if ($request->again) {
            return redirect()->route('past.create')->withInput(['supplier_id' => $supplierId] + $request->only('supplier_name', 'delivery_date'))->with('success', 'Record saved. Add the next one.');
        }

        return redirect()->route('past.index')->with('success', 'Record saved (history only: stock and money are not changed).');
    }

    public function edit($id)
    {
        return view('Admin.supplier_record_form', ['record' => PastDelivery::with('supplier')->findOrFail($id), 'suppliers' => Supplier::orderBy('name')->get()]);
    }

    public function update(Request $request, $id)
    {
        $this->validateRecord($request);
        $service = app(PastDeliveryService::class);
        $n = $service->numbers($this->numbersInput($request));

        DB::transaction(function () use ($request, $service, $n, $id) {
            $row = PastDelivery::with('supplier')->lockForUpdate()->findOrFail($id);

            if ($row->voided_at) {
                throw ValidationException::withMessages(['supplier_name' => 'A voided record cannot be edited.']);
            }

            $supplier = app(SupplierRegistry::class)->fromRequest($request);

            $snap = function ($supplierName, $date, $commodity, $unit, $d, $p, $s, $a, $l, $notes) {
                return ['supplier' => $supplierName, 'date' => $date, 'commodity' => $commodity, 'unit' => $unit, 'delivered' => (float) $d,
                    'unit price' => (float) $p, 'sold' => (float) $s, 'sold amount' => (float) $a, 'left' => (float) $l, 'notes' => $notes ?: null];
            };

            $old = $snap(optional($row->supplier)->name, substr($row->delivery_date, 0, 10), $row->commodity, $row->unit, $row->delivered, $row->unit_price, $row->sold_qty, $row->sold_amount, $row->left_qty, $row->notes);
            $new = $snap($supplier->name, $request->delivery_date, trim($request->commodity), trim($request->unit), $n['delivered'], $n['price'], $n['sold'], $n['amount'], $n['left'], $request->notes);

            if ($old == $new) {
                return;
            }

            // Quantities and prices need a reason
            $numbersChanged = array_diff_key($old, array_flip(['supplier', 'date', 'commodity', 'unit', 'notes'])) != array_diff_key($new, array_flip(['supplier', 'date', 'commodity', 'unit', 'notes']));
            if ($numbersChanged && trim((string) $request->reason) === '') {
                throw ValidationException::withMessages(['reason' => 'Please write the reason for changing the quantities or prices.']);
            }

            $row->update([
                'supplier_id' => $supplier->id, 'delivery_date' => $request->delivery_date, 'commodity' => trim($request->commodity), 'unit' => trim($request->unit),
                'delivered' => $n['delivered'], 'unit_price' => $n['price'], 'sold_qty' => $n['sold'], 'sold_amount' => $n['amount'],
                'left_qty' => $n['left'], 'notes' => $request->notes ?: null,
            ]);

            AuditLog::record('update', $row, $old, $new, trim((string) $request->reason) ?: null);
        });

        return redirect()->route('past.index')->with('success', 'Record saved.');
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

        return back()->with('success', 'The record has been voided.');
    }

    private function validateRecord(Request $request)
    {
        $request->merge(['supplier_name' => trim((string) $request->supplier_name), 'commodity' => trim((string) $request->commodity)]);

        $request->validate(app(SupplierRegistry::class)->selectionRules() + [
            'delivery_date' => 'required|date|before_or_equal:today',
            'commodity'     => 'required|string|max:150',
            'unit'          => 'required|string|max:50',
            'delivered'     => 'required|numeric|min:0.01',
            'unit_price'    => 'required|numeric|min:0',
            'sold_qty'      => 'required|numeric|min:0',
            'sold_amount'   => 'nullable|numeric|min:0',
            'left_qty'      => 'nullable|numeric|min:0',
            'address'       => 'nullable|string|max:200',
            'contact_no'    => 'nullable|string|max:50',
            'notes'         => 'nullable|string|max:200',
            'reason'        => 'nullable|string|max:200',
        ]);
    }

    private function numbersInput(Request $request)
    {
        return ['delivered' => $request->delivered, 'sold_qty' => $request->sold_qty, 'unit_price' => $request->unit_price,
            'sold_amount' => $request->sold_amount, 'left_qty' => $request->left_qty];
    }
}
