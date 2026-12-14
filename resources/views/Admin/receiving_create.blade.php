@extends('layouts.admin_master')
@section('content')
<div class="card mb-4">
    <div class="card-header">
        <i class="fas fa-truck-loading mr-1"></i> Product Receiving Form
    </div>
    <div class="card-body">
        @include('Admin.partials.receiving_form')
    </div>
</div>
@endsection
@section('script')
<script src="{{ asset('js/encoding.js') }}?v=3"></script>
@endsection
