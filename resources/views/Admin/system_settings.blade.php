@extends('layouts.admin_master')
@section('content')
<div class="card mb-4">
    <div class="card-header"><i class="fas fa-cog mr-1"></i> System Settings</div>
    <div class="card-body">
        @include('Admin.partials.messages')
        <form method="POST" action="{{ route('settings.save') }}" style="max-width:560px">
            @csrf
            <div class="form-group">
                <label>System start date</label>
                <input type="date" name="start_date" class="form-control" value="{{ old('start_date', $start) }}">
                <small class="form-text text-muted">
                    The day the system takes over from Excel. Leave it empty for no rule.
                    When set, new receiving, sales, pull outs and stock adjustments dated before it are refused. Keep older paper records separately. Record the counted existing inventory in Opening Stock once, then use normal transactions from this date onward. Existing saved records are not deleted.
                </small>
            </div>
            @if ($start)
                <div class="form-group">
                    <label>Reason for changing the date</label>
                    <input type="text" name="reason" class="form-control" maxlength="200" value="{{ old('reason') }}">
                </div>
            @endif
            <button type="submit" class="btn btn-success">Save</button>
        </form>
    </div>
</div>
@endsection
