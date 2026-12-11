@extends('layouts.auth_simple')
@section('title', 'Forgot Password')
@section('body')
    <h5 class="mb-1">Forgot password?</h5>
    <p class="text-muted small">For admin accounts only. Type your email and we will send a link to choose a new password. Staff accounts: please ask an admin.</p>
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" name="email" id="email" class="form-control" value="{{ old('email') }}" required autofocus>
        </div>
        <button type="submit" class="btn btn-success btn-block py-2">Send Reset Link</button>
        <div class="text-center mt-3"><a href="{{ route('login') }}">Back to Sign In</a></div>
    </form>
@endsection
