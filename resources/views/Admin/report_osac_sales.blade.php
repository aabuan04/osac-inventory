
@extends('layouts.admin_master')

@section('print_page_size')
<style>
    @page {
        size: A4 landscape;
        margin: 10mm;
    }

    @media print {
        .report-actions,
        .report-description,
        .card-header,
        .amad-skip-link,
        .modal,
        .modal-backdrop {
            display: none !important;
        }

        .amad-main,
        .card-body {
            padding: 0 !important;
        }

        .table-responsive {
            overflow: visible !important;
        }

        .os-table {
            width: 100% !important;
            font-size: 10px !important;
        }

        .os-table thead {
            display: table-header-group;
        }

        .os-table tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .os-table th,
        .os-table td {
            border: 1px solid #000 !important;
            padding: 5px !important;
        }

        .os-table th {
            background-color: #FFFF00 !important;
            color: #000 !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
    }
</style>
@endsection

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

    .report-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
    }

    .report-title {
        font-size: 18px;
        font-weight: 600;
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
              class="report-actions mb-3 no-print">

            <label for="report-month" class="mb-0">
                Month
            </label>

            <input type="month"
                   id="report-month"
                   name="month"
                   class="form-control"
                   value="{{ $month }}">

            <button type="submit"
                    class="btn btn-primary">
                <i class="fas fa-search mr-1"></i>
                Show
            </button>

            <a class="btn btn-success"
               href="{{ route('report.osac.excel', ['month' => $month]) }}">
                <i class="fas fa-file-excel mr-1"></i>
                Export Excel
            </a>

            <button type="button"
                    class="btn btn-outline-success"
                    onclick="window.print()">
                <i class="fas fa-print mr-1"></i>
                Print / Save as PDF
            </button>

        </form>

        <p class="text-muted small report-description no-print">
            Enterprise Name is based on the registered
            enterprise or association of the verified supplier.
            Pull outs are listed with the reason in Remarks.
            Voided sales are not counted.
        </p>

        <h5 class="report-title mb-3 text-center">
            MONTHLY SALES REPORT
        </h5>

        <p class="text-center font-weight-bold mb-3">
            {{ \Carbon\Carbon::parse($report['start'])->format('F Y') }}
        </p>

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

                            <td>{{ $x['enterprise'] }}</td>

                            <td>{{ $x['product'] }}</td>

                            <td>{{ $x['unit'] }}</td>

                            <td class="num">
                                {{ rtrim(rtrim(number_format($x['volume'], 2), '0'), '.') }}
                            </td>

                            <td class="num">
                                {{ $x['price'] === null ? '' : number_format($x['price'], 2) }}
                            </td>

                            <td class="num">
                                {{ $x['price'] === null ? '' : number_format($x['sales'], 2) }}
                            </td>

                            <td>{{ $x['remarks'] }}</td>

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

                        <td colspan="6" class="text-right">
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
