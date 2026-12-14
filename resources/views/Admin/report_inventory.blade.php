@extends('layouts.admin_master')

@section('content')

@include('Admin.partials.report_overview_style')

@php
    $reportRows = collect($rows)->values();

    $currentProducts = \App\Models\Product::orderBy('name')->get();

    $totalProducts = $currentProducts->count();

    $inStock = $currentProducts->filter(function ($product) {
        return $product->stock > 0
            && $product->stock > $product->reorder_level;
    })->count();

    $lowStock = $currentProducts->filter(function ($product) {
        return $product->stock > 0
            && $product->stock <= $product->reorder_level;
    })->count();

    $outOfStock = $currentProducts->filter(function ($product) {
        return $product->stock == 0;
    })->count();

    $negativeStock = $currentProducts->filter(function ($product) {
        return $product->stock < 0;
    })->count();

    $attention = $currentProducts->filter(function ($product) {
        return $product->stock <= 0
            || $product->stock <= $product->reorder_level;
    })->sortBy('stock');

    $topProducts = $reportRows->filter(function ($row) {
        return $row['sales_php'] > 0;
    })->sortByDesc('sales_php')->take(5)->values();

    $stockChartData = [
        $inStock,
        $lowStock,
        $outOfStock,
        $negativeStock
    ];

    $topProductNames = $topProducts->pluck('name')->values();

    $topProductAmounts = $topProducts->pluck('sales_php')->values();
@endphp

<style>
    .inventory-report .report-summary-card {
        min-height: 110px;
    }

    .inventory-report .report-chart {
        height: 270px;
    }

    .inventory-report .inventory-number {
        text-align: right;
        white-space: nowrap;
    }

    .inventory-report .inventory-product {
        min-width: 130px;
    }

    .inventory-report .inventory-table th,
    .inventory-report .inventory-table td {
        vertical-align: middle;
    }

    .inventory-report .inventory-table {
        width: 100% !important;
    }

    .inventory-report .report-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .inventory-report .dataTables_wrapper .dataTables_filter {
        text-align: left;
        margin-bottom: 15px;
    }

    .inventory-report .dataTables_wrapper .dataTables_filter input {
        border: 1px solid #dce5dc;
        border-radius: 8px;
        padding: 7px 12px;
        outline: none;
    }

    .inventory-report .dataTables_info {
        color: #748279;
        font-size: 12px;
        margin-top: 10px;
    }

    .inventory-report .dataTables_paginate {
        margin-top: 10px;
    }

    @media print {
        .inventory-report .dataTables_filter,
        .inventory-report .dataTables_info,
        .inventory-report .dataTables_paginate,
        .inventory-report .dataTables_length,
        .inventory-report .dt-buttons,
        .inventory-report .no-print {
            display: none !important;
        }

        .inventory-report .report-chart {
            height: 200px;
        }

        .inventory-report .report-table {
            font-size: 10px;
        }
    }
</style>

<div class="inventory-report">

    {{-- Page heading --}}

    <div class="mb-4">

        <h1 class="report-page-title">

            Inventory Report

        </h1>

        <p class="report-page-description">

            Monitor available stocks, inventory movements,
            and products that need restocking.

        </p>

    </div>

    @include('Admin.partials.messages')

    {{-- Current stock summary --}}

    <p class="small text-muted mb-3">

        Current inventory as of
        {{ now()->format('F d, Y') }}.

    </p>

    <div class="row mb-3">

        @foreach ([
            [
                'label' => 'Total Products',
                'value' => $totalProducts,
                'note' => 'Registered active products',
                'class' => ''
            ],
            [
                'label' => 'In Stock',
                'value' => $inStock,
                'note' => 'Sufficient stock available',
                'class' => 'text-success'
            ],
            [
                'label' => 'Low Stock',
                'value' => $lowStock,
                'note' => 'Needs restocking',
                'class' => 'text-warning'
            ],
            [
                'label' => 'Out of Stock',
                'value' => $outOfStock,
                'note' => 'No stock available',
                'class' => 'text-danger'
            ]
        ] as $card)

            <div class="col-xl-3 col-md-6 mb-3">

                <div class="report-summary-card">

                    <div class="report-summary-label">

                        {{ $card['label'] }}

                    </div>

                    <div class="report-summary-value {{ $card['class'] }}">

                        {{ number_format($card['value']) }}

                    </div>

                    <div class="report-summary-note">

                        {{ $card['note'] }}

                    </div>

                </div>

            </div>

        @endforeach

    </div>

    {{-- Negative stock warning --}}

    @if ($negativeStock > 0)

        <div class="alert alert-warning">

            <i class="fas fa-exclamation-triangle mr-1"></i>

            {{ $negativeStock }} product(s) have negative stock.

            Please review their stock history.

        </div>

    @endif

    {{-- Date filters --}}

    <div class="card mb-4 no-print">

        <div class="card-body">

            <form method="GET"
                  action="{{ route('report.inventory') }}"
                  class="report-toolbar">

                <div>

                    <label for="inventoryFrom">

                        From

                    </label>

                    <input type="date"
                           name="from"
                           id="inventoryFrom"
                           class="form-control"
                           value="{{ $from }}"
                           required>

                </div>

                <div>

                    <label for="inventoryTo">

                        To

                    </label>

                    <input type="date"
                           name="to"
                           id="inventoryTo"
                           class="form-control"
                           value="{{ $to }}"
                           required>

                </div>

                <div class="report-actions">

                    <button type="submit"
                            class="btn btn-success">

                        Filter

                    </button>

                    <a href="{{ route('report.inventory') }}"
                       class="btn btn-light">

                        Clear

                    </a>

                    <button type="button"
                            id="inventoryPrint"
                            class="btn btn-outline-secondary">

                        <i class="fas fa-print mr-1"></i>

                        Print

                    </button>

                    <button type="button"
                            id="inventoryExport"
                            class="btn btn-success">

                        <i class="fas fa-file-excel mr-1"></i>

                        Export Excel

                    </button>

                </div>

            </form>

        </div>

    </div>

    {{-- Inventory graphs --}}

    <div class="row">

        {{-- Stock status graph --}}

        <div class="col-lg-5">

            <div class="card mb-4">

                <div class="card-header">

                    <i class="fas fa-chart-pie mr-1"></i>

                    Stock Status

                </div>

                <div class="card-body">

                    <p class="small text-muted">

                        Current stock availability of all active products.

                    </p>

                    @if ($totalProducts > 0)

                        <div class="report-chart">

                            <canvas id="stockStatusChart"></canvas>

                        </div>

                    @else

                        <div class="report-empty">

                            No products registered yet.

                        </div>

                    @endif

                </div>

            </div>

        </div>

        {{-- Top-selling products graph --}}

        <div class="col-lg-7">

            <div class="card mb-4">

                <div class="card-header">

                    <i class="fas fa-chart-bar mr-1"></i>

                    Top-Selling Products

                </div>

                <div class="card-body">

                    <p class="small text-muted">

                        Top five products by sales amount
                        during the selected period.

                    </p>

                    @if ($topProducts->count() > 0)

                        <div class="report-chart">

                            <canvas id="inventorySalesChart"></canvas>

                        </div>

                    @else

                        <div class="report-empty">

                            No sales recorded for this period.

                        </div>

                    @endif

                </div>

            </div>

        </div>

    </div>

    {{-- Products needing restocking --}}

    <div class="card mb-4">

        <div class="card-header">

            <i class="fas fa-exclamation-circle mr-1"></i>

            Products Needing Attention

        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered report-table">

                    <thead>

                        <tr>

                            <th>Product</th>

                            <th>Unit</th>

                            <th class="text-right">

                                Current Stock

                            </th>

                            <th class="text-right">

                                Reorder Level

                            </th>

                            <th>Status</th>

                        </tr>

                    </thead>

                    <tbody>

                        @forelse ($attention as $product)

                            <tr>

                                <td>

                                    {{ $product->name }}

                                </td>

                                <td>

                                    {{ $product->unit }}

                                </td>

                                <td class="text-right">

                                    {{ $product->stock + 0 }}

                                </td>

                                <td class="text-right">

                                    {{ $product->reorder_level + 0 }}

                                </td>

                                <td>

                                    @if ($product->stock < 0)

                                        <span class="report-status report-status-out">

                                            Negative stock

                                        </span>

                                    @elseif ($product->stock == 0)

                                        <span class="report-status report-status-out">

                                            Out of stock

                                        </span>

                                    @else

                                        <span class="report-status report-status-low">

                                            Low stock

                                        </span>

                                    @endif

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td colspan="5"
                                    class="text-center text-muted py-4">

                                    All products have sufficient stock.

                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </div>

    </div>

    {{-- Inventory movement report --}}

    <div class="card mb-4">

        <div class="card-header">

            <i class="fas fa-table mr-1"></i>

            Inventory Movement

        </div>

        <div class="card-body">

            <p class="small text-muted mb-3">

                Reporting period:

                <strong>

                    {{ \Carbon\Carbon::parse($from)->format('M d, Y') }}

                    to

                    {{ \Carbon\Carbon::parse($to)->format('M d, Y') }}

                </strong>

            </p>

            <div class="table-responsive">

                <table class="table table-bordered report-table inventory-table"
                       id="inventoryDetails"
                       width="100%"
                       cellspacing="0">

                    <thead>

                        <tr>

                            <th>Product</th>

                            <th>Unit</th>

                            <th class="text-right">

                                Beginning Stock

                            </th>

                            <th class="text-right">

                                Received

                            </th>

                            <th class="text-right">

                                Sold

                            </th>

                            <th class="text-right">

                                Adjustments

                            </th>

                            <th class="text-right">

                                Ending Stock

                            </th>

                            <th class="text-right">

                                Unit Price

                            </th>

                            <th class="text-right">

                                Sales (Php)

                            </th>

                        </tr>

                    </thead>

                    <tbody>

                        @foreach ($reportRows as $row)

                            <tr>

                                <td class="inventory-product">

                                    {{ $row['name'] }}

                                </td>

                                <td>

                                    {{ $row['unit'] }}

                                </td>

                                <td class="inventory-number">

                                    {{ $row['beginning'] + 0 }}

                                </td>

                                <td class="inventory-number">

                                    {{ $row['received'] + 0 }}

                                </td>

                                <td class="inventory-number">

                                    {{ $row['sales_qty'] + 0 }}

                                </td>

                                <td class="inventory-number">

                                    {{ $row['adjusted'] + 0 }}

                                </td>

                                <td class="inventory-number {{ $row['ending'] < 0 ? 'text-danger' : '' }}">

                                    <strong>

                                        {{ $row['ending'] + 0 }}

                                    </strong>

                                </td>

                                <td class="inventory-number">

                                    {{ number_format((float) $row['price'], 2) }}

                                </td>

                                <td class="inventory-number">

                                    {{ number_format((float) $row['sales_php'], 2) }}

                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

            {{-- Report total --}}

            <div class="d-flex justify-content-end mt-3">

                <div class="border rounded p-3"
                     style="background:#f0f6ef; min-width:220px;">

                    <div class="small text-muted">

                        Total Sales for Selected Period

                    </div>

                    <div class="font-weight-bold"
                         style="font-size:21px; color:#19753c;">

                        Php {{ number_format($totalSales, 2) }}

                    </div>

                </div>

            </div>

            <p class="report-note">

                Beginning Stock + Received - Sold
                + Adjustments = Ending Stock.

                Adjustments include pullouts and
                other recorded stock changes.

                Unit prices shown are based on
                current product records.

            </p>

        </div>

    </div>

    {{-- Detailed inventory reports --}}

    <div class="card mb-4 no-print">

        <div class="card-header">

            <i class="fas fa-file-alt mr-1"></i>

            Detailed Reports

        </div>

        <div class="card-body">

            <p class="small text-muted">

                Access the detailed and official inventory forms.

            </p>

            <div class="report-actions">

                <a href="{{ route('report.weekly', ['month' => substr($to, 0, 7)]) }}"
                   class="report-link">

                    <i class="fas fa-calendar-week mr-1"></i>

                    Weekly Inventory Breakdown

                </a>

                <a href="{{ route('report.control') }}"
                   class="report-link">

                    <i class="fas fa-clipboard-list mr-1"></i>

                    Inventory Control Sheet

                </a>

            </div>

        </div>

    </div>

</div>

@endsection


@section('script')

<script>

(function () {

    'use strict';

    var stockData = @json($stockChartData);

    var productNames = @json($topProductNames);

    var productAmounts = @json($topProductAmounts);

    var stockCanvas = document.getElementById(
        'stockStatusChart'
    );

    var salesCanvas = document.getElementById(
        'inventorySalesChart'
    );

    var reportFrom = @json($from);

    var reportTo = @json($to);

    var reportTotal = @json((float) $totalSales);

    var tableInstance = null;

    function formatMoney(value) {

        return 'Php ' + Number(value).toLocaleString(
            'en-PH',
            {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }
        );

    }

    /*
    |--------------------------------------------------------------------------
    | Charts
    |--------------------------------------------------------------------------
    */

    if (typeof Chart !== 'undefined') {

        Chart.defaults.global.defaultFontColor = '#68766d';

        Chart.defaults.global.defaultFontSize = 11;

        // Stock status doughnut chart.

        if (stockCanvas) {

            new Chart(stockCanvas, {

                type: 'doughnut',

                data: {

                    labels: [
                        'In Stock',
                        'Low Stock',
                        'Out of Stock',
                        'Negative Stock'
                    ],

                    datasets: [{

                        data: stockData,

                        backgroundColor: [
                            '#388b50',
                            '#e8bf59',
                            '#d65b56',
                            '#876484'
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

                        position: 'bottom',

                        labels: {

                            padding: 15,

                            usePointStyle: true

                        }

                    },

                    tooltips: {

                        callbacks: {

                            label: function (item, data) {

                                var value =
                                    data.datasets[0].data[item.index];

                                return data.labels[item.index]
                                    + ': '
                                    + value
                                    + ' product(s)';

                            }

                        }

                    }

                }

            });

        }

        // Top-selling products bar chart.

        if (salesCanvas) {

            new Chart(salesCanvas, {

                type: 'horizontalBar',

                data: {

                    labels: productNames,

                    datasets: [{

                        label: 'Sales Amount',

                        data: productAmounts,

                        backgroundColor: '#408b50',

                        borderWidth: 0,

                        maxBarThickness: 30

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

                                beginAtZero: true,

                                callback: function (value) {

                                    return Number(value)
                                        .toLocaleString();

                                }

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

                                return formatMoney(item.xLabel);

                            }

                        }

                    }

                }

            });

        }

    }

    /*
    |--------------------------------------------------------------------------
    | Inventory DataTable
    |--------------------------------------------------------------------------
    */

    if (
        typeof jQuery !== 'undefined'
        && jQuery.fn.DataTable
    ) {

        var $ = jQuery;

        var settings = {

            pageLength: 10,

            lengthMenu: [

                [10, 25, 50, -1],

                [10, 25, 50, 'All']

            ],

            ordering: true,

            searching: true,

            paging: true,

            autoWidth: false,

            info: true,

            order: [[0, 'asc']],

            language: {

                search: '',

                searchPlaceholder: 'Search product...',

                emptyTable: 'No inventory records found.',

                zeroRecords: 'No matching products found.',

                lengthMenu: 'Show _MENU_ products',

                info: 'Showing _START_ to _END_ of _TOTAL_ products',

                infoEmpty: 'Showing 0 products',

                paginate: {

                    previous: 'Previous',

                    next: 'Next'

                }

            }

        };

        /*
        |--------------------------------------------------------------------------
        | Built-in Excel Export
        |--------------------------------------------------------------------------
        */

        if (
            $.fn.dataTable.Buttons
            && typeof JSZip !== 'undefined'
            && $.fn.dataTable.ext.buttons.excelHtml5
        ) {

            settings.dom = 'Bfrtip';

            settings.buttons = [{

                extend: 'excelHtml5',

                text: 'Export Excel',

                className: 'd-none',

                title: 'OSAC Inventory Report',

                filename: 'OSAC_Inventory_'
                    + reportFrom
                    + '_to_'
                    + reportTo,

                messageTop: 'Reporting Period: '
                    + reportFrom
                    + ' to '
                    + reportTo,

                messageBottom: 'Total Sales for Period: '
                    + formatMoney(reportTotal),

                exportOptions: {

                    columns: ':visible',

                    modifier: {

                        search: 'none',

                        page: 'all'

                    },

                    format: {

                        body: function (data, row, column, node) {

                            var value = node.textContent.trim();

                            if (column >= 2) {

                                var numeric = Number(
                                    value.replace(/,/g, '')
                                );

                                return isNaN(numeric)
                                    ? value
                                    : numeric;

                            }

                            return value;

                        }

                    }

                }

            }];

        }

        if ($.fn.dataTable.isDataTable('#inventoryDetails')) {

            $('#inventoryDetails').DataTable().destroy();

        }

        tableInstance = $('#inventoryDetails').DataTable(

            settings

        );

    }

    /*
    |--------------------------------------------------------------------------
    | Excel Export Button
    |--------------------------------------------------------------------------
    */

    var exportButton = document.getElementById(
        'inventoryExport'
    );

    if (exportButton) {

        exportButton.addEventListener('click', function () {

            if (
                !tableInstance
                || typeof tableInstance.button !== 'function'
                || typeof JSZip === 'undefined'
            ) {

                alert(
                    'Excel export is unavailable. '
                    + 'Please check the report libraries.'
                );

                return;

            }

            var excelButton = tableInstance.button(0);

            if (!excelButton.node().length) {

                alert('Excel export is unavailable.');

                return;

            }

            excelButton.trigger();

        });

    }

    /*
    |--------------------------------------------------------------------------
    | Print Report
    |--------------------------------------------------------------------------
    */

    var printButton = document.getElementById(
        'inventoryPrint'
    );

    if (printButton) {

        printButton.addEventListener('click', function () {

            if (!tableInstance) {

                window.print();

                return;

            }

            var previousLength = tableInstance.page.len();

            var previousSearch = tableInstance.search();

            var previousPage = tableInstance.page();

            tableInstance
                .search('')
                .page.len(-1)
                .draw();

            setTimeout(function () {

                try {

                    window.print();

                } finally {

                    tableInstance
                        .search(previousSearch)
                        .page.len(previousLength)
                        .draw();

                    tableInstance
                        .page(previousPage)
                        .draw('page');

                }

            }, 150);

        });

    }

})();

</script>

@endsection