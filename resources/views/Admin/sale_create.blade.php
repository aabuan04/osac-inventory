@extends('layouts.admin_master')
@section('content')
<div class="card mb-4">
    <div class="card-header">
        <i class="fas fa-cash-register mr-1"></i> OSAC Sales Form
    </div>
    <div class="card-body">
        @include('Admin.partials.sale_form')
    </div>
</div>
@endsection
@section('script')
<script src="{{ asset('js/encoding.js') }}?v=1"></script>
@endsection
