@php
    $selectedId = old('supplier_id', $selectedSupplierId ?? null);
    $supplierOptions = $suppliers->map(function ($s) {
        return $s->only(['id', 'name', 'address', 'contact_no', 'association']) + [
            'supplier_code' => $s->supplier_code, 'category' => $s->category_label,
        ];
    })->values();
    $selectedSupplier = $supplierOptions->first(function ($s) use ($selectedId) {
        return (string) $s['id'] === (string) $selectedId;
    });
@endphp
<div data-supplier-picker>
    <input type="hidden" name="supplier_id" value="{{ $selectedId }}" data-supplier-id>
    <input type="hidden" name="supplier_inline" value="1">
    <input type="hidden" name="supplier_details_edit" value="{{ old('supplier_details_edit', 0) }}" data-supplier-edited>
    <div class="form-group">
        <label for="supplier-name">Name of Supplier</label>
        <input type="text" id="supplier-name" name="supplier_name" list="supplier-name-list" class="form-control" autocomplete="off" maxlength="150" aria-required="true" aria-describedby="supplier-name-status" data-supplier-name value="{{ old('supplier_name', $selectedSupplier['name'] ?? '') }}" placeholder="Type or select supplier name">
        <datalist id="supplier-name-list">
            @foreach ($supplierOptions as $s)
                <option value="{{ $s['name'] }}" label="{{ $s['supplier_code'] }}"></option>
            @endforeach
        </datalist>
        <small id="supplier-name-status" class="form-text text-muted" data-supplier-status aria-live="polite">Type a supplier name or select an existing supplier.</small>
    </div>
    <div class="form-group" data-supplier-category-group>
        <label for="supplier-category">Supplier Category (new supplier)</label>
        <select name="supplier_type" id="supplier-category" class="form-control" data-supplier-category>
            <option value="">Choose category</option>
            @foreach (\App\Models\Supplier::TYPES as $t)
                <option value="{{ $t }}" {{ old('supplier_type') === $t ? 'selected' : '' }}>{{ $t }}</option>
            @endforeach
        </select>
    </div>
    @foreach (['address' => ['Address', 200], 'contact_no' => ['Tel. / Mobile No.', 50], 'association' => ['Name of Association/Cooperative', 150]] as $key => $detail)
        <div class="form-group">
            <label for="supplier-{{ $key }}">{{ $detail[0] }}</label>
            <input type="{{ $key === 'contact_no' ? 'tel' : 'text' }}" id="supplier-{{ $key }}" name="{{ $key }}" class="form-control" maxlength="{{ $detail[1] }}" value="{{ old($key, $selectedSupplier[$key] ?? '') }}" data-supplier-detail="{{ $key }}">
        </div>
    @endforeach
    <script type="application/json" data-supplier-data>{!! json_encode($supplierOptions, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
</div>
