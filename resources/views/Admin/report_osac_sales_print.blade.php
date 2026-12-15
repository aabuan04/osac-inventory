@extends('layouts.admin_master')

@section('content')

<style>
    .os-table {
        font-size: 13px;
    }

    .os-table td.num,
    .os-table th.num {
        text-align: right;
        white-space: nowrap;
    }
</style>

<div class="card mb-4">

    <div class="card-header">

        <i class="fas fa-clipboard-list mr-1"></i>

        Monthly Sales Report

    </div>

    <div class="card-body">

        <form method="GET"
              action="{{ route('report.osac') }}"
              class="form-inline mb-3">

            <label class="mr-2">Month</label>

            <input type="month"
                   name="month"
                   class="form-control mr-3"
                   value="{{ $month }}">

            <button type="submit"
                    class="btn btn-primary mr-2">

                Show

            </button>

            <a class="btn btn-success mr-2"
               href="{{ route('report.osac.excel', ['month' => $month]) }}">

                <i class="fas fa-file-excel"></i>

                Export Excel

            </a>

            <a class="btn btn-outline-success"
               target="_blank"
               href="{{ route('report.osac.print', ['month' => $month]) }}">

                <i class="fas fa-file-pdf"></i>

                Print / Save as PDF

            </a>

        </form>

        <p class="text-muted small">

            Enterprise Name is based on the verified supplier
            assigned to each product. Unassigned products are
            displayed as Not identified. Pull outs are listed
            with the reason in Remarks. Cancelled sales are
            not counted.

        </p>

        <h5 class="mb-3">

            Monthly Sales Report -

            {{ \Carbon\Carbon::parse($report['start'])->format('F Y') }}

        </h5>

        <div class="table-responsive">

            <table class="table table-bordered table-sm os-table">

                <thead class="thead-light">

                    <tr>

                        <th>Date</th>

                        <th>Enterprise Name</th>

                        <th>Product</th>

                        <th>Unit of Measurements</th>

                        <th class="num">Volume</th>

                        <th class="num">Price</th>

                        <th class="num">Sales</th>

                        <th>Remarks</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse ($report['rows'] as $x)

                        <tr>

                            <td class="text-nowrap">

                                {{ \Carbon\Carbon::parse($x['date'])->format('m/d/Y') }}

                            </td>

                            <td>

                                {{ $x['enterprise'] ?: 'Not identified' }}

                            </td>

                            <td>

                                {{ $x['product'] }}

                            </td>

                            <td>

                                {{ $x['unit'] }}

                            </td>

                            <td class="num">

                                {{ rtrim(rtrim(number_format($x['volume'], 2), '0'), '.') }}

                            </td>

                            <td class="num">

                                {{ $x['price'] === null
                                    ? ''
                                    : number_format($x['price'], 2) }}

                            </td>

                            <td class="num">

                                {{ $x['price'] === null
                                    ? ''
                                    : number_format($x['sales'], 2) }}

                            </td>

                            <td>

                                {{ $x['remarks'] }}

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="8"
                                class="text-center text-muted">

                                No sales in this month.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

                <tfoot>

                    <tr class="font-weight-bold">

                        <td colspan="6"
                            class="text-right">

                            TOTAL

                        </td>

                        <td class="num">

                            {{ number_format($report['total_sales'], 2) }}

                        </td>

                        <td></td>

                    </tr>

                </tfoot>

            </table>

        </div>

    </div>

</div>

@endsection