<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="utf-8">

    <title>
        OSAC Monthly Sales Report {{ $month }}
    </title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9pt;
            margin: 0;
            color: #000;
        }

        h2 {
            margin: 0 0 1mm;
            font-size: 13pt;
            text-align: center;
        }

        .sub {
            margin: 0 0 3mm;
            text-align: center;
            font-weight: bold;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: auto;
        }

        th,
        td {
            border: 1px solid #444;
            padding: 1mm 1.5mm;
            vertical-align: top;
        }

        th {
            background: #e6e6e6;
        }

        td.num,
        th.num {
            text-align: right;
            white-space: nowrap;
        }

        td.d {
            white-space: nowrap;
        }

        thead {
            display: table-header-group;
        }

        tr {
            page-break-inside: avoid;
        }

        tfoot td {
            font-weight: bold;
            background: #e6e6e6;
        }

        .bar {
            background: #f4f4f4;
            border-bottom: 1px solid #ccc;
            padding: 8px 12px;
            margin-bottom: 8px;
            font-size: 13px;
        }

        .bar button {
            padding: 4px 12px;
        }

        @media print {

            .bar {
                display: none;
            }

            .page {
                padding: 0 12mm;
            }
        }

        @media screen {

            .page {
                padding: 0 12px 12px;
            }
        }

    </style>

    @include('Admin.partials.print_css')

</head>

<body>

<div class="bar">

    <a href="{{ route('report.osac', ['month' => $month]) }}"
       style="margin-right:10px">

        &larr; Back to Monthly Sales Report

    </a>

    <button onclick="window.print()">

        Print / Save as PDF

    </button>

    In the print window, choose the <b>Paper size</b>
    and <b>Layout</b> under "More settings".
    Choose "Save as PDF" as the destination to make a PDF.

</div>

<table class="pgt">

    <thead class="pgh">

        <tr class="pgr">

            <td class="pgc">

                <div class="sp"></div>

            </td>

        </tr>

    </thead>

    <tbody class="pgb">

        <tr class="pgr">

            <td class="pgc">

                <div class="page">

                    @include('Admin.partials.letterhead')

                    <h2>

                        ONE STOP AGRIBUSINESS CENTER (OSAC)

                    </h2>

                    <p class="sub">

                        MONTHLY SALES REPORT -

                        {{ strtoupper(\Carbon\Carbon::parse($report['start'])->format('F Y')) }}

                    </p>

                    <p style="font-size:10px">

                        Enterprise Name reflects the currently verified
                        supplier assigned to each product.

                    </p>

                    <table>

                        <thead>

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

                            @foreach ($report['rows'] as $x)

                                <tr>

                                    <td class="d">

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

                            @endforeach

                        </tbody>

                        <tfoot>

                            <tr>

                                <td colspan="6"
                                    style="text-align:right">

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

            </td>

        </tr>

    </tbody>

    <tfoot class="pgf">

        <tr class="pgr">

            <td class="pgc">

                <div class="sp"></div>

            </td>

        </tr>

    </tfoot>

</table>

</body>

</html>