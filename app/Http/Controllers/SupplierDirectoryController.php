<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PastDelivery;
use App\Models\Receiving;
use App\Models\Supplier;
use Illuminate\Http\Request;
use App\Services\SupplierRegistry;

// Supplier Directory: the list of suppliers (name, association, address, contact). It does not touch stock or money.
class SupplierDirectoryController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->q);
        $year = preg_match('/^\d{4}$/', (string) $request->year) ? $request->year : '';
        $type = in_array($request->type, array_merge(Supplier::TYPES, ['unclassified']), true) ? $request->type : '';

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
            if ($year === '' || substr($date, 0, 4) === $year) {
                if (!isset($uniqueInYear[$sid])) { $stats[$sid] = ['deliveries' => 0, 'last' => $date]; }
                $stats[$sid]['deliveries']++;
                $stats[$sid]['last'] = max($stats[$sid]['last'], $date);
                $uniqueInYear[$sid] = true;
            }
        }

        $all = Supplier::orderBy('name')->get();

        $suppliers = $all->filter(function ($s) use ($q, $type, $year, $uniqueInYear) {
            return ($q === '' || stripos($s->supplier_code . ' ' . $s->name . ' ' . $s->association . ' ' . $s->address . ' ' . $s->contact_no, $q) !== false)
                && ($type === '' || ($type === 'unclassified' ? !$s->category_label : $s->category_label === $type))
                && ($year === '' || isset($uniqueInYear[$s->id]));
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
        $registry = app(SupplierRegistry::class);
        $data = $registry->validated($request);
        $supplier = $registry->save(new Supplier, $data);
        AuditLog::record('create', $supplier, null, $data, null);

        if ($request->expectsJson()) {
            return response()->json(['supplier' => $supplier->only(['id', 'name', 'address', 'contact_no', 'association']) + ['supplier_code' => $supplier->supplier_code, 'category' => $supplier->category_label]], 201);
        }

        return redirect()->route('supplier.directory')->with('success', 'Supplier added.');
    }

    public function edit($id)
    {
        return view('Admin.supplier_form', ['supplier' => Supplier::findOrFail($id)]);
    }

    public function update(Request $request, $id)
    {
        $supplier = Supplier::findOrFail($id);
        $registry = app(SupplierRegistry::class);
        $data = $registry->validated($request, $supplier->id);
        $old = $supplier->only(array_keys($data));
        $registry->save($supplier, $data);

        if ($old != $data) {
            AuditLog::record('update', $supplier, $old, $data, null);
        }

        return redirect()->route('supplier.directory')->with('success', 'Supplier saved.');
    }

}
