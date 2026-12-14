@extends('layouts.admin_master')
@section('content')
<div class="card mb-4">
    <div class="card-header">
        <i class="fas fa-users-cog mr-1"></i> Staff Accounts
    </div>
    <div class="card-body">

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <h6>Create New Account</h6>
        <form method="POST" action="{{ route('staff.store') }}" class="mb-4">
            @csrf
            <div class="form-row">
                <div class="form-group col-md-3">
                    <label>Name</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
                </div>
                <div class="form-group col-md-3">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email') }}" required>
                </div>
                <div class="form-group col-md-3">
                    <label>Password (min. 8 characters)</label>
                    <input type="password" name="password" class="form-control" minlength="8" required>
                </div>
                <div class="form-group col-md-3">
                    <label>Confirm Password</label>
                    <input type="password" name="password_confirmation" class="form-control" minlength="8" required>
                </div>
            </div>
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="is_admin" id="is_admin" value="1">
                <label class="form-check-label" for="is_admin">Admin (can manage accounts)</label>
            </div>
            <button type="submit" class="btn btn-success">Create Account</button>
        </form>

        <h6>Accounts</h6>
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead class="thead-light">
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $u)
                        <tr>
                            <td>
                                {{ $u->name }}
                                @if ($u->id == auth()->id())
                                    <span class="badge badge-info">You</span>
                                @endif
                            </td>
                            <td>{{ $u->email }}</td>
                            <td>
                                @if ($u->is_admin)
                                    <span class="badge badge-primary">Admin</span>
                                @else
                                    <span class="badge badge-secondary">Staff</span>
                                @endif
                            </td>
                            <td>
                                <div class="table-actions">
                                <form method="POST" action="{{ route('staff.password', $u->id) }}" class="form-inline d-inline-block mr-2">
                                    @csrf
                                    <input type="password" name="password" class="form-control form-control-sm mr-1" placeholder="New Password" minlength="8" required>
                                    <button type="submit" class="btn btn-sm btn-warning">Change Password</button>
                                </form>

                                <form method="POST" action="{{ route('staff.admin', $u->id) }}" class="d-inline-block mr-2"
                                      data-action-type="confirm" data-action-title="Change account role?"
                                      data-action-message="Change {{ $u->name }}'s access level?"
                                      data-action-confirm="{{ $u->is_admin ? 'Remove admin access' : 'Make admin' }}"
                                      data-action-button="btn-warning">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-primary">
                                        {{ $u->is_admin ? 'Remove Admin' : 'Make Admin' }}
                                    </button>
                                </form>

                                @if ($u->id != auth()->id())
                                    <form method="POST" action="{{ route('staff.delete', $u->id) }}" class="d-inline-block"
                                          data-action-type="confirm" data-action-title="Delete staff account?"
                                          data-action-message="This permanently removes {{ $u->name }}'s account. This cannot be undone."
                                          data-action-confirm="Delete account">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                    </form>
                                @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

                <p class="text-muted small mb-0">
            Forgot password? An admin can change it here.
        </p>
    </div>
</div>
@endsection
