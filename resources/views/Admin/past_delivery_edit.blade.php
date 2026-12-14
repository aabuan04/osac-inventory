@extends('layouts.admin_master')
@section('content')
<div class="card mb-4">
    <div class="card-header">
        <i class="fas fa-edit mr-1"></i> Edit Delivery Record
        <span class="badge badge-secondary ml-1">History only</span>
    </div>
    <div class="card-body">
        @include('Admin.partials.messages')
        <p class="small text-muted">Changes here do not affect stock, cash or supplier payables. Every change is saved in the Activity Log.</p>

        <form method="POST" action="{{ route('past.update', $row->id) }}">
            @csrf
            <div class="form-row">
                <div class="form-group col-md-5">
                    <label>Supplier</label>
                    <input type="text" name="supplier_name" list="editSuppliers" class="form-control" required autocomplete="off"
                           value="{{ old('supplier_name', optional($row->supplier)->name) }}">
                    <datalist id="editSuppliers">
                        @foreach ($suppliers as $s)
                            <option value="{{ $s->name }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div class="form-group col-md-3">
                    <label>Delivery date</label>
                    <input type="date" name="delivery_date" class="form-control" required max="{{ date('Y-m-d') }}"
                           value="{{ old('delivery_date', substr($row->delivery_date, 0, 10)) }}">
                </div>
                <div class="form-group col-md-4">
                    <label>Commodity</label>
                    <input type="text" name="commodity" class="form-control" required maxlength="150" value="{{ old('commodity', $row->commodity) }}">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group col-md-2">
                    <label>Unit (choose or type)</label>
                    <input type="text" name="unit" list="unitList" autocomplete="off" class="form-control" required placeholder="e.g. boxes, liters, bottles" value="{{ old('unit', $row->unit) }}">
                </div>
                <div class="form-group col-md-2">
                    <label>Quantity delivered</label>
                    <input type="number" step="0.01" min="0.01" name="delivered" class="form-control" required value="{{ old('delivered', $row->delivered + 0) }}">
                </div>
                <div class="form-group col-md-2">
                    <label>Unit price</label>
                    <input type="number" step="0.01" min="0" name="unit_price" class="form-control" required value="{{ old('unit_price', $row->unit_price + 0) }}">
                </div>
                <div class="form-group col-md-2">
                    <label>Sales (unit)</label>
                    <input type="number" step="0.01" min="0" name="sold_qty" class="form-control" required value="{{ old('sold_qty', $row->sold_qty + 0) }}">
                </div>
                <div class="form-group col-md-2">
                    <label>Sales (peso)</label>
                    <input type="number" step="0.01" min="0" name="sold_amount" class="form-control" placeholder="auto" value="{{ old('sold_amount', $row->sold_amount + 0) }}">
                </div>
                <div class="form-group col-md-2">
                    <label>Quantity left</label>
                    <input type="number" step="0.01" min="0" name="left_qty" class="form-control" placeholder="auto" value="{{ old('left_qty', $row->left_qty + 0) }}">
                </div>
            </div>
            <p class="small text-muted">To compute again from the other boxes, clear <b>Sales (peso)</b> (it becomes sales unit x unit price) and <b>Quantity left</b> (it becomes delivered - sold).</p>

            <div class="form-group">
                <label>Notes (optional)</label>
                <input type="text" name="notes" class="form-control" maxlength="200" value="{{ old('notes', $row->notes) }}">
            </div>
            <div class="form-group">
                <label>Reason for editing <small class="text-muted">(required if a quantity or a price changes)</small></label>
                <input type="text" name="reason" class="form-control" maxlength="200" value="{{ old('reason') }}">
            </div>

            <button type="submit" class="btn btn-success">Save Changes</button>
            <a href="{{ route('past.index') }}" class="btn btn-secondary">Cancel</a>
        </form>
        @include('Admin.partials.unit_list')
    </div>
</div>
@endsection