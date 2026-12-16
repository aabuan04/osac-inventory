
@extends('layouts.admin_master')

@section('content')

@php
    $q = function ($v) {
        return rtrim(
            rtrim(number_format((float) $v, 2), '0'),
            '.'
        ) ?: '0';
    };
@endphp

<style>
    .wi-table {
        font-size: 13px;
    }

    .wi-table th,
    .wi-table td.num {
        text-align: right;
        white-space: nowrap;
    }

    .wi-table th.l {
        text-align: left;
    }

    

    #weeklyPrintFrame {
        position: fixed;
        right: 0;
        bottom: 0;
        width: 1px;
        height: 1px;
        border: 0;
        opacity: 0;
        pointer-events: none;
    }

    @media print {
        #weeklyPrintFrame {
            display: none !important;
        }
    }
</style>

<div class="card mb-4">

    <div class="card-header">

        <i class="fas fa-calendar-week mr-1"></i>
        Weekly Inventory

    </div>

    <div class="card-body">

        <p class="small text-muted">

            Supplier names are recorded references only.
            Unverified opening stocks remain unidentified,
            even after new deliveries.

        </p>

        <form method="GET"
              action="{{ route('report.weekly') }}"
              class="form-inline mb-3">

            <label class="mr-2">
                Month
            </label>

            <input type="month"
                   name="month"
                   class="form-control mr-3"
                   value="{{ $month }}">

            <button type="submit"
                    class="btn btn-primary mr-2">

                Show

            </button>

            <a class="btn btn-success mr-2"
               href="{{ route('report.weekly.excel', ['month' => $month]) }}">

                <i class="fas fa-file-excel"></i>
                Export Excel

            </a>

            <button type="button"
                    class="btn btn-danger"
                    id="weeklyPrintButton"
                    data-print-url="{{ route('report.weekly.print', ['month' => $month]) }}">

                <i class="fas fa-print"></i>
                Print / Save as PDF

            </button>

        </form>

        <p class="text-muted small">

            Beginning = stock at the start of the week.
            Ending = stock at the end of the week.
            Weeks are days 1-7, 8-14, 15-21,
            22-28 and 29-end of the month.

        </p>

        <div class="table-responsive">

            <table class="table table-bordered table-sm wi-table">

                <thead class="thead-light">

                    <tr>

                        <th class="l" rowspan="2">
                            Enterprise Name
                        </th>

                        <th class="l" rowspan="2">
                            Product
                        </th>

                        <th class="l" rowspan="2">
                            Unit
                        </th>

                        @foreach ($report['weeks'] as $w)

                            <th colspan="2"
                                class="text-center">

                                {{ $w['label'] }}

                                <br>

                                <small>
                                    {{ $w['range'] }}
                                </small>

                            </th>

                        @endforeach

                        <th colspan="3"
                            class="text-center">

                            Month

                        </th>

                    </tr>

                    <tr>

                        @foreach ($report['weeks'] as $w)

                            <th>Beginning</th>
                            <th>Ending</th>

                        @endforeach

                        <th>Received</th>
                        <th>Sold</th>
                        <th>Pull out</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse ($report['rows'] as $x)

                        <tr>

                            <td>
                                {{ $x['enterprise'] }}
                            </td>

                            <td>
                                {{ $x['product'] }}
                            </td>

                            <td>
                                {{ $x['unit'] }}
                            </td>

                            @foreach ($x['weeks'] as $c)

                                <td class="num">

                                    {{ $q($c['beginning']) }}

                                </td>

                                <td class="num">

                                    {{ $q($c['ending']) }}

                                </td>

                            @endforeach

                            <td class="num">

                                {{ $q($x['received']) }}

                            </td>

                            <td class="num">

                                {{ $q($x['sold']) }}

                            </td>

                            <td class="num">

                                {{ $q($x['pulled']) }}

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="{{ 3 + count($report['weeks']) * 2 + 3 }}"
                                class="text-center text-muted">

                                No stock movement in this month.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

</div>

<iframe id="weeklyPrintFrame"
        title="Weekly Inventory Print Document"
        tabindex="-1"
        aria-hidden="true">
</iframe>

<script>
(function () {
    'use strict';

    var button = document.getElementById(
        'weeklyPrintButton'
    );

    var frame = document.getElementById(
        'weeklyPrintFrame'
    );

    if (!button || !frame) {
        return;
    }

    var printing = false;

    var originalButton = button.innerHTML;

    function resetButton() {

        printing = false;

        button.disabled = false;

        button.innerHTML = originalButton;
    }

    button.addEventListener(
        'click',
        function () {

            if (printing) {
                return;
            }

            printing = true;

            button.disabled = true;

            button.innerHTML =
                '<i class="fas fa-spinner fa-spin"></i> Preparing report...';

            frame.onload = function () {

                frame.onload = null;

                try {

                    var printWindow =
                        frame.contentWindow;

                    var printDocument =
                        frame.contentDocument;

                    if (
                        !printWindow ||
                        !printDocument ||
                        !printDocument.querySelector(
                            '.weekly-inventory-print-table'
                        )
                    ) {

                        throw new Error(
                            'The print document could not be loaded.'
                        );
                    }

                    function openPrintDialog() {

                        try {

                            printWindow.focus();

                            printWindow.print();

                        } catch (error) {

                            console.error(error);

                            alert(
                                'Unable to open the print dialog. Please try again.'
                            );

                        } finally {

                            resetButton();
                        }
                    }

                    if (printDocument.fonts) {

                        printDocument.fonts.ready.then(
                            openPrintDialog,
                            openPrintDialog
                        );

                    } else {

                        openPrintDialog();
                    }

                } catch (error) {

                    console.error(error);

                    resetButton();

                    alert(
                        'Unable to prepare the Weekly Inventory Report.'
                    );
                }
            };

            frame.src =
                button.getAttribute('data-print-url');

        }
    );

})();
</script>

@endsection
