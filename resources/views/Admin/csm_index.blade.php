@extends('layouts.admin_master')
@section('content')
<div class="card mb-4 csm-response-list">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <h2 class="csm-summary-title"><i class="fas fa-clipboard-list mr-1"></i> CSM Responses</h2>
            <p class="csm-summary-subtitle mb-0">View, print, and manage recorded client feedback forms.</p>
        </div>
        <div class="no-print">
            <a href="{{ route('csm.summary') }}" class="btn btn-outline-success btn-sm mr-1">View Summary</a>
            <a href="{{ route('csm.create') }}" class="btn btn-success btn-sm">Record CSM Response</a>
        </div>
    </div>
    <div class="card-body">
        @include('Admin.partials.messages')

        <form method="GET" action="{{ route('csm.index') }}" class="csm-summary-filters no-print mb-4">
            <div class="form-row align-items-end">
                <div class="form-group col-sm-4 mb-sm-0">
                    <label for="response-from">Recorded from</label>
                    <input type="date" id="response-from" name="from" class="form-control" value="{{ $from }}">
                </div>
                <div class="form-group col-sm-4 mb-sm-0">
                    <label for="response-to">Recorded through</label>
                    <input type="date" id="response-to" name="to" class="form-control" value="{{ $to }}">
                </div>
                <div class="form-group col-sm-4 mb-sm-0">
                    <button type="submit" class="btn btn-success">Apply dates</button>
                    @if ($from || $to)
                        <a href="{{ route('csm.index') }}" class="btn btn-outline-secondary ml-1">Clear</a>
                    @endif
                </div>
            </div>
        </form>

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
