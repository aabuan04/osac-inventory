@extends('layouts.admin_master')
@section('own_letterhead', '1')
@section('content')
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>CSM Response #{{ $response->id }}</span>
        <div class="no-print">
            <a href="{{ route('csm.print', $response->id) }}" target="_blank" rel="noopener" class="btn btn-success btn-sm">Print exact form</a>
            @if (auth()->user()->is_admin || (int) $response->submitted_by === (int) auth()->id())
                <a href="{{ route('csm.edit', $response->id) }}" class="btn btn-info btn-sm">Edit</a>
            @endif
            <a href="{{ route('csm.index') }}" class="btn btn-secondary btn-sm">Back</a>
        </div>
    </div>
    <div class="card-body">
        @include('Admin.partials.messages')
        <iframe
            class="csm-pdf-preview"
            src="{{ route('csm.print', $response->id) }}"
            title="Original Client Satisfaction Measurement form with saved responses"
        ></iframe>
    </div>
</div>
<style>
    .csm-pdf-preview {
        display: block;
        width: 100%;
        height: 1300px;
        border: 0;
        background: #fff;
    }

    @media (max-width: 767px) {
        .csm-pdf-preview { height: 1000px; }
    }
</style>
@endsection
