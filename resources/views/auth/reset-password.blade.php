@extends('layouts.auth_simple')
@section('title', 'Reset Password')
@section('body')
    <h5 class="mb-3">Choose a new password</h5>
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" name="email" id="email" class="form-control" value="{{ old('email', $request->email) }}" required>
        </div>
        <div class="form-group">
            <label for="password">New Password (min. 8 characters)</label>
            <input type="password" name="password" id="password" class="form-control" minlength="8" required autofocus>
        </div>
        <div class="form-group">
            <label for="password_confirmation">Confirm Password</label>
            <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" minlength="8" required>
        </div>
        <button type="submit" class="btn btn-success btn-block py-2">Save New Password</button>
    </form>
@endsection
