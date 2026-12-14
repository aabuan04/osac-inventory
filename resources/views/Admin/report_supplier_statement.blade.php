@extends('layouts.admin_master')

@section('content')

@include('Admin.partials.report_overview_style')

<style>
    .statement-heading {
        text-align: center;
        margin-bottom: 25px;
    }

    .statement-heading h4 {
        font-size: 19px;
        font-weight: 700;
        margin-bottom: 5px;
    }

    .statement-details {
        font-size: 13px;
        line-height: 1.9;
        margin-bottom: 20px;
    }

    .statement-table {
        width: 100%;
        margin-bottom: 15px;
    }

    .statement-table th {
        background: #f0f6ef;
        color: #748279;
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
        vertical-align: middle;
        border: 1px solid #dfe6df;
        padding: 12px;
    }

    .statement-table td {
        font-size: 13px;
        vertical-align: middle;
        border: 1px solid #dfe6df;
        padding: 12px;
    }

    .statement-buttons {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .statement-number {
        text-align: right;
        white-space: nowrap;
    }

    @media print {
        .statement-table th,
        .statement-table td {
            font-size: 10px;
            padding: 7px;
            border: 1px solid #444 !important;
        }

        .statement-table th {
            background: #eee !important;
            color: #000 !important;
        }

        .no-print {
            display: none !important;
        }

        .statement-heading {
            margin-bottom: 15px;
        }
    }
</style>

<div class="mb-4 no-print">

    <h1 class="report-page-title">
        Supplier Statement
    </h1>

    <p class="report-page-description">
        Monitor products associated with each supplier.
    </p>

</div>

@include('Admin.partials.messages')

<div class="card mb-4 no-print">

    <div class="card-header">
        <i class="fas fa-address-card mr-1"></i>
        Generate Supplier Statement
    </div>

    <div class="card-body">

        <form method="GET"
              action="{{ route('report.supplier.statement') }}">

            <div class="form-row align-items-end">

                <div class="form-group col-md-7">

                    <label for="supplier_id">
                        Supplier Name
                    </label>

                    <select name="supplier_id"
                            id="supplier_id"
                            class="form-control"
                            required>

                        <option value="">
                            Select Supplier
                        </option>

                        @foreach ($suppliers as $item)

                            <option value="{{ $item->id }}"
                                {{ (string) request('supplier_id') === (string) $item->id ? 'selected' : '' }}>

                                {{ $item->name }}

                            </option>

                        @endforeach

                    </select>

                </div>

                <div class="form-group col-md-5">

                    <div class="statement-buttons">

                        <button type="submit"
                                class="btn btn-success">

                            Generate Report

                        </button>

                        <a href="{{ route('report.supplier.statement') }}"
                           class="btn btn-light">

                            Clear

                        </a>

                    </div>

                </div>

            </div>

        </form>

    </div>

</div>

@if ($supplier)

    <div class="card mb-4">

        <div class="card-header d-flex justify-content-between align-items-center no-print">

            <span>

                <i class="fas fa-clipboard-list mr-1"></i>

                Product Monitoring

            </span>

            <div class="statement-buttons">

                <button type="button"
                        class="btn btn-sm btn-outline-secondary"
                        onclick="window.print()">

                    <i class="fas fa-print mr-1"></i>

                    Print

                </button>

                <button type="button"
                        class="btn btn-sm btn-success"
                        id="exportStatement">

                    <i class="fas fa-file-excel mr-1"></i>

                    Export Excel

                </button>

            </div>

        </div>

        <div class="card-body">

            <div class="statement-heading">

                <h4>
                    ONE STOP AGRIBUSINESS CENTER (OSAC)
                </h4>

                <strong>
                    PRODUCT MONITORING
                </strong>

            </div>

            <div class="statement-details">

                <div>

                    <strong>Supplier Name:</strong>

                    {{ $supplier->name }}

                </div>

                <div>

                    <strong>Address:</strong>

                    {{ $supplier->address ?: '—' }}

                </div>

                <div>

                    <strong>Reporting Date:</strong>

                    {{ \Carbon\Carbon::parse($reportDate)->format('F d, Y') }}

                </div>

            </div>

            <div class="table-responsive">

                <table class="table table-bordered statement-table"
                       id="supplierStatementTable">

                    <thead>

                        <tr>

                            <th>Product / Description</th>

                            <th>Unit of Measurement</th>

                            <th>Beginning Inventory</th>

                            <th>Unit Price</th>

                            <th>Sales (Php)</th>

                            <th>Actual Sales (Unit)</th>

                            <th>Ending Inventory</th>

                            <th>Current Product Stock</th>

                        </tr>

                    </thead>

                    <tbody>

                        @foreach ($rows as $row)

                            <tr>

                                <td>
                                    {{ $row['name'] }}
                                </td>

                                <td>
                                    {{ $row['unit'] }}
                                </td>

                                <td class="statement-number">
                                    {{ $row['beginning'] === null ? '—' : $row['beginning'] }}
                                </td>

                                <td class="statement-number">
                                    {{ number_format($row['price'], 2) }}
                                </td>

                                <td class="statement-number">
                                    {{ $row['sales_amount'] === null ? '—' : number_format($row['sales_amount'], 2) }}
                                </td>

                                <td class="statement-number">
                                    {{ $row['sales_qty'] === null ? '—' : $row['sales_qty'] }}
                                </td>

                                <td class="statement-number">
                                    {{ $row['ending'] === null ? '—' : $row['ending'] }}
                                </td>

                                <td class="statement-number">
                                    {{ $row['current_stock'] + 0 }}
                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

            @if ($rows->isEmpty())

                <p class="text-center text-muted py-3">

                    No verified products assigned to this supplier.

                    Assign products through Products → Edit Product.

                </p>

            @endif

            <p class="small text-muted mt-3">

                A dash indicates that supplier-specific inventory
                or sales information has not been verified.

                Current Product Stock represents the total
                available stock of the product, not an
                independently verified supplier stock balance.

            </p>

        </div>

    </div>

@else

    <div class="card mb-4">

        <div class="card-body text-center py-5">

            <i class="fas fa-clipboard-list fa-3x text-muted mb-3"></i>

            <h5>
                No Supplier Selected
            </h5>

            <p class="text-muted mb-0">

                Select a supplier and click Generate Report
                to view their product monitoring statement.

            </p>

        </div>

    </div>

@endif

@endsection

@section('script')

<script>
(function () {

    var exportButton =
        document.getElementById('exportStatement');

    if (!exportButton) {
        return;
    }

    if (
        typeof jQuery === 'undefined' ||
        !jQuery.fn.DataTable ||
        typeof JSZip === 'undefined' ||
        !jQuery.fn.dataTable.Buttons ||
        !jQuery.fn.dataTable.ext.buttons.excelHtml5
    ) {
        exportButton.addEventListener('click', function () {
            alert('Excel export is unavailable.');
        });

        return;
    }

    var $ = jQuery;

    var supplierName = @json(optional($supplier)->name);

    var supplierAddress = @json(optional($supplier)->address);

    var reportingDate = @json($reportDate);

    var table = $('#supplierStatementTable').DataTable({

        paging: false,

        searching: false,

        ordering: false,

        info: false,

        autoWidth: false,

        dom: 'Brt',

        language: {
            emptyTable: 'No verified products found.'
        },

        buttons: [{

            extend: 'excelHtml5',

            className: 'd-none',

            title: 'OSAC PRODUCT MONITORING',

            filename: 'OSAC_Supplier_Statement_' + reportingDate,

            messageTop:
                'Supplier: ' + (supplierName || '') +
                ' | Address: ' + (supplierAddress || '') +
                ' | Date: ' + reportingDate,

            messageBottom:
                'Current product stock is not necessarily ' +
                'the supplier-specific stock balance. ' +
                'Dash means unverified information.',

            exportOptions: {

                columns: ':visible',

                format: {

                    body: function (data, row, column, node) {

                        var value = node.textContent.trim();

                        if (column >= 2 && value !== '—') {

                            var number = Number(
                                value.replace(/,/g, '')
                            );

                            return isNaN(number)
                                ? value
                                : number;
                        }

                        return value;
                    }
                }
            }
        }]
    });

    exportButton.addEventListener('click', function () {
        table.button(0).trigger();
    });

})();
</script>

@endsection