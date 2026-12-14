<?php

namespace App\Services;

use App\Models\Supplier;
use App\Models\AuditLog;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SupplierRegistry
{
    public function matches($name)
    {
        $key = Supplier::nameKey($name);
        return Supplier::withTrashed()->where(function ($query) use ($key) {
            $query->where('name_key', $key)->orWhereNull('name_key');
        })->get()->filter(function ($supplier) use ($key) {
            return Supplier::nameKey($supplier->name) === $key;
        })->values();
    }

    public function validated(Request $request, $ignoreId = null)
    {
        if (is_string($request->input('name'))) {
            $request->merge(['name' => Supplier::normalizeName($request->input('name'))]);
        }
        $data = $request->validate([
            'name' => ['bail', 'required', 'string', 'max:150', function ($attribute, $value, $fail) use ($ignoreId) {
                if ($this->matches($value)->contains(function ($s) use ($ignoreId) { return $s->id != $ignoreId; })) {
                    $fail('A supplier with this name already exists (including archived records). Select the existing supplier.');
                }
            }],
            'type' => ['required', Rule::in(Supplier::TYPES)],
            'association' => 'nullable|string|max:150',
            'address' => 'nullable|string|max:200',
            'contact_no' => 'nullable|string|max:50',
        ]);
        return $data + ['association' => null, 'address' => null, 'contact_no' => null];
    }

    public function save(Supplier $supplier, array $data)
    {
        try {
            $supplier->fill($data)->save();
        } catch (QueryException $e) {
            if ($this->matches($data['name'])->contains(function ($s) use ($supplier) { return $s->id != $supplier->id; })) {
                throw ValidationException::withMessages(['name' => 'This supplier already exists.']);
            }
            throw $e;
        }
        return $supplier;
    }

    public function selectionRules()
    {
        return [
            'supplier_id' => ['nullable', 'required_without:supplier_name', 'integer', Rule::exists('suppliers', 'id')->whereNull('deleted_at')],
            // Old import clients and existing automated tests may still submit a name.
            'supplier_name' => 'nullable|required_without:supplier_id|string|max:150',
            'supplier_inline' => 'nullable|boolean',
            'supplier_details_edit' => 'nullable|boolean',
            'supplier_type' => ['nullable', Rule::in(Supplier::TYPES)],
            'address' => 'nullable|string|max:200',
            'contact_no' => 'nullable|string|max:50',
            'association' => 'nullable|string|max:150',
        ];
    }

    public function fromRequest(Request $request)
    {
        $inline = $request->boolean('supplier_inline');
        $name = Supplier::normalizeName($request->input('supplier_name'));
        if ($request->filled('supplier_id')) {
            $supplier = Supplier::findOrFail($request->supplier_id);
            if ($inline && Supplier::nameKey($name) !== Supplier::nameKey($supplier->name)) {
                throw ValidationException::withMessages(['supplier_name' => 'Supplier name does not match the selected record.']);
            }
        } else {
            $matches = $this->matches($name);
            if ($matches->count() > 1 || ($matches->count() === 1 && $matches->first()->trashed())) {
                throw ValidationException::withMessages(['supplier_name' => 'This name is ambiguous or archived. Review it in Suppliers.']);
            }
            $supplier = $matches->first();
        }
        if ($supplier) {
            if ($inline && $request->boolean('supplier_details_edit')) {
                $data = $request->only('address', 'contact_no', 'association');
                $old = $supplier->only(array_keys($data));
                if ($old != $data) {
                    $this->save($supplier, ['name' => $supplier->name] + $data);
                    AuditLog::record('update', $supplier, $old, $data, 'Supplier details updated from transaction.');
                }
            }
            return $supplier;
        }
        if (!$inline) {
            return $this->byLegacyName($name, $request->only('address', 'contact_no', 'association'));
        }
        if (!$request->filled('supplier_type')) {
            throw ValidationException::withMessages(['supplier_type' => 'Select FCA, MSME or Individual for the new supplier.']);
        }
        $data = ['name' => $name, 'type' => $request->supplier_type] + $request->only('address', 'contact_no', 'association');
        $supplier = $this->save(new Supplier, $data);
        AuditLog::record('create', $supplier, null, $data, 'Supplier registered from transaction.');
        return $supplier;
    }

    public function byLegacyName($name, array $details = [])
    {
        $matches = $this->matches($name);
        if ($matches->count() > 1 || ($matches->count() === 1 && $matches->first()->trashed())) {
            throw ValidationException::withMessages(['supplier_name' => 'Select an active supplier by ID; this name is ambiguous or archived.']);
        }
        if ($matches->isNotEmpty()) {
            // Never silently overwrite master data from a transaction form.
            return $matches->first();
        }
        $data = ['name' => Supplier::normalizeName($name)] + array_intersect_key($details, array_flip(['address', 'contact_no', 'association']));
        return $this->save(new Supplier, $data);
    }
}
