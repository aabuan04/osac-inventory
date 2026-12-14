@extends('layouts.admin_master')
@section('content')
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="fas fa-comment-alt mr-1"></i> Client Satisfaction Responses</span>
        <a href="{{ route('csm.create') }}" class="btn btn-success btn-sm">Record CSM Response</a>
    </div>
    <div class="card-body">
        @include('Admin.partials.messages')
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
