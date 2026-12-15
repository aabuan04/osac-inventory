@extends('layouts.admin_master')
@section('content')
<div class="card mb-4">
    <div class="card-header">
        <i class="fas fa-edit mr-1"></i> Edit Receiving #{{ $receiving->id }}
    </div>
    <div class="card-body">
        @include('Admin.partials.receiving_form')
    </div>
</div>
@endsection
@section('script')
<script src="{{ asset('js/encoding.js') }}?v=4"></script>
@endsection
