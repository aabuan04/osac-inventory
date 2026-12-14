<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PastDelivery;
use App\Models\Receiving;
use App\Models\Supplier;
use Illuminate\Http\Request;

// Supplier Directory: the list of suppliers (name, association, address, contact). It does not touch stock or money.
class SupplierDirectoryController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->q);
        $year = preg_match('/^\d{4}$/', (string) $request->year) ? $request->year : '';
        $type = in_array($request->type, Supplier::TYPES) ? $request->type : '';

        // Deliveries per supplier: normal receivings plus past deliveries kept as history
        $deliveries = [];
        $years = [];

        foreach (Receiving::where('status', 'active')->get(['supplier_id', 'received_date']) as $r) {
            $deliveries[] = [$r->supplier_id, substr($r->received_date, 0, 10)];
        }
        foreach (PastDelivery::active()->get(['supplier_id', 'delivery_date']) as $p) {
            $deliveries[] = [$p->supplier_id, substr($p->delivery_date, 0, 10)];
        }

        $stats = [];
        $uniqueInYear = [];
        foreach ($deliveries as list($sid, $date)) {
            $years[substr($date, 0, 4)] = true;
            if (!isset($stats[$sid])) {
                $stats[$sid] = ['deliveries' => 0, 'last' => $date];
            }
            $stats[$sid]['deliveries']++;
            $stats[$sid]['last'] = max($stats[$sid]['last'], $date);
            if ($year === '' || substr($date, 0, 4) === $year) {
                $uniqueInYear[$sid] = true;
            }
        }

        $all = Supplier::orderBy('name')->get();

        $suppliers = $all->filter(function ($s) use ($q, $type) {
            return ($q === '' || stripos($s->name . ' ' . $s->association . ' ' . $s->address, $q) !== false)
                && ($type === '' || $s->type === $type);
        })->values();

        krsort($years);

        return view('Admin.supplier_directory', [
            'suppliers' => $suppliers, 'stats' => $stats, 'q' => $q, 'year' => $year, 'type' => $type, 'years' => array_keys($years),
            'total' => $all->count(), 'unique' => count($uniqueInYear),
        ]);
    }

    public function create()
    {
        return view('Admin.supplier_form', ['supplier' => null]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, null);
        $supplier = Supplier::create($data);
        AuditLog::record('create', $supplier, null, $data, null);

        return redirect()->route('supplier.directory')->with('success', 'Supplier added.');
    }

    public function edit($id)
    {
        return view('Admin.supplier_form', ['supplier' => Supplier::findOrFail($id)]);
    }

    public function update(Request $request, $id)
    {
        $supplier = Supplier::findOrFail($id);
        $data = $this->validated($request, $supplier->id);
        $old = $supplier->only(array_keys($data));
        $supplier->update($data);

        if ($old != $data) {
            AuditLog::record('update', $supplier, $old, $data, null);
        }

        return redirect()->route('supplier.directory')->with('success', 'Supplier saved.');
    }

    private function validated(Request $request, $ignoreId)
    {
        $request->merge(['name' => trim((string) $request->name)]);

        $request->validate([
            'name'        => ['required', 'string', 'max:150', function ($attr, $value, $fail) use ($ignoreId) {
                $exists = Supplier::whereRaw('LOWER(name) = ?', [strtolower($value)])->when($ignoreId, function ($q) use ($ignoreId) { $q->where('id', '!=', $ignoreId); })->exists();
                if ($exists) {
                    $fail('A supplier with this name already exists.');
                }
            }],
            'association' => 'nullable|string|max:150',
            'address'     => 'nullable|string|max:200',
            'contact_no'  => 'nullable|string|max:50',
            'type'        => ['nullable', \Illuminate\Validation\Rule::in(Supplier::TYPES)],
        ]);

        return [
            'name' => $request->name, 'association' => $request->association ?: null,
            'address' => $request->address ?: null, 'contact_no' => $request->contact_no ?: null,
            'type' => $request->type ?: null,
        ];
    }
}
