
@extends('layouts.admin_master')

@section('print_page_size')
<style>
    .csm-print-report {
        display: none !important;
    }

    @@page {
        size: A4 landscape;
        margin: 0;
    }

    @@media print {

        .csm-summary-card,
        .csm-summary-filters,
        .csm-summary-header-actions,
        .amad-skip-link,
        .sb-topnav,
        #layoutSidenav_nav,
        .amad-foot,
        .no-print,
        footer {
            display: none !important;
        }

        html,
        body {
            width: 100% !important;
            height: auto !important;
            min-height: 0 !important;
            margin: 0 !important;
            padding: 0 !important;
            overflow: visible !important;
            background: #fff !important;
        }

        .amad-wrap,
        #layoutSidenav_content,
        main.amad-main {
            display: block !important;
            width: 100% !important;
            height: auto !important;
            min-height: 0 !important;
            max-height: none !important;
            margin: 0 !important;
            overflow: visible !important;
        }

        body main.amad-main {
            box-sizing: border-box !important;
            padding: 5mm 8mm !important;
        }

        table.pgt,
        tbody.pgb,
        tr.pgr,
        td.pgc {
            display: block !important;
            width: 100% !important;
            height: auto !important;
            min-height: 0 !important;
            margin: 0 !important;
            padding: 0 !important;
            border: 0 !important;
        }

        thead.pgh,
        tfoot.pgf,
        .pgh .sp,
        .pgf .sp {
            display: none !important;
        }

        .lh {
            margin: 0 0 2mm !important;
            padding: 0 !important;
        }

        .lh img {
            width: 17mm !important;
            height: 17mm !important;
            object-fit: contain !important;
        }

        .lh-text {
            font-family: "Times New Roman", serif !important;
            font-size: 10pt !important;
            line-height: 1.05 !important;
        }

        /* PRINT REPORT */

        .csm-print-report {
            display: block !important;
            width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
            background: #fff !important;
            color: #000 !important;
            font-family: "Times New Roman", serif !important;
            font-size: 11pt !important;
            line-height: 1.05 !important;
        }

        .csm-print-report * {
            box-sizing: border-box;
            font-family: "Times New Roman", serif !important;
            color: #000 !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* REPORT HEADER */

        .csm-report-header {
            border-top: 1px solid #000;
            padding-top: 1.5mm;
            margin-bottom: 1.5mm;
            text-align: center;
        }

        .csm-report-title {
            font-size: 15pt !important;
            font-weight: bold !important;
            line-height: 1.1 !important;
            margin: 0 !important;
        }

        .csm-report-subtitle {
            font-size: 12pt !important;
            font-weight: bold !important;
            margin: .5mm 0 0 !important;
            line-height: 1.1 !important;
        }

        .csm-report-period {
            display: flex !important;
            justify-content: space-between;
            align-items: center;
            font-size: 10pt !important;
            margin: 1.5mm 0 !important;
        }

        /* REPORT TABLES */

        .csm-report-table {
            width: 100% !important;
            border-collapse: collapse !important;
            table-layout: fixed !important;
            border: 1px solid #000 !important;
            margin: 0 !important;
        }

        .csm-report-table th,
        .csm-report-table td {
            border: 1px solid #000 !important;
            padding: .45mm 1.5mm !important;
            font-size: 11pt !important;
            line-height: 1.05 !important;
            vertical-align: middle !important;
            background: #fff;
            overflow-wrap: break-word;
        }

        .csm-report-table th {
            font-weight: bold !important;
        }

        .csm-report-table .csm-section-heading {
            background: #dedede !important;
            text-align: left !important;
            font-size: 11pt !important;
            font-weight: bold !important;
            padding: .7mm 1.5mm !important;
        }

        .csm-report-table .csm-column-heading {
            background: #f0f0f0 !important;
            font-weight: bold !important;
            text-align: left;
        }

        .csm-report-table .csm-number {
            text-align: center !important;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }

        .csm-report-table tr {
            break-inside: avoid !important;
            page-break-inside: avoid !important;
        }

        /* OVERALL SUMMARY */

        .csm-print-overview {
            margin-bottom: 2mm !important;
        }

        .csm-print-overview .csm-overview-label {
            background: #f0f0f0 !important;
            text-align: center !important;
            font-size: 11pt !important;
        }

        .csm-print-overview .csm-overview-value {
            text-align: center !important;
            font-size: 13pt !important;
            font-weight: bold !important;
            padding: .7mm !important;
        }

        /* SIDE-BY-SIDE SECTIONS */

        .csm-print-columns {
            display: grid !important;
            grid-template-columns:
                minmax(0, 1fr)
                minmax(0, 1.08fr);
            gap: 3mm;
            align-items: start;
            width: 100% !important;
        }

        .csm-print-column {
            min-width: 0 !important;
            width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        .csm-report-note {
            font-size: 9pt !important;
            line-height: 1.1 !important;
            margin: 2mm 0 0 !important;
            padding: 0 !important;
            text-align: left;
        }

        .csm-print-report table {
            page-break-before: auto !important;
            page-break-after: auto !important;
        }
    }
</style>
@endsection

@section('content')

{{-- ORIGINAL CSM SUMMARY DASHBOARD --}}

<div class="card mb-4 csm-summary-card">

    <div class="card-header d-flex justify-content-between align-items-center">

        <div>

            <h2 class="csm-summary-title">
                <i class="fas fa-chart-bar mr-1"></i>
                CSM Summary
            </h2>

            <p class="csm-summary-subtitle mb-1">
                Aggregate counts and satisfaction averages for reporting and accomplishments.
            </p>

            <p class="csm-summary-period mb-0">

                <strong>Reporting period:</strong>

                @if ($from && $to)

                    {{ \Carbon\Carbon::parse($from)->format('M d, Y') }}
                    to
                    {{ \Carbon\Carbon::parse($to)->format('M d, Y') }}

                @elseif ($from)

                    From {{ \Carbon\Carbon::parse($from)->format('M d, Y') }}

                @elseif ($to)

                    Through {{ \Carbon\Carbon::parse($to)->format('M d, Y') }}

                @else

                    All recorded responses

                @endif

                <span class="d-none d-print-inline">
                    &middot; Prepared {{ now()->format('M d, Y') }}
                </span>

            </p>

        </div>

        <div class="csm-summary-header-actions no-print">

            @if ($from || $to)

                <span class="badge badge-info mr-2">
                    Date filtered
                </span>

            @else

                <span class="badge badge-success mr-2">
                    All records
                </span>

            @endif

            <a
                href="{{ route('csm.index') }}"
                class="btn btn-outline-secondary mr-1"
            >
                Responses
            </a>

            <button
                type="button"
                class="btn btn-outline-success"
                onclick="window.print()"
            >
                <i class="fas fa-print mr-1" aria-hidden="true"></i>
                Print summary
            </button>

        </div>

    </div>

    <div class="card-body">

        @include('Admin.partials.messages')

        {{-- DATE FILTERS --}}

        <form
            method="GET"
            action="{{ route('csm.summary') }}"
            class="csm-summary-filters no-print mb-4"
        >

            <div class="form-row align-items-end">

                <div class="form-group col-sm-4 mb-sm-0">

                    <label for="csm-from">
                        Recorded from
                    </label>

                    <input
                        type="date"
                        id="csm-from"
                        name="from"
                        class="form-control"
                        value="{{ $from }}"
                    >

                </div>

                <div class="form-group col-sm-4 mb-sm-0">

                    <label for="csm-to">
                        Recorded through
                    </label>

                    <input
                        type="date"
                        id="csm-to"
                        name="to"
                        class="form-control"
                        value="{{ $to }}"
                    >

                </div>

                <div class="form-group col-sm-4 mb-sm-0">

                    <button type="submit" class="btn btn-success">
                        Apply dates
                    </button>

                    @if ($from || $to)

                        <a
                            href="{{ route('csm.summary') }}"
                            class="btn btn-outline-secondary ml-1"
                        >
                            Clear
                        </a>

                    @endif

                </div>

            </div>

        </form>

        {{-- SUMMARY METRICS --}}

        <div class="row mb-3">

            <div class="col-md-6 mb-3 mb-md-0">

                <div class="csm-summary-metric">

                    <span class="csm-summary-metric-label">
                        CSM responses
                    </span>

                    <strong class="csm-summary-metric-value">
                        {{ number_format($summary['totalResponses']) }}
                    </strong>

                    <small>
                        Forms recorded in the selected period
                    </small>

                </div>

            </div>

            <div class="col-md-6">

                <div class="csm-summary-metric">

                    <span class="csm-summary-metric-label">
                        Overall rating average
                    </span>

                    <strong class="csm-summary-metric-value">

                        @if ($summary['overallRatingAverage'] === null)

                            &mdash;

                        @else

                            {{ number_format($summary['overallRatingAverage'], 2) . ' / 5' }}

                        @endif

                    </strong>

                    <small>
                        {{ number_format($summary['overallRatingCount']) }}
                        answered rating{{ $summary['overallRatingCount'] === 1 ? '' : 's' }}
                    </small>

                </div>

            </div>

        </div>

        {{-- ORIGINAL SUMMARY TABLES --}}

        <div class="row">

            @foreach ([
                'Beneficiary categories' => $summary['beneficiaryCategories'],
                'Client types' => $summary['clientTypes'],
                'Client flags' => $summary['clientFlags'],
                'Interventions' => $summary['interventions'],
            ] as $title => $counts)

                <div class="col-lg-6 mb-3">

                    <section
                        class="csm-summary-section"
                        aria-label="{{ $title }} summary"
                    >

                        <h3>{{ $title }}</h3>

                        <div class="table-responsive">

                            <table class="table table-sm mb-0">

                                <thead>

                                    <tr>

                                        <th>{{ $title }}</th>

                                        <th class="text-right">
                                            Responses
                                        </th>

                                    </tr>

                                </thead>

                                <tbody>

                                    @foreach ($counts as $label => $count)

                                        <tr>

                                            <td>{{ $label }}</td>

                                            <td class="text-right font-weight-bold">
                                                {{ number_format($count) }}
                                            </td>

                                        </tr>

                                    @endforeach

                                </tbody>

                            </table>

                        </div>

                    </section>

                </div>

            @endforeach

        </div>

        {{-- SQD AVERAGE RATINGS --}}

        <section class="csm-summary-section">

            <h3>SQD average ratings</h3>

            <div class="table-responsive">

                <table class="table table-sm mb-0">

                    <thead>

                        <tr>

                            <th>Rating item</th>

                            <th class="text-right">
                                Average / 5
                            </th>

                            <th class="text-right">
                                Answered
                            </th>

                        </tr>

                    </thead>

                    <tbody>

                        @foreach ($summary['sqdAverages'] as $rating)

                            <tr>

                                <td>
                                    {{ $rating['label'] }}
                                </td>

                                <td class="text-right font-weight-bold">

                                    @if ($rating['average'] === null)

                                        &mdash;

                                    @else

                                        {{ number_format($rating['average'], 2) }}

                                    @endif

                                </td>

                                <td class="text-right">
                                    {{ number_format($rating['count']) }}
                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        </section>

        <p class="csm-summary-note small text-muted mb-0 mt-3">

            Counts represent CSM forms, not the number of people in a
            beneficiary group. A form with multiple selections is counted
            under each selected option.

        </p>

    </div>

</div>

{{-- =========================================================
     PRINT-ONLY CSM SUMMARY REPORT
     A4 LANDSCAPE - COMPACT ONE-PAGE LAYOUT
     ========================================================= --}}

<div class="csm-print-report">

    {{-- REPORT HEADER --}}

    <div class="csm-report-header">

        <h1 class="csm-report-title">
            CLIENT SATISFACTION MEASUREMENT
        </h1>

        <h2 class="csm-report-subtitle">
            Summary Report
        </h2>

    </div>

    {{-- REPORTING PERIOD --}}

    <div class="csm-report-period">

        <div>

            <strong>Reporting Period:</strong>

            @if ($from && $to)

                {{ \Carbon\Carbon::parse($from)->format('F d, Y') }}
                to
                {{ \Carbon\Carbon::parse($to)->format('F d, Y') }}

            @elseif ($from)

                From {{ \Carbon\Carbon::parse($from)->format('F d, Y') }}

            @elseif ($to)

                Through {{ \Carbon\Carbon::parse($to)->format('F d, Y') }}

            @else

                All recorded responses

            @endif

        </div>

        <div>

            <strong>Date Prepared:</strong>
            {{ now()->format('F d, Y') }}

        </div>

    </div>

    {{-- I. OVERALL SUMMARY --}}

    <table class="csm-report-table csm-print-overview">

        <colgroup>

            <col style="width: 33.33%;">
            <col style="width: 33.34%;">
            <col style="width: 33.33%;">

        </colgroup>

        <tbody>

            <tr>

                <th colspan="3" class="csm-section-heading">
                    I. OVERALL SUMMARY
                </th>

            </tr>

            <tr>

                <th class="csm-overview-label">
                    Total CSM Responses
                </th>

                <th class="csm-overview-label">
                    Overall Rating Average
                </th>

                <th class="csm-overview-label">
                    Answered Ratings
                </th>

            </tr>

            <tr>

                <td class="csm-overview-value">
                    {{ number_format($summary['totalResponses']) }}
                </td>

                <td class="csm-overview-value">

                    {{ $summary['overallRatingAverage'] === null
                        ? '—'
                        : number_format($summary['overallRatingAverage'], 2) . ' / 5' }}

                </td>

                <td class="csm-overview-value">
                    {{ number_format($summary['overallRatingCount']) }}
                </td>

            </tr>

        </tbody>

    </table>

    @php

        $beneficiaryRows = collect(
            $summary['beneficiaryCategories']
        )->map(function ($count, $label) {

            return [
                'label' => $label,
                'count' => $count,
            ];

        })->values();

        $clientRows = collect(
            $summary['clientTypes']
        )->map(function ($count, $label) {

            return [
                'label' => $label,
                'count' => $count,
                'heading' => false,
            ];

        })->values();

        $clientRows->push([

            'label' => 'Client Flags',
            'count' => null,
            'heading' => true,

        ]);

        foreach ($summary['clientFlags'] as $label => $count) {

            $clientRows->push([

                'label' => $label,
                'count' => $count,
                'heading' => false,

            ]);

        }

        $profileRowCount = max(

            $beneficiaryRows->count(),
            $clientRows->count()

        );

        $interventionRows = collect(
            $summary['interventions']
        )->map(function ($count, $label) {

            return [
                'label' => $label,
                'count' => $count,
            ];

        })->values();

        $ratingRows = collect(
            $summary['sqdAverages']
        )->values();

        $serviceRowCount = max(

            $interventionRows->count(),
            $ratingRows->count()

        );

    @endphp

    {{-- SIDE-BY-SIDE REPORT SECTIONS --}}

    <div class="csm-print-columns">

        {{-- LEFT COLUMN --}}

        <div class="csm-print-column">

            <table class="csm-report-table">

                <colgroup>

                    <col style="width: 36%;">
                    <col style="width: 14%;">
                    <col style="width: 36%;">
                    <col style="width: 14%;">

                </colgroup>

                <tbody>

                    <tr>

                        <th colspan="4" class="csm-section-heading">
                            II. CLIENT AND BENEFICIARY PROFILE
                        </th>

                    </tr>

                    <tr>

                        <th class="csm-column-heading">
                            Beneficiary Categories
                        </th>

                        <th class="csm-column-heading csm-number">
                            Count
                        </th>

                        <th class="csm-column-heading">
                            Client Types
                        </th>

                        <th class="csm-column-heading csm-number">
                            Count
                        </th>

                    </tr>

                    @for ($i = 0; $i < $profileRowCount; $i++)

                        @php

                            $beneficiary = $beneficiaryRows->get($i);

                            $client = $clientRows->get($i);

                        @endphp

                        <tr>

                            {{-- BENEFICIARY CATEGORIES --}}

                            @if ($beneficiary)

                                <td>
                                    {{ $beneficiary['label'] }}
                                </td>

                                <td class="csm-number">
                                    {{ number_format($beneficiary['count']) }}
                                </td>

                            @else

                                <td>&nbsp;</td>
                                <td>&nbsp;</td>

                            @endif

                            {{-- CLIENT TYPES AND FLAGS --}}

                            @if ($client)

                                @if ($client['heading'])

                                    <th class="csm-column-heading">
                                        {{ $client['label'] }}
                                    </th>

                                    <th class="csm-column-heading csm-number">
                                        Count
                                    </th>

                                @else

                                    <td>
                                        {{ $client['label'] }}
                                    </td>

                                    <td class="csm-number">
                                        {{ number_format($client['count']) }}
                                    </td>

                                @endif

                            @else

                                <td>&nbsp;</td>
                                <td>&nbsp;</td>

                            @endif

                        </tr>

                    @endfor

                </tbody>

            </table>

        </div>

        {{-- RIGHT COLUMN --}}

        <div class="csm-print-column">

            <table class="csm-report-table">

                <colgroup>

                    <col style="width: 34%;">
                    <col style="width: 12%;">
                    <col style="width: 28%;">
                    <col style="width: 14%;">
                    <col style="width: 12%;">

                </colgroup>

                <tbody>

                    <tr>

                        <th colspan="5" class="csm-section-heading">
                            III. SERVICE INTERVENTIONS AND SQD RATINGS
                        </th>

                    </tr>

                    <tr>

                        <th class="csm-column-heading">
                            Interventions
                        </th>

                        <th class="csm-column-heading csm-number">
                            Count
                        </th>

                        <th class="csm-column-heading">
                            SQD Rating
                        </th>

                        <th class="csm-column-heading csm-number">
                            Avg. / 5
                        </th>

                        <th class="csm-column-heading csm-number">
                            Count
                        </th>

                    </tr>

                    @for ($i = 0; $i < $serviceRowCount; $i++)

                        @php

                            $intervention = $interventionRows->get($i);

                            $rating = $ratingRows->get($i);

                        @endphp

                        <tr>

                            {{-- INTERVENTIONS --}}

                            @if ($intervention)

                                <td>
                                    {{ $intervention['label'] }}
                                </td>

                                <td class="csm-number">
                                    {{ number_format($intervention['count']) }}
                                </td>

                            @else

                                <td>&nbsp;</td>
                                <td>&nbsp;</td>

                            @endif

                            {{-- SQD RATINGS --}}

                            @if ($rating)

                                <td>
                                    {{ $rating['label'] }}
                                </td>

                                <td class="csm-number">

                                    {{ $rating['average'] === null
                                        ? '—'
                                        : number_format($rating['average'], 2) }}

                                </td>

                                <td class="csm-number">
                                    {{ number_format($rating['count']) }}
                                </td>

                            @else

                                <td>&nbsp;</td>
                                <td>&nbsp;</td>
                                <td>&nbsp;</td>

                            @endif

                        </tr>

                    @endfor

                </tbody>

            </table>

        </div>

    </div>

</div>

@endsection
