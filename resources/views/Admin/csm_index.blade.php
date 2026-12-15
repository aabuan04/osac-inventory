@extends('layouts.admin_master')
@section('content')
<style>
    .csm-response-list { overflow: hidden; border: 0; border-radius: 12px; box-shadow: 0 8px 24px rgba(24, 39, 28, .08); }
    .csm-response-header { gap: 1rem; padding: 1.15rem 1.35rem; background: #fff; border-bottom: 1px solid #e8ece8; }
    .csm-response-heading { display: flex; align-items: center; gap: .8rem; }
    .csm-response-heading-icon { display: inline-flex; width: 42px; height: 42px; flex: 0 0 42px; align-items: center; justify-content: center; border-radius: 12px; background: #eaf2ec; color: #315f42; font-size: 1.05rem; }
    .csm-response-title { margin: 0 0 .2rem; color: #203728; font-size: 1.2rem; font-weight: 700; }
    .csm-response-subtitle { color: #6b756d; font-size: .86rem; }
    .csm-response-header-actions { display: flex; flex-wrap: wrap; gap: .45rem; }
    .csm-response-header-actions .btn { border-radius: 7px; }
    .csm-response-list .card-body { padding: 1.2rem 1.35rem; }
    .csm-response-toolbar { display: flex; align-items: center; justify-content: space-between; gap: .85rem; margin-bottom: 1rem; }
    .csm-response-count { color: #667168; font-size: .82rem; white-space: nowrap; }
    .csm-response-count strong { color: #203728; }
    .csm-response-filter { display: flex; align-items: end; flex-wrap: wrap; gap: .55rem; margin: 0; padding: .8rem; border: 1px solid #e6ebe7; border-radius: 9px; background: #f7f9f7; }
    .csm-response-filter .form-group { margin: 0; }
    .csm-response-filter label { display: block; margin-bottom: .25rem; color: #58645a; font-size: .75rem; font-weight: 600; }
    .csm-response-filter .form-control { min-width: 165px; height: 36px; border-color: #dce3dd; border-radius: 6px; font-size: .84rem; }
    .csm-response-filter .btn { height: 36px; border-radius: 6px; }
    .csm-response-table { margin-bottom: 0; color: #344239; font-size: .86rem; }
    .csm-response-table thead th { padding: .75rem .7rem; border-top: 0; border-bottom: 1px solid #dfe6e0; background: #f4f7f4; color: #5b695e; font-size: .7rem; font-weight: 700; letter-spacing: .045em; text-transform: uppercase; white-space: nowrap; }
    .csm-response-table tbody td { padding: .8rem .7rem; border-top: 1px solid #edf0ed; vertical-align: middle; }
    .csm-response-table tbody tr:hover { background: #f8faf8; }
    .csm-response-date { color: #27392d; font-weight: 600; white-space: nowrap; }
    .csm-intervention-tags { display: flex; flex-wrap: wrap; gap: .25rem; min-width: 130px; }
    .csm-intervention-tag { display: inline-block; padding: .2rem .45rem; border-radius: 20px; background: #edf4ee; color: #315f42; font-size: .72rem; line-height: 1.25; }
    .csm-intervention-other { flex-basis: 100%; color: #68736a; font-size: .75rem; }
    .csm-receiving-ref { display: block; color: #344239; font-weight: 600; }
    .csm-receiving-supplier { display: block; margin-top: .15rem; color: #788179; font-size: .75rem; }
    .csm-rating-badge { display: inline-block; min-width: 57px; padding: .28rem .45rem; border-radius: 20px; background: #eaf3eb; color: #315f42; font-size: .76rem; font-weight: 700; text-align: center; white-space: nowrap; }
    .csm-rating-empty { background: #f0f1f0; color: #717872; font-weight: 500; }
    .csm-recorded-by { color: #566158; }
    .csm-response-pagination { margin-top: 1rem; }
    .csm-response-pagination nav { display: flex; justify-content: flex-end; }
    .csm-response-empty { padding: 2rem 1rem !important; color: #69756c; text-align: center; }
    .csm-response-empty i { display: block; margin-bottom: .55rem; color: #9aa79d; font-size: 1.5rem; }
    .csm-response-empty strong { display: block; margin-bottom: .25rem; color: #344239; }
    @media (max-width: 767.98px) {
        .csm-response-header { align-items: flex-start !important; flex-direction: column; padding: 1rem; }
        .csm-response-header-actions { width: 100%; }
        .csm-response-list .card-body { padding: 1rem; }
        .csm-response-toolbar { align-items: stretch; flex-direction: column; }
        .csm-response-count { white-space: normal; }
        .csm-response-filter { align-items: stretch; }
        .csm-response-filter .form-group { flex: 1 1 150px; }
        .csm-response-filter .form-control { width: 100%; min-width: 0; }
    }
</style>

<div class="card mb-4 csm-response-list">
    <div class="card-header csm-response-header d-flex justify-content-between align-items-center">
        <div class="csm-response-heading">
            <span class="csm-response-heading-icon" aria-hidden="true"><i class="fas fa-clipboard-list"></i></span>
            <div>
                <h2 class="csm-response-title">CSM Responses</h2>
                <p class="csm-response-subtitle mb-0">Review and manage recorded client feedback forms.</p>
            </div>
        </div>
        <div class="csm-response-header-actions no-print">
            <a href="{{ route('csm.summary') }}" class="btn btn-sm btn-view"><i class="fas fa-chart-pie mr-1" aria-hidden="true"></i> View Summary</a>
            <a href="{{ route('csm.create') }}" class="btn btn-success btn-sm"><i class="fas fa-plus mr-1" aria-hidden="true"></i> Record Response</a>
        </div>
    </div>

    <div class="card-body">
        @include('Admin.partials.messages')

        <div class="csm-response-toolbar no-print">
            <div class="csm-response-count">
                @if ($responses->total())
                    Showing <strong>{{ number_format($responses->firstItem()) }}–{{ number_format($responses->lastItem()) }}</strong>
                    of <strong>{{ number_format($responses->total()) }}</strong> responses
                @else
                    <strong>0 responses</strong>
                @endif
            </div>

            <form method="GET" action="{{ route('csm.index') }}" class="csm-response-filter">
                <div class="form-group">
                    <label for="response-from">Recorded from</label>
                    <input type="date" id="response-from" name="from" class="form-control" value="{{ $from }}">
                </div>
                <div class="form-group">
                    <label for="response-to">Recorded through</label>
                    <input type="date" id="response-to" name="to" class="form-control" value="{{ $to }}">
                </div>
                <div class="form-group d-flex align-items-end">
                    <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-filter mr-1" aria-hidden="true"></i> Apply</button>
                    @if ($from || $to)
                        <a href="{{ route('csm.index') }}" class="btn btn-outline-secondary btn-sm ml-1">Clear</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table csm-response-table">
                <thead>
                    <tr>
                        <th>Date Recorded</th>
                        <th>Intervention</th>
                        <th>Receiving Link</th>
                        <th>Overall Rating</th>
                        <th>Recorded By</th>
                        <th><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($responses as $response)
                        <tr>
                            <td><time class="csm-response-date" datetime="{{ $response->created_at->toDateString() }}">{{ $response->created_at->format('M d, Y') }}</time></td>
                            <td>
                                <div class="csm-intervention-tags">
                                    @forelse ($response->interventions ?: [] as $intervention)
                                        <span class="csm-intervention-tag">{{ $intervention }}</span>
                                    @empty
                                        <span class="text-muted">&mdash;</span>
                                    @endforelse
                                    @if ($response->intervention_other)
                                        <span class="csm-intervention-other">{{ $response->intervention_other }}</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                @if ($response->receiving)
                                    <span class="csm-receiving-ref">{{ $response->receiving->paper_ref ?: 'Receiving #' . $response->receiving->id }}</span>
                                    @if (optional($response->receiving->supplier)->name)
                                        <span class="csm-receiving-supplier">{{ optional($response->receiving->supplier)->name }}</span>
                                    @endif
                                @else
                                    <span class="text-muted">&mdash;</span>
                                @endif
                            </td>
                            <td>
                                @if ($response->overall_rating)
                                    <span class="csm-rating-badge">{{ $response->overall_rating }} / 5</span>
                                @else
                                    <span class="csm-rating-badge csm-rating-empty">Not answered</span>
                                @endif
                            </td>
                            <td class="csm-recorded-by">{{ optional($response->submitter)->name ?: '—' }}</td>
                            <td>
                                <a href="{{ route('csm.show', $response->id) }}" class="btn btn-sm btn-view">
                                    <i class="fas fa-eye mr-1" aria-hidden="true"></i> View
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="csm-response-empty">
                                <i class="far fa-folder-open" aria-hidden="true"></i>
                                @if ($from || $to)
                                    <strong>No responses found for these dates.</strong>
                                    <a href="{{ route('csm.index') }}" class="btn btn-sm btn-outline-secondary mt-2">Clear date filters</a>
                                @else
                                    <strong>No CSM responses yet.</strong>
                                    <span>Recorded client feedback will appear here.</span>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($responses->hasPages())
            <div class="csm-response-pagination no-print">{{ $responses->links() }}</div>
        @endif
    </div>
</div>
@endsection
