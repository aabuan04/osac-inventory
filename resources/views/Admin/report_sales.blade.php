@extends('layouts.admin_master')

@section('content')

@include('Admin.partials.report_overview_style')

<div class="mb-4">

    <h1 class="report-page-title">
        Sales & Cash Report
    </h1>

    <p class="report-page-description">

        Monitor sales, collections, expenses and cash movements.

    </p>

</div>

@include('Admin.partials.messages')

{{-- Report filters --}}

<div class="card mb-4 no-print">

    <div class="card-body">

        <form method="GET"
              action="{{ route('report.sales') }}"
              class="report-toolbar">

            <div class="flex-grow-1">

                <label>Report Period</label>

                <select name="period"
                        id="reportPeriod"
                        class="form-control">

                    @foreach ([
                        'today' => 'Today',
                        'week' => 'This Week',
                        'month' => 'This Month',
                        'year' => 'This Year',
                        'custom' => 'Custom Date'
                    ] as $key => $label)

                        <option value="{{ $key }}"
                            {{ $period === $key ? 'selected' : '' }}>

                            {{ $label }}

                        </option>

                    @endforeach

                </select>

            </div>

            <div>

                <label>From</label>

                <input type="date"
                       name="from"
                       id="reportFrom"
                       class="form-control"
                       value="{{ $from }}">

            </div>

            <div>

                <label>To</label>

                <input type="date"
                       name="to"
                       id="reportTo"
                       class="form-control"
                       value="{{ $to }}">

            </div>

            <button type="submit"
                    class="btn btn-success">

                Filter

            </button>

            <a href="{{ route('report.sales') }}"
               class="btn btn-light">

                Clear

            </a>

            <button type="button"
                    class="btn btn-outline-secondary"
                    onclick="window.print()">

                <i class="fas fa-print"></i>
                Print

            </button>

            <a href="{{ url('/report-overview-excel') }}?{{ http_build_query(['period' => 'custom', 'from' => $from, 'to' => $to]) }}"
               class="btn btn-success">

                <i class="fas fa-file-excel"></i>
                Export Excel

            </a>

        </form>

    </div>

</div>

<p class="small text-muted mb-3">

    Reporting period:

    <strong>
        {{ \Carbon\Carbon::parse($from)->format('M d, Y') }}
        —
        {{ \Carbon\Carbon::parse($to)->format('M d, Y') }}
    </strong>

</p>

{{-- Summary cards --}}

<div class="row mb-3">

    @foreach ([
        [
            'label' => 'Total Sales',
            'value' => $totalSales,
            'note' => 'All valid sales',
            'class' => ''
        ],
        [
            'label' => 'Cash Collected',
            'value' => $cashReceived,
            'note' => 'Physical cash from sales and collections',
            'class' => ''
        ],
        [
            'label' => 'Total Expenses',
            'value' => $totalExpenses,
            'note' => 'All payment methods',
            'class' => ''
        ],
        [
            'label' => 'Net Cash Movement',
            'value' => $netCash,
            'note' => 'Cash inflows less cash outflows',
            'class' => $netCash < 0 ? 'text-danger' : ''
        ]
    ] as $card)

        <div class="col-xl-3 col-md-6 mb-3">

            <div class="report-summary-card">

                <div class="report-summary-label">

                    {{ $card['label'] }}

                </div>

                <div class="report-summary-value {{ $card['class'] }}">

                    Php {{ number_format($card['value'], 2) }}

                </div>

                <div class="report-summary-note">

                    {{ $card['note'] }}

                </div>

            </div>

        </div>

    @endforeach

</div>

{{-- Sales Trend --}}

<div class="card mb-4">

    <div class="card-header">

        <i class="fas fa-chart-line mr-1"></i>

        Sales Trend

    </div>

    <div class="card-body">

        <p class="small text-muted">

            Compare total sales and physical cash received
            throughout the selected period.

        </p>

        <div class="report-chart-large">

            <canvas id="salesTrendChart"></canvas>

        </div>

    </div>

</div>

{{-- Sales charts --}}

<div class="row">

    <div class="col-lg-7">

        <div class="card mb-4">

            <div class="card-header">

                <i class="fas fa-chart-bar mr-1"></i>

                Top-Selling Products

            </div>

            <div class="card-body">

                <p class="small text-muted">

                    Ranked by sales amount in pesos.

                </p>

                @if ($topProducts->count())

                    <div class="report-chart">

                        <canvas id="topProductsChart"></canvas>

                    </div>

                @else

                    <div class="report-empty">

                        No sales recorded during this period.

                    </div>

                @endif

            </div>

        </div>

    </div>

    <div class="col-lg-5">

        <div class="card mb-4">

            <div class="card-header">

                <i class="fas fa-chart-pie mr-1"></i>

                Sales by Payment Type

            </div>

            <div class="card-body">

                <p class="small text-muted">

                    Cash, credit and electronic payments.

                </p>

                @if ($totalSales > 0)

                    <div class="report-chart">

                        <canvas id="paymentChart"></canvas>

                    </div>

                @else

                    <div class="report-empty">

                        No payment data available.

                    </div>

                @endif

            </div>

        </div>

    </div>

</div>

{{-- Cash movement details --}}

<div class="card mb-4">

    <div class="card-header">

        <i class="fas fa-wallet mr-1"></i>

        Cash Summary

    </div>

    <div class="card-body">

        <div class="table-responsive">

            <table class="table table-bordered report-table">

                <thead>

                    <tr>

                        <th>Description</th>

                        <th class="text-right">
                            Amount (Php)
                        </th>

                    </tr>

                </thead>

                <tbody>

                    <tr>
                        <td>Beginning Cash Balance</td>
                        <td class="text-right">
                            {{ $beginningCash === null ? 'Not set' : number_format($beginningCash, 2) }}
                        </td>
                    </tr>

                    <tr>
                        <td>Cash Sales</td>
                        <td class="text-right">
                            {{ number_format($flows['cash_sales'], 2) }}
                        </td>
                    </tr>

                    <tr>
                        <td>Cash Credit Collections</td>
                        <td class="text-right">
                            {{ number_format($flows['collections'], 2) }}
                        </td>
                    </tr>

                    <tr>
                        <td>Cash Advance Repayments</td>
                        <td class="text-right">
                            {{ number_format($flows['repayments'], 2) }}
                        </td>
                    </tr>

                    <tr>
                        <td>Cash Advances Released</td>
                        <td class="text-right text-danger">
                            ({{ number_format($flows['advances'], 2) }})
                        </td>
                    </tr>

                    <tr>
                        <td>Cash Expenses</td>
                        <td class="text-right text-danger">
                            ({{ number_format($flows['expenses'], 2) }})
                        </td>
                    </tr>

                    @if ($flows['supplier_payments'] != 0)

                        <tr>
                            <td>Previous Supplier Payments</td>
                            <td class="text-right text-danger">
                                ({{ number_format($flows['supplier_payments'], 2) }})
                            </td>
                        </tr>

                    @endif

                    <tr class="font-weight-bold">

                        <td>Net Cash Movement</td>

                        <td class="text-right">

                            {{ number_format($netCash, 2) }}

                        </td>

                    </tr>

                    <tr class="font-weight-bold"
                        style="background:#f0f6ef;">

                        <td>Expected Ending Cash Balance</td>

                        <td class="text-right">

                            {{ $endingCash === null ? 'Not set' : number_format($endingCash, 2) }}

                        </td>

                    </tr>

                </tbody>

            </table>

        </div>

        <p class="report-note">

            This section tracks physical cash only.
            GCash, bank transfers and unpaid credit
            are not included in the physical cash balance.
            Net cash movement is not profit.

        </p>

    </div>

</div>

{{-- Daily sales details --}}

<div class="card mb-4">

    <div class="card-header">

        <i class="fas fa-table mr-1"></i>

        Daily Sales & Cash Summary

    </div>

    <div class="card-body">

        <div class="table-responsive">

            <table class="table table-bordered report-table">

                <thead>

                    <tr>

                        <th>Date</th>

                        <th class="text-right">
                            Total Sales
                        </th>

                        <th class="text-right">
                            Cash Received
                        </th>

                        <th class="text-right">
                            Expenses
                        </th>

                    </tr>

                </thead>

                <tbody>

                    @php
                        $visibleDays = collect($dailyRows)
                            ->filter(function ($row) {
                                return $row['sales'] != 0
                                    || $row['cash'] != 0
                                    || $row['expenses'] != 0;
                            })
                            ->reverse();
                    @endphp

                    @forelse ($visibleDays as $row)

                        <tr>

                            <td>

                                {{ \Carbon\Carbon::parse($row['date'])->format('M d, Y') }}

                            </td>

                            <td class="text-right">

                                {{ number_format($row['sales'], 2) }}

                            </td>

                            <td class="text-right">

                                {{ number_format($row['cash'], 2) }}

                            </td>

                            <td class="text-right">

                                {{ number_format($row['expenses'], 2) }}

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="4"
                                class="text-center text-muted py-4">

                                No transactions for the selected period.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

                <tfoot>

                    <tr>

                        <th>Total</th>

                        <th class="text-right">

                            {{ number_format($totalSales, 2) }}

                        </th>

                        <th class="text-right">

                            {{ number_format(collect($dailyRows)->sum('cash'), 2) }}

                        </th>

                        <th class="text-right">

                            {{ number_format($totalExpenses, 2) }}

                        </th>

                    </tr>

                </tfoot>

            </table>

        </div>

    </div>

</div>

{{-- Product sales details --}}

<div class="card mb-4">

    <div class="card-header">

        <i class="fas fa-boxes mr-1"></i>

        Product Sales

    </div>

    <div class="card-body">

        <div class="table-responsive">

            <table class="table table-bordered report-table">

                <thead>

                    <tr>

                        <th>Product</th>

                        <th>Category</th>

                        <th>Unit</th>

                        <th class="text-right">

                            Quantity Sold

                        </th>

                        <th class="text-right">

                            Sales Amount

                        </th>

                    </tr>

                </thead>

                <tbody>

                    @forelse ($productRows as $product)

                        <tr>

                            <td>{{ $product['name'] }}</td>

                            <td>{{ $product['category'] }}</td>

                            <td>{{ $product['unit'] }}</td>

                            <td class="text-right">

                                {{ $product['qty'] + 0 }}

                            </td>

                            <td class="text-right">

                                {{ number_format($product['amount'], 2) }}

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="5"
                                class="text-center text-muted py-4">

                                No product sales recorded.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

</div>

{{-- Existing detailed and official reports --}}

<div class="card mb-4 no-print">

    <div class="card-header">

        Detailed Reports

    </div>

    <div class="card-body">

        <p class="small text-muted">

            Open the detailed forms when needed for
            reconciliation or official reporting.

        </p>

        <div class="d-flex flex-wrap"
             style="gap:8px;">

            <a href="{{ route('report.daily', ['date' => $to]) }}"
               class="report-link">

                Daily Cash Reconciliation

            </a>

            <a href="{{ route('report.monthly', ['month' => substr($to, 0, 7)]) }}"
               class="report-link">

                Monthly Cash Records

            </a>

            <a href="{{ route('report.osac', ['month' => substr($to, 0, 7)]) }}"
               class="report-link">

                Official Monthly Sales Report

            </a>

        </div>

    </div>

</div>

@endsection


@section('script')

<script>

(function () {

    var period = document.getElementById('reportPeriod');

    var from = document.getElementById('reportFrom');

    var to = document.getElementById('reportTo');

    from.addEventListener('change', function () {
        period.value = 'custom';
    });

    to.addEventListener('change', function () {
        period.value = 'custom';
    });

    if (typeof Chart === 'undefined') {
        return;
    }

    Chart.defaults.global.defaultFontColor = '#68766d';

    Chart.defaults.global.defaultFontSize = 11;

    var daily = @json($dailyRows);

    var products = @json($topProducts);

    function money(value) {

        return 'Php ' + Number(value).toLocaleString(
            'en-PH',
            {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }
        );

    }

    function chartOptions() {

        return {

            responsive: true,

            maintainAspectRatio: false,

            legend: {
                position: 'bottom'
            },

            tooltips: {
                mode: 'index',
                intersect: false,
                callbacks: {
                    label: function (item, data) {
                        return data.datasets[item.datasetIndex].label
                            + ': '
                            + money(item.yLabel);
                    }
                }
            },

            scales: {

                xAxes: [{
                    gridLines: {
                        display: false
                    },
                    ticks: {
                        autoSkip: true,
                        maxTicksLimit: 12
                    }
                }],

                yAxes: [{
                    ticks: {
                        beginAtZero: true,
                        callback: function (value) {
                            return Number(value).toLocaleString();
                        }
                    },
                    gridLines: {
                        color: '#e8eee8'
                    }
                }]

            }

        };

    }

    new Chart(
        document.getElementById('salesTrendChart'),
        {
            type: 'line',

            data: {

                labels: daily.map(function (row) {
                    return row.date;
                }),

                datasets: [

                    {
                        label: 'Total Sales',

                        data: daily.map(function (row) {
                            return row.sales;
                        }),

                        borderColor: '#19753c',

                        backgroundColor: 'rgba(25,117,60,0.10)',

                        borderWidth: 2,

                        pointRadius: 2,

                        lineTension: 0.2,

                        fill: true
                    },

                    {
                        label: 'Cash Received',

                        data: daily.map(function (row) {
                            return row.cash;
                        }),

                        borderColor: '#8db49a',

                        backgroundColor: '#8db49a',

                        borderWidth: 2,

                        pointRadius: 2,

                        lineTension: 0.2,

                        fill: false
                    }

                ]

            },

            options: chartOptions()

        }
    );

    var topCanvas = document.getElementById(
        'topProductsChart'
    );

    if (topCanvas) {

        new Chart(topCanvas, {

            type: 'horizontalBar',

            data: {

                labels: products.map(function (p) {
                    return p.name;
                }),

                datasets: [{

                    label: 'Sales Amount',

                    data: products.map(function (p) {
                        return p.amount;
                    }),

                    backgroundColor: '#408b50',

                    borderWidth: 0

                }]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                legend: {
                    display: false
                },

                scales: {

                    xAxes: [{
                        ticks: {
                            beginAtZero: true
                        },
                        gridLines: {
                            color: '#e8eee8'
                        }
                    }],

                    yAxes: [{
                        gridLines: {
                            display: false
                        }
                    }]

                },

                tooltips: {
                    callbacks: {
                        label: function (item) {
                            return money(item.xLabel);
                        }
                    }
                }

            }

        });

    }

    var paymentCanvas = document.getElementById(
        'paymentChart'
    );

    if (paymentCanvas) {

        new Chart(paymentCanvas, {

            type: 'doughnut',

            data: {

                labels: [
                    'Cash',
                    'Credit',
                    'GCash',
                    'Bank Transfer'
                ],

                datasets: [{

                    data: [
                        @json($cashSales),
                        @json($creditSales),
                        @json($gcashSales),
                        @json($bankSales)
                    ],

                    backgroundColor: [
                        '#19753c',
                        '#e6ba59',
                        '#80a5b9',
                        '#b5cdb6'
                    ],

                    borderColor: '#ffffff',

                    borderWidth: 3

                }]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                cutoutPercentage: 65,

                legend: {
                    position: 'bottom'
                },

                tooltips: {
                    callbacks: {
                        label: function (item, data) {

                            return data.labels[item.index]
                                + ': '
                                + money(
                                    data.datasets[0].data[item.index]
                                );

                        }
                    }
                }

            }

        });

    }

})();

</script>

@endsection