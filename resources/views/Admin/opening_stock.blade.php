@extends('layouts.admin_master')
@section('content')
<div class="card mb-4">
    <div class="card-header"><i class="fas fa-box-open mr-1"></i> Opening Stock</div>
    <div class="card-body">
        @include('Admin.partials.messages')

        @if (!$start)
            <div class="alert alert-warning">Set the <b>System start date</b> first. Opening stock is dated on that day. An admin can set it in System Settings.</div>
        @else
            <p class="small text-muted">
                Type the counted quantity of each product on the start date
                (<b>{{ \Carbon\Carbon::parse($start)->format('M d, Y') }}</b>).
                Allowed only for products that have no stock movement yet. A new product name is created here with the unit you type.
                For a product that already has movements, use Adjust Stock instead.
            </p>

            <datalist id="osProducts">@foreach ($products as $p)<option value="{{ $p->name }}"></option>@endforeach</datalist>
            @include('Admin.partials.unit_list')

            <form method="POST" action="{{ route('opening.store') }}">
                @csrf
                <div class="table-responsive">
                    <table class="table table-bordered table-sm" style="max-width:760px">
                        <thead class="thead-light"><tr><th>Product name</th><th style="width:140px">Unit</th><th style="width:140px">Counted quantity</th></tr></thead>
                        <tbody data-lines>
                            @for ($i = 0; $i < max(10, count(old('rows', []))); $i++)
                                <tr>
                                    <td><input type="text" name="rows[{{ $i }}][name]" list="osProducts" autocomplete="off" class="form-control" value="{{ old('rows.' . $i . '.name') }}"></td>
                                    <td><input type="text" name="rows[{{ $i }}][unit]" list="unitList" autocomplete="off" class="form-control" value="{{ old('rows.' . $i . '.unit') }}"></td>
                                    <td><input type="number" step="0.01" min="0.01" name="rows[{{ $i }}][quantity]" class="form-control" value="{{ old('rows.' . $i . '.quantity') }}"></td>
                                </tr>
                            @endfor
                        </tbody>
                    </table>
                </div>
                <button type="submit" class="btn btn-success">Save opening stock</button>
            </form>
        @endif

        @if ($done->count())
            <h6 class="mt-4">Recently saved</h6>
            <div class="table-responsive">
                <table class="table table-sm table-bordered" style="max-width:760px">
                    <thead class="thead-light"><tr><th>Date</th><th>Product</th><th class="text-right">Quantity</th><th>By</th></tr></thead>
                    <tbody>
                        @foreach ($done as $m)
                            <tr>
                                <td class="text-nowrap">{{ \Carbon\Carbon::parse($m->movement_date)->format('M d, Y') }}</td>
                                <td>{{ optional($m->product)->name }}</td>
                                <td class="text-right">{{ rtrim(rtrim(number_format((float) $m->quantity, 2), '0'), '.') }}</td>
                                <td>{{ optional($m->user)->name }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
