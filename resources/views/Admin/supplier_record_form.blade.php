@extends('layouts.admin_master')
@section('content')
@php
    $r = $record;
    $v = function ($key, $default = '') use ($r) { return old($key, $default); };
@endphp
<div class="card mb-4">
    <div class="card-header"><i class="fas fa-truck mr-1"></i> {{ $r ? 'Edit Supplier Record' : 'Add Supplier Record' }}</div>
    <div class="card-body">
        @include('Admin.partials.messages')
        <p class="small text-muted">Type the line as written on the paper. This is history only: it does not add to stock and does not change money.</p>

        <form method="POST" action="{{ $r ? route('past.update', $r->id) : route('past.store') }}" style="max-width:820px">
            @csrf
            <div class="form-row">
                <div class="form-group col-md-8">
                    <label>Supplier</label>
                    <input type="text" name="supplier_name" list="recSuppliers" class="form-control" required autocomplete="off" autofocus value="{{ $v('supplier_name', $r ? $r->supplier->name : '') }}">
                    <datalist id="recSuppliers">@foreach ($suppliers as $s)<option value="{{ $s->name }}"></option>@endforeach</datalist>
                </div>
                <div class="form-group col-md-4">
                    <label>Delivery date</label>
                    <input type="date" name="delivery_date" class="form-control" required max="{{ date('Y-m-d') }}" value="{{ $v('delivery_date', $r ? substr($r->delivery_date, 0, 10) : session('last_past_date')) }}">
                </div>
            </div>
            @unless ($r)
                <div class="form-row">
                    <div class="form-group col-md-8"><label>Address <small class="text-muted">(optional)</small></label><input type="text" name="address" class="form-control" maxlength="200" value="{{ old('address') }}"></div>
                    <div class="form-group col-md-4"><label>Contact <small class="text-muted">(optional)</small></label><input type="text" name="contact_no" class="form-control" maxlength="50" value="{{ old('contact_no') }}"></div>
                </div>
            @endunless
            <div class="form-row">
                <div class="form-group col-md-8"><label>Commodity</label><input type="text" name="commodity" class="form-control" required maxlength="150" value="{{ $v('commodity', $r ? $r->commodity : '') }}"></div>
                <div class="form-group col-md-4"><label>Unit</label><input type="text" name="unit" list="unitList" autocomplete="off" class="form-control" required value="{{ $v('unit', $r ? $r->unit : '') }}"></div>
            </div>
            <div class="form-row">
                <div class="form-group col-md-3"><label>Quantity delivered</label><input type="number" step="0.01" min="0.01" name="delivered" class="form-control" required value="{{ $v('delivered', $r ? $r->delivered + 0 : '') }}"></div>
                <div class="form-group col-md-3"><label>Unit price</label><input type="number" step="0.01" min="0" name="unit_price" class="form-control" required value="{{ $v('unit_price', $r ? $r->unit_price + 0 : '') }}"></div>
                <div class="form-group col-md-3"><label>Sales (unit)</label><input type="number" step="0.01" min="0" name="sold_qty" class="form-control" required value="{{ $v('sold_qty', $r ? $r->sold_qty + 0 : '') }}"></div>
                <div class="form-group col-md-3"><label>Sales (peso)</label><input type="number" step="0.01" min="0" name="sold_amount" class="form-control" placeholder="auto" value="{{ $v('sold_amount', $r ? $r->sold_amount + 0 : '') }}"></div>
            </div>
            <div class="form-row">
                <div class="form-group col-md-3"><label>Quantity left</label><input type="number" step="0.01" min="0" name="left_qty" class="form-control" placeholder="auto" value="{{ $v('left_qty', $r ? $r->left_qty + 0 : '') }}"></div>
                <div class="form-group col-md-9"><label>Notes <small class="text-muted">(optional, for example "Paid in full June 4")</small></label><input type="text" name="notes" class="form-control" maxlength="200" value="{{ $v('notes', $r ? $r->notes : '') }}"></div>
            </div>
            <p class="small text-muted">Leave Sales (peso) blank to use sales unit x unit price. Leave Quantity left blank to use delivered - sold.</p>
            @if ($r)
                <div class="form-group">
                    <label>Reason for editing <small class="text-muted">(required if quantities or prices change)</small></label>
                    <input type="text" name="reason" class="form-control" maxlength="200" value="{{ old('reason') }}">
                </div>
            @endif
            <button type="submit" class="btn btn-success">Save</button>
            @unless ($r)
                <button type="submit" name="again" value="1" class="btn btn-outline-success">Save and add another</button>
            @endunless
            <a href="{{ route('past.index') }}" class="btn btn-secondary">Cancel</a>
        </form>
        @include('Admin.partials.unit_list')
    </div>
</div>
@endsection
