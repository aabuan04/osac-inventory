@extends('layouts.admin_master')
@section('content')
<div class="card mb-4">
    <div class="card-header"><i class="fas fa-address-card mr-1"></i> {{ $supplier ? 'Edit Supplier' : 'Add Supplier' }}</div>
    <div class="card-body">
        @include('Admin.partials.messages')
        <form method="POST" action="{{ $supplier ? route('supplier.update', $supplier->id) : route('supplier.store') }}" style="max-width:620px">
            @csrf
            @if ($supplier)<p class="text-muted">Supplier ID: <b>{{ $supplier->supplier_code }}</b></p>@endif
            <div class="form-group">
                <label>Supplier name</label>
                <input type="text" name="name" class="form-control" maxlength="150" required value="{{ old('name', optional($supplier)->name) }}">
            </div>
            <div class="form-group">
                <label>Supplier category</label>
                <select name="type" class="form-control" required>
                    <option value="">Choose category</option>
                    @foreach (\App\Models\Supplier::TYPES as $t)
                        <option value="{{ $t }}" {{ old('type', optional($supplier)->category_label) === $t ? 'selected' : '' }}>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label>Name of Association/Cooperative</label>
                <input type="text" name="association" class="form-control" maxlength="150" value="{{ old('association', optional($supplier)->association) }}">
            </div>
            <div class="form-group">
                <label>Address</label>
                <input type="text" name="address" class="form-control" maxlength="200" value="{{ old('address', optional($supplier)->address) }}">
            </div>
            <div class="form-group">
                <label>Telephone/Mobile Number</label>
                <input type="text" name="contact_no" class="form-control" maxlength="50" value="{{ old('contact_no', optional($supplier)->contact_no) }}">
            </div>
            <button type="submit" class="btn btn-success">Save</button>
            <a href="{{ route('supplier.directory') }}" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>
@endsection
