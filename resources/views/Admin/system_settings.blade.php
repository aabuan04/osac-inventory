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
                    When it is set: a receiving dated before it is saved as a Supplier Record (history only, stock and money do not change),
                    and a sale, pull out or stock adjustment dated before it is refused.
                    A receiving, sale, pull out or adjustment dated on or after it works normally.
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
