@extends('layouts.admin_master')
@section('print_page_size')
<style>
    @media print {
        .csm-response-list, .csm-summary-filters, .csm-summary-header-actions { display: none !important; }
        .csm-summary-card { border: 0 !important; box-shadow: none !important; }
        .csm-summary-section, .csm-summary-section tr { page-break-inside: avoid; break-inside: avoid; }
    }
</style>
@endsection
@section('content')
<div class="card mb-4 csm-summary-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <h2 class="csm-summary-title"><i class="fas fa-chart-bar mr-1"></i> CSM Summary</h2>
            <p class="csm-summary-subtitle mb-1">Aggregate counts and satisfaction averages for reporting and accomplishments.</p>
            <p class="csm-summary-period mb-0">
                <strong>Reporting period:</strong>
                @if ($from && $to)
                    {{ \Carbon\Carbon::parse($from)->format('M d, Y') }} to {{ \Carbon\Carbon::parse($to)->format('M d, Y') }}
                @elseif ($from)
                    From {{ \Carbon\Carbon::parse($from)->format('M d, Y') }}
                @elseif ($to)
                    Through {{ \Carbon\Carbon::parse($to)->format('M d, Y') }}
                @else
                    All recorded responses
                @endif
                <span class="d-none d-print-inline"> &middot; Prepared {{ now()->format('M d, Y') }}</span>
            </p>
        </div>
        <div class="csm-summary-header-actions no-print">
            @if ($from || $to)
                <span class="badge badge-info mr-2">Date filtered</span>
            @else
                <span class="badge badge-success mr-2">All records</span>
            @endif
            <button type="button" class="btn btn-outline-success" onclick="window.print()">
                <i class="fas fa-print mr-1" aria-hidden="true"></i> Print summary
            </button>
        </div>
    </div>
    <div class="card-body">
        @include('Admin.partials.messages')

        <form method="GET" action="{{ route('csm.index') }}" class="csm-summary-filters no-print mb-4">
            <div class="form-row align-items-end">
                <div class="form-group col-sm-4 mb-sm-0">
                    <label for="csm-from">Recorded from</label>
                    <input type="date" id="csm-from" name="from" class="form-control" value="{{ $from }}">
                </div>
                <div class="form-group col-sm-4 mb-sm-0">
                    <label for="csm-to">Recorded through</label>
                    <input type="date" id="csm-to" name="to" class="form-control" value="{{ $to }}">
                </div>
                <div class="form-group col-sm-4 mb-sm-0">
                    <button type="submit" class="btn btn-success">Apply dates</button>
                    @if ($from || $to)
                        <a href="{{ route('csm.index') }}" class="btn btn-outline-secondary ml-1">Clear</a>
                    @endif
                </div>
            </div>
        </form>

        <div class="row mb-3">
            <div class="col-md-6 mb-3 mb-md-0">
                <div class="csm-summary-metric">
                    <span class="csm-summary-metric-label">CSM responses</span>
                    <strong class="csm-summary-metric-value">{{ number_format($summary['totalResponses']) }}</strong>
                    <small>Forms recorded in the selected period</small>
                </div>
            </div>
            <div class="col-md-6">
                <div class="csm-summary-metric">
                    <span class="csm-summary-metric-label">Overall rating average</span>
                    <strong class="csm-summary-metric-value">
                        {{ $summary['overallRatingAverage'] === null ? '—' : number_format($summary['overallRatingAverage'], 2) . ' / 5' }}
                    </strong>
                    <small>{{ number_format($summary['overallRatingCount']) }} answered rating{{ $summary['overallRatingCount'] === 1 ? '' : 's' }}</small>
                </div>
            </div>
        </div>

        <div class="row">
            @foreach ([
                'Beneficiary categories' => $summary['beneficiaryCategories'],
                'Client types' => $summary['clientTypes'],
                'Client flags' => $summary['clientFlags'],
                'Interventions' => $summary['interventions'],
            ] as $title => $counts)
                <div class="col-lg-6 mb-3">
                    <section class="csm-summary-section" aria-label="{{ $title }} summary">
                        <h3>{{ $title }}</h3>
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr><th>{{ $title }}</th><th class="text-right">Responses</th></tr>
                                </thead>
                                <tbody>
                                    @foreach ($counts as $label => $count)
                                        <tr>
                                            <td>{{ $label }}</td>
                                            <td class="text-right font-weight-bold">{{ number_format($count) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>
            @endforeach
        </div>

        <section class="csm-summary-section">
            <h3>SQD average ratings</h3>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr><th>Rating item</th><th class="text-right">Average / 5</th><th class="text-right">Answered</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($summary['sqdAverages'] as $rating)
                            <tr>
                                <td>{{ $rating['label'] }}</td>
                                <td class="text-right font-weight-bold">{{ $rating['average'] === null ? '—' : number_format($rating['average'], 2) }}</td>
                                <td class="text-right">{{ number_format($rating['count']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <p class="csm-summary-note small text-muted mb-0 mt-3">
            Counts represent CSM forms, not the number of people in a beneficiary group. A form with multiple selections is counted under each selected option.
        </p>
    </div>
</div>

<div class="card mb-4 csm-response-list no-print">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="fas fa-comment-alt mr-1"></i> Client Satisfaction Responses</span>
        <a href="{{ route('csm.create') }}" class="btn btn-success btn-sm">Record CSM Response</a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Date Recorded</th>
                        <th>Intervention</th>
                        <th>Receiving Link</th>
                        <th>Overall Rating</th>
                        <th>Recorded By</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($responses as $response)
                        <tr>
                            <td>{{ $response->created_at->format('M d, Y') }}</td>
                            <td>{{ implode(', ', $response->interventions ?: []) }}{{ $response->intervention_other ? ': ' . $response->intervention_other : '' }}</td>
                            <td>
                                @if ($response->receiving)
                                    {{ $response->receiving->paper_ref ?: 'Receiving #' . $response->receiving->id }}
                                    &middot; {{ optional($response->receiving->supplier)->name }}
                                @else
                                    -
                                @endif
                            </td>
                            <td>{{ $response->overall_rating ? $response->overall_rating . ' / 5' : 'Not answered' }}</td>
                            <td>{{ optional($response->submitter)->name ?: '-' }}</td>
                            <td><a href="{{ route('csm.show', $response->id) }}" class="btn btn-sm btn-outline-success">View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted">No CSM responses recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $responses->links() }}
    </div>
</div>
@endsection
