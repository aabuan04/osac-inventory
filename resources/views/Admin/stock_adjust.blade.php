
@extends('layouts.admin_master')

@section('content')

<div class="card mb-4">

    <div class="card-header">

        <i class="fas fa-sliders-h mr-1"></i>
        Adjust Stock

    </div>

    <div class="card-body">

        @if (session('success'))

            <div class="alert alert-success">
                {{ session('success') }}
            </div>

        @endif

        @if ($errors->any())

            <div class="alert alert-danger">
                {{ $errors->first() }}
            </div>

        @endif

        <form method="POST"
              action="{{ route('stock.store') }}">

            @csrf

            <div class="form-row">

                <div class="form-group col-md-6">

                    <label>Product</label>

                    <select name="product_id"
                            class="form-control"
                            required>

                        <option value="">
                            Choose a product
                        </option>

                        @foreach ($products as $p)

                            <option
                                value="{{ $p->id }}"
                                {{ old('product_id', $selected) == $p->id ? 'selected' : '' }}>

                                {{ $p->name }}
                                (stock: {{ round((float) $p->stock, 2) }} {{ $p->unit }})

                            </option>

                        @endforeach

                    </select>

                </div>

                <div class="form-group col-md-3">

                    <label>Action</label>

                    <select name="action"
                            class="form-control"
                            required>

                        <option value="remove"
                            {{ old('action') == 'remove' ? 'selected' : '' }}>

                            Remove from stock

                        </option>

                        <option value="add"
                            {{ old('action') == 'add' ? 'selected' : '' }}>

                            Add to stock

                        </option>

                        <option value="count"
                            {{ old('action') == 'count' ? 'selected' : '' }}>

                            Set to counted quantity

                        </option>

                    </select>

                </div>

                <div class="form-group col-md-3">

                    <label>Quantity</label>

                    <input type="number"
                           step="0.01"
                           min="0"
                           name="quantity"
                           class="form-control"
                           value="{{ old('quantity') }}"
                           required>

                </div>

            </div>

            <div class="form-row">

                <div class="form-group col-md-3">

                    <label>Date</label>

                    <input type="date"
                           name="adjust_date"
                           class="form-control"
                           value="{{ old('adjust_date', date('Y-m-d')) }}"
                           max="{{ date('Y-m-d') }}"
                           required>

                </div>

                <div class="form-group col-md-3">

                    <label>Category</label>

                    <select name="category"
                            class="form-control"
                            required>

                        @foreach ([
                            'Damaged',
                            'Expired',
                            'Physical count',
                            'Other'
                        ] as $c)

                            <option value="{{ $c }}"
                                {{ old('category') == $c ? 'selected' : '' }}>

                                {{ $c }}

                            </option>

                        @endforeach

                    </select>

                </div>

                <div class="form-group col-md-6">

                    <label for="reason">

                        Reason
                        <small class="text-muted">
                            (optional)
                        </small>

                    </label>

                    <input type="text"
                           id="reason"
                           name="reason"
                           class="form-control"
                           maxlength="200"
                           placeholder="Enter additional remarks, if any"
                           value="{{ old('reason') }}">

                </div>

            </div>

            <button type="submit"
                    class="btn btn-success">

                <i class="fas fa-save mr-1"></i>
                Save Adjustment

            </button>

        </form>

    </div>

</div>

<div class="card mb-4">

    <div class="card-header">

        <i class="fas fa-history mr-1"></i>
        Recent Adjustments

    </div>

    <div class="card-body">

        <div class="table-responsive">

            <table class="table table-bordered table-sm mb-0">

                <thead>

                    <tr>

                        <th>Date</th>
                        <th>Product</th>

                        <th class="text-right">
                            Change
                        </th>

                        <th>Reason</th>
                        <th>By</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse ($recent as $m)

                        <tr>

                            <td>

                                {{ \Carbon\Carbon::parse($m->movement_date)->format('M d, Y') }}

                            </td>

                            <td>

                                <a href="{{ route('stock.history', $m->product_id) }}">

                                    {{ $m->product->name }}

                                </a>

                            </td>

                            <td class="text-right">

                                {{ $m->quantity > 0 ? '+' : '' }}{{ $m->quantity + 0 }}

                            </td>

                            <td>

                                {{ $m->reason ?: '-' }}

                            </td>

                            <td>

                                {{ optional($m->user)->name ?: '-' }}

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="5"
                                class="text-center text-muted">

                                No adjustments yet.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

</div>

@endsection
