@extends('layouts.admin_master')
@section('content')
@php
    $actions = ['edit' => 'Edited', 'void' => 'Voided', 'delete' => 'Deleted', 'adjust' => 'Adjusted stock', 'paid' => 'Marked as paid', 'payment' => 'Recorded payment', 'payment_void' => 'Voided payment', 'price_override' => 'Changed selling price'];
    $routes = ['Sale' => 'sale.show', 'Receiving' => 'receiving.show', 'Product' => 'stock.history', 'Supplier' => 'supplier.show', 'CashAdvance' => 'advance.show'];
    $names = ['CashAdvance' => 'Cash Advance', 'CashOpening' => 'Opening Cash'];
@endphp
<div class="card mb-4">
    <div class="card-header"><i class="fas fa-history mr-1"></i> Activity Log</div>
    <div class="card-body">
        <form method="GET" action="{{ route('audit.index') }}" class="form-inline mb-3">
            <label class="mr-2">Show</label>
            <select name="type" class="form-control mr-2">
                <option value="">All records</option>
                @foreach (['Sale', 'Receiving', 'Product', 'Supplier', 'Expense', 'CashAdvance', 'CashOpening'] as $t)
                    <option value="{{ $t }}" {{ $type == $t ? 'selected' : '' }}>{{ $names[$t] ?? $t }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-primary">Filter</button>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-sm">
                <thead><tr><th>Date and time</th><th>User</th><th>Action</th><th>Record</th><th>Reason</th><th>Details</th></tr></thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td>{{ $log->created_at->format('M d, Y h:i A') }}</td>
                            <td>{{ optional($log->user)->name ?: '-' }}</td>
                            <td>{{ $actions[$log->action] ?? $log->action }}</td>
                            <td>
                                @php
                                    $label = $log->model == 'Product'
                                        ? ($log->old_values['product'] ?? 'Product #' . $log->model_id)
                                        : ($names[$log->model] ?? $log->model) . ' #' . $log->model_id;
                                @endphp
                                @if (isset($routes[$log->model]))
                                    <a href="{{ route($routes[$log->model], $log->model_id) }}">{{ $label }}</a>
                                @else
                                    {{ $label }}
                                @endif
                            </td>
                            <td>{{ $log->reason ?: '-' }}</td>
                            <td>
                                <details>
                                    <summary>View</summary>
                                    @foreach (['Before' => $log->old_values, 'After' => $log->new_values] as $label => $values)
                                        @if ($values)
                                            <div class="mt-1"><b>{{ $label }}</b></div>
                                            @foreach ($values as $key => $value)
                                                <div class="small">{{ ucfirst(str_replace('_', ' ', $key)) }}: {{ $value === null || $value === '' ? '-' : $value }}</div>
                                            @endforeach
                                        @endif
                                    @endforeach
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted">No activity yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $logs->links('pagination::bootstrap-4') }}
    </div>
</div>
@endsection
