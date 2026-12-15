@extends('layouts.admin_master')
@section('content')
<div class="card mb-4">
    <div class="card-header"><i class="fas fa-dolly mr-1"></i> Pull Out</div>
    <div class="card-body">
        <p class="text-muted small">Use this when stock leaves without a sale (for example returned to the supplier). It lowers the stock and appears in the Remarks of the Monthly Sales Report.</p>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('pullout.store') }}">
            @csrf
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label>Product</label>
                    <select name="product_id" class="form-control" required>
                        <option value="">Choose a product</option>
                        @foreach ($products as $p)
                            <option value="{{ $p->id }}" {{ old('product_id', $selected) == $p->id ? 'selected' : '' }}>
                                {{ $p->name }} (stock: {{ round((float) $p->stock, 2) }} {{ $p->unit }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-3">
                    <label>Quantity</label>
                    <input type="number" step="0.01" min="0.01" name="quantity" class="form-control" value="{{ old('quantity') }}" required>
                </div>
                <div class="form-group col-md-3">
                    <label>Date</label>
                    <input type="date" name="pullout_date" class="form-control" value="{{ old('pullout_date', date('Y-m-d')) }}" max="{{ date('Y-m-d') }}" required>
                </div>
            </div>
            <div class="form-group">
                <label>Reason / Remarks (required)</label>
                <input type="text" name="reason" class="form-control" maxlength="200" value="{{ old('reason') }}" placeholder="Example: returned to supplier" required>
            </div>
            <button type="submit" class="btn btn-success">Save Pull Out</button>
        </form>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header">Recent Pull Outs</div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-sm mb-0">
                <thead><tr><th>Date</th><th>Product</th><th class="text-right">Quantity</th><th>Reason</th><th>By</th></tr></thead>
                <tbody>
                    @forelse ($recent as $m)
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($m->movement_date)->format('M d, Y') }}</td>
                            <td><a href="{{ route('stock.history', $m->product_id) }}">{{ $m->product->name }}</a></td>
                            <td class="text-right">{{ abs($m->quantity) + 0 }}</td>
                            <td>{{ $m->reason }}</td>
                            <td>{{ optional($m->user)->name ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted">No pull outs yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="text-muted small mt-2 mb-0">Entered by mistake? Use Adjust Stock to add the quantity back, with a reason.</p>
    </div>
</div>
@endsection
