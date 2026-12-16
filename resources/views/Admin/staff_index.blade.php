
@extends('layouts.admin_master')

@section('content')
<!-- ACCOUNT SEARCH FIX START -->
<style>

div.account-search {
    position: relative !important;
    display: block !important;
    width: 100% !important;
    max-width: 360px !important;
    margin-bottom: 18px !important;
    padding: 0 !important;
}

div.account-search::before {
    content: "" !important;
    position: absolute !important;
    display: block !important;
    width: 12px !important;
    height: 12px !important;
    left: 13px !important;
    top: calc(50% - 8px) !important;
    border: 2px solid #718077 !important;
    border-radius: 50% !important;
    background: transparent !important;
    box-sizing: border-box !important;
    z-index: 20 !important;
    pointer-events: none !important;
}

div.account-search::after {
    content: "" !important;
    position: absolute !important;
    display: block !important;
    width: 7px !important;
    height: 2px !important;
    left: 22px !important;
    top: calc(50% + 4px) !important;
    background: #718077 !important;
    border-radius: 2px !important;
    transform: rotate(45deg) !important;
    z-index: 20 !important;
    pointer-events: none !important;
}

div.account-search > i,
div.account-search > svg {
    display: none !important;
}

div.account-search > input#accountSearch {
    display: block !important;
    width: 100% !important;
    height: 40px !important;
    padding: 10px 14px 10px 40px !important;
    margin: 0 !important;
    background: #ffffff !important;
    border: 1px solid #d6ded7 !important;
    border-radius: 8px !important;
    font-size: 13px !important;
    box-sizing: border-box !important;
}

div.account-search > input#accountSearch:focus {
    border-color: #28784b !important;
    box-shadow: 0 0 0 3px rgba(40,120,75,.12) !important;
}

@media (max-width: 767px) {
    div.account-search {
        max-width: 100% !important;
    }
}

</style>
<!-- ACCOUNT SEARCH FIX END -->



<style>
    .account-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 15px;
        margin-bottom: 20px;
    }

    .account-heading {
        font-size: 19px;
        font-weight: 600;
        color: #193b2c;
        margin-bottom: 4px;
    }

    .account-search {
        position: relative;
        max-width: 340px;
        width: 100%;
        margin-bottom: 18px;
    }

    .account-search i {
        position: absolute;
        left: 12px;
        top: 12px;
        color: #77867d;
    }

    .account-search input {
        padding-left: 35px;
    }

    .account-avatar {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 42px;
        height: 42px;
        min-width: 42px;
        border-radius: 50%;
        background: #e5efe7;
        color: #19623b;
        font-weight: 600;
        font-size: 14px;
        margin-right: 12px;
    }

    .account-user {
        display: flex;
        align-items: center;
    }

    .account-name {
        font-size: 14px;
        font-weight: 500;
        color: #263b30;
    }

    .account-current {
        font-size: 11px;
        color: #77867d;
    }

    .account-role {
        display: inline-block;
        font-size: 12px;
        padding: 5px 12px;
        border-radius: 6px;
        font-weight: 500;
    }

    .account-role.admin {
        background: #e3efe6;
        color: #195c37;
    }

    .account-role.staff {
        background: #ecefed;
        color: #52635a;
    }

    .accounts-table {
        width: 100%;
        margin-bottom: 12px;
    }

    .accounts-table td {
        vertical-align: middle;
        padding: 15px 12px;
        font-size: 13px;
        overflow-wrap: anywhere;
    }

    .accounts-table th {
        padding: 12px;
        font-size: 12px;
    }

    .account-action-button {
        width: 35px;
        height: 35px;
        border: 1px solid #dce4de;
        background: #fff;
        border-radius: 7px;
        color: #365343;
        cursor: pointer;
    }

    .account-action-button:hover,
    .account-action-button:focus {
        background: #edf4ee;
        color: #174b32;
    }

    .account-menu {
        min-width: 215px;
        padding: 6px;
        border: 1px solid #dce4de;
        border-radius: 9px;
        box-shadow: 0 6px 18px rgba(0,0,0,.10);
        z-index: 1050;
    }

    .account-menu .dropdown-item {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px 12px;
        font-size: 13px;
        border-radius: 5px;
        cursor: pointer;
    }

    .account-menu .dropdown-item:hover {
        background: #edf4ee;
        color: #174b32;
    }

    .account-menu .dropdown-item.text-danger:hover {
        background: #fcecec;
        color: #b52b2b !important;
    }

    .account-menu .dropdown-item i {
        width: 16px;
        text-align: center;
    }

    .account-menu form {
        margin: 0;
    }

    .account-modal .modal-content {
        border: 1px solid #dce4de;
        border-radius: 12px;
        overflow: hidden;
    }

    .account-modal .modal-header {
        background: #f3f7f3;
        border-bottom: 1px solid #e1e8e2;
        padding: 18px 22px;
    }

    .account-modal .modal-title {
        color: #193b2c;
        font-size: 17px;
        font-weight: 600;
    }

    .account-modal .modal-body {
        padding: 22px;
    }

    .account-modal .modal-footer {
        padding: 14px 22px;
        background: #fafbf9;
    }

    .account-modal-user {
        padding: 12px 15px;
        border-radius: 7px;
        background: #f0f5f0;
        margin-bottom: 18px;
    }

    .account-password-wrap {
        position: relative;
    }

    .account-password-wrap input {
        padding-right: 42px;
    }

    .account-password-toggle {
        position: absolute;
        right: 4px;
        top: 3px;
        bottom: 3px;
        width: 34px;
        border: none;
        background: transparent;
        color: #718077;
        cursor: pointer;
    }

    .account-count {
        font-size: 12px;
        color: #758078;
    }

    @media (max-width: 767px) {
        .account-toolbar {
            align-items: flex-start;
        }

        .account-search {
            max-width: 100%;
        }

        .account-avatar {
            width: 32px;
            height: 32px;
            min-width: 32px;
            font-size: 11px;
            margin-right: 7px;
        }

        .accounts-table td,
        .accounts-table th {
            padding: 9px 6px;
            font-size: 11px;
        }

        .account-name {
            font-size: 12px;
        }
    }
</style>

<div class="card mb-4">

    <div class="card-header">
        <i class="fas fa-users-cog mr-1"></i>
        Staff Accounts
    </div>

    <div class="card-body">

        @if (session('success'))

            <div class="alert alert-success alert-dismissible fade show">

                {{ session('success') }}

                <button type="button"
                        class="close"
                        data-dismiss="alert"
                        aria-label="Close">

                    <span aria-hidden="true">&times;</span>

                </button>

            </div>

        @endif

        @if ($errors->any())

            <div class="alert alert-danger">

                <ul class="mb-0">

                    @foreach ($errors->all() as $error)

                        <li>{{ $error }}</li>

                    @endforeach

                </ul>

            </div>

        @endif

        {{-- ACCOUNT TOOLBAR --}}

        <div class="account-toolbar">

            <div>

                <h5 class="account-heading">
                    Accounts
                </h5>

                <p class="text-muted small mb-0">
                    Manage user accounts and access permissions.
                </p>

            </div>

            <button type="button"
                    class="btn btn-success"
                    data-toggle="modal"
                    data-target="#createAccountModal">

                <i class="fas fa-plus mr-1"></i>
                Add Account

            </button>

        </div>

        {{-- SEARCH --}}

        <div class="account-search">
    <input type="text"
           id="accountSearch"
           class="form-control"
           placeholder="Search accounts..."
           aria-label="Search accounts"
           autocomplete="off">
</div>

        {{-- ACCOUNTS TABLE --}}

        <table class="table table-bordered accounts-table">

            <thead class="thead-light">

                <tr>

                    <th>Name</th>
                    <th>Email</th>

                    <th style="width:100px">
                        Role
                    </th>

                    <th class="text-center"
                        style="width:80px">

                        Action

                    </th>

                </tr>

            </thead>

            <tbody id="accountTableBody">

                @foreach ($users as $u)

                    @php

                        $isCurrentUser =
                            (int) $u->id === (int) auth()->id();

                        $initials = collect(
                            preg_split('/\s+/', trim($u->name))
                        )
                        ->filter()
                        ->take(2)
                        ->map(function ($part) {
                            return mb_strtoupper(
                                mb_substr($part, 0, 1)
                            );
                        })
                        ->implode('');

                    @endphp

                    <tr data-account-row>

                        <td>

                            <div class="account-user">

                                <div class="account-avatar">

                                    {{ $initials }}

                                </div>

                                <div>

                                    <div class="account-name">

                                        {{ $u->name }}

                                    </div>

                                    @if ($isCurrentUser)

                                        <div class="account-current">
                                            Current account
                                        </div>

                                    @endif

                                </div>

                            </div>

                        </td>

                        <td>

                            {{ $u->email }}

                        </td>

                        <td>

                            <span class="account-role {{ $u->is_admin ? 'admin' : 'staff' }}">

                                {{ $u->is_admin ? 'Admin' : 'Staff' }}

                            </span>

                        </td>

                        <td class="text-center">

                            <div class="dropdown">

                                <button type="button"
                                        class="account-action-button"
                                        id="accountAction{{ $u->id }}"
                                        data-toggle="dropdown"
                                        data-boundary="window"
                                        aria-haspopup="true"
                                        aria-expanded="false"
                                        aria-label="Account actions for {{ $u->name }}">

                                    <i class="fas fa-ellipsis-v"></i>

                                </button>

                                <div class="dropdown-menu dropdown-menu-right account-menu"
                                     aria-labelledby="accountAction{{ $u->id }}">

                                    {{-- VIEW ACCOUNT --}}

                                    <button type="button"
                                            class="dropdown-item"
                                            data-toggle="modal"
                                            data-target="#viewAccountModal{{ $u->id }}">

                                        <i class="fas fa-user"></i>
                                        View Account

                                    </button>

                                    {{-- CHANGE PASSWORD --}}

                                    <button type="button"
                                            class="dropdown-item"
                                            data-toggle="modal"
                                            data-target="#passwordModal{{ $u->id }}">

                                        <i class="fas fa-key"></i>
                                        Change Password

                                    </button>

                                    @if (!$isCurrentUser)

                                        {{-- CHANGE ROLE --}}

                                        <button type="button"
                                                class="dropdown-item"
                                                data-toggle="modal"
                                                data-target="#roleModal{{ $u->id }}">

                                            <i class="fas fa-user-shield"></i>
                                            Change Role

                                        </button>

                                        <div class="dropdown-divider"></div>

                                        {{-- DELETE ACCOUNT --}}

                                        <button type="button"
                                                class="dropdown-item text-danger"
                                                data-toggle="modal"
                                                data-target="#deleteModal{{ $u->id }}">

                                            <i class="fas fa-trash-alt"></i>
                                            Delete Account

                                        </button>

                                    @endif

                                </div>

                            </div>

                        </td>

                    </tr>

                @endforeach

                <tr id="noAccountsFound"
                    style="display:none;">

                    <td colspan="4"
                        class="text-center text-muted py-4">

                        <i class="fas fa-search mb-2"></i>

                        <div>
                            No matching accounts found.
                        </div>

                    </td>

                </tr>

            </tbody>

        </table>

        <div class="d-flex justify-content-between align-items-center flex-wrap">

            <span class="account-count"
                  id="accountCount">

                Showing {{ $users->count() }} of
                {{ $users->count() }} accounts

            </span>

            <span class="text-muted small">

                Manage account actions using the menu.

            </span>

        </div>

    </div>

</div>

{{-- CREATE ACCOUNT MODAL --}}

<div class="modal fade account-modal"
     id="createAccountModal"
     tabindex="-1"
     role="dialog"
     aria-labelledby="createAccountTitle"
     aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered"
         role="document">

        <div class="modal-content">

            <form method="POST"
                  action="{{ route('staff.store') }}">

                @csrf

                <div class="modal-header">

                    <h5 class="modal-title"
                        id="createAccountTitle">

                        <i class="fas fa-user-plus mr-1"></i>
                        Create Account

                    </h5>

                    <button type="button"
                            class="close"
                            data-dismiss="modal"
                            aria-label="Close">

                        <span aria-hidden="true">&times;</span>

                    </button>

                </div>

                <div class="modal-body">

                    <div class="form-group">

                        <label for="newAccountName">
                            Full Name
                        </label>

                        <input type="text"
                               id="newAccountName"
                               name="name"
                               class="form-control"
                               maxlength="255"
                               placeholder="Enter full name"
                               value="{{ old('name') }}"
                               required>

                    </div>

                    <div class="form-group">

                        <label for="newAccountEmail">
                            Email Address
                        </label>

                        <input type="email"
                               id="newAccountEmail"
                               name="email"
                               class="form-control"
                               maxlength="255"
                               placeholder="Enter email address"
                               value="{{ old('email') }}"
                               required>

                    </div>

                    <div class="form-group">

                        <label for="newAccountPassword">
                            Password
                        </label>

                        <div class="account-password-wrap">

                            <input type="password"
                                   id="newAccountPassword"
                                   name="password"
                                   class="form-control"
                                   minlength="8"
                                   autocomplete="new-password"
                                   placeholder="Enter password"
                                   required>

                            <button type="button"
                                    class="account-password-toggle"
                                    data-password-toggle
                                    aria-label="Show password"
                                    aria-pressed="false">

                                <i class="fas fa-eye"></i>

                            </button>

                        </div>

                        <small class="text-muted">
                            Minimum of 8 characters.
                        </small>

                    </div>

                    <div class="form-group">

                        <label for="newAccountConfirmPassword">
                            Confirm Password
                        </label>

                        <div class="account-password-wrap">

                            <input type="password"
                                   id="newAccountConfirmPassword"
                                   name="password_confirmation"
                                   class="form-control"
                                   minlength="8"
                                   autocomplete="new-password"
                                   placeholder="Re-enter password"
                                   required>

                            <button type="button"
                                    class="account-password-toggle"
                                    data-password-toggle
                                    aria-label="Show password"
                                    aria-pressed="false">

                                <i class="fas fa-eye"></i>

                            </button>

                        </div>

                    </div>

                    <div class="form-group mb-0">

                        <label for="newAccountRole">
                            Account Role
                        </label>

                        <select name="is_admin"
                                id="newAccountRole"
                                class="form-control">

                            <option value="0"
                                {{ old('is_admin', '0') == '0' ? 'selected' : '' }}>

                                Staff

                            </option>

                            <option value="1"
                                {{ old('is_admin') == '1' ? 'selected' : '' }}>

                                Administrator

                            </option>

                        </select>

                        <small class="text-muted">
                            Administrators can manage accounts
                            and system settings.
                        </small>

                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-secondary"
                            data-dismiss="modal">

                        Cancel

                    </button>

                    <button type="submit"
                            class="btn btn-success">

                        Create Account

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

{{-- INDIVIDUAL ACCOUNT MODALS --}}

@foreach ($users as $u)

    {{-- VIEW ACCOUNT MODAL --}}

    <div class="modal fade account-modal"
         id="viewAccountModal{{ $u->id }}"
         tabindex="-1"
         role="dialog"
         aria-labelledby="viewAccountTitle{{ $u->id }}"
         aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered"
             role="document">

            <div class="modal-content">

                <div class="modal-header">

                    <h5 class="modal-title"
                        id="viewAccountTitle{{ $u->id }}">

                        <i class="fas fa-user mr-1"></i>
                        Account Information

                    </h5>

                    <button type="button"
                            class="close"
                            data-dismiss="modal"
                            aria-label="Close">

                        <span aria-hidden="true">&times;</span>

                    </button>

                </div>

                <div class="modal-body">

                    <div class="form-group">

                        <small class="text-muted">
                            Full Name
                        </small>

                        <div class="font-weight-bold">
                            {{ $u->name }}
                        </div>

                    </div>

                    <div class="form-group">

                        <small class="text-muted">
                            Email Address
                        </small>

                        <div>
                            {{ $u->email }}
                        </div>

                    </div>

                    <div class="form-group">

                        <small class="text-muted d-block mb-1">
                            Account Role
                        </small>

                        <span class="account-role {{ $u->is_admin ? 'admin' : 'staff' }}">

                            {{ $u->is_admin ? 'Administrator' : 'Staff' }}

                        </span>

                    </div>

                    <div class="form-group mb-0">

                        <small class="text-muted">
                            Date Created
                        </small>

                        <div>

                            {{ $u->created_at ? $u->created_at->format('F d, Y') : 'Not available' }}

                        </div>

                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-success"
                            data-dismiss="modal">

                        Done

                    </button>

                </div>

            </div>

        </div>

    </div>

    {{-- CHANGE PASSWORD MODAL --}}

    <div class="modal fade account-modal"
         id="passwordModal{{ $u->id }}"
         tabindex="-1"
         role="dialog"
         aria-labelledby="passwordTitle{{ $u->id }}"
         aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered"
             role="document">

            <div class="modal-content">

                <form method="POST"
                      action="{{ route('staff.password', $u->id) }}">

                    @csrf

                    <div class="modal-header">

                        <h5 class="modal-title"
                            id="passwordTitle{{ $u->id }}">

                            <i class="fas fa-key mr-1"></i>
                            Change Password

                        </h5>

                        <button type="button"
                                class="close"
                                data-dismiss="modal"
                                aria-label="Close">

                            <span aria-hidden="true">&times;</span>

                        </button>

                    </div>

                    <div class="modal-body">

                        <div class="account-modal-user">

                            <strong>{{ $u->name }}</strong>

                            <div class="text-muted small">
                                {{ $u->email }}
                            </div>

                        </div>

                        <div class="form-group">

                            <label for="password{{ $u->id }}">
                                New Password
                            </label>

                            <div class="account-password-wrap">

                                <input type="password"
                                       id="password{{ $u->id }}"
                                       name="password"
                                       class="form-control"
                                       minlength="8"
                                       autocomplete="new-password"
                                       placeholder="Enter new password"
                                       required>

                                <button type="button"
                                        class="account-password-toggle"
                                        data-password-toggle
                                        aria-label="Show password"
                                        aria-pressed="false">

                                    <i class="fas fa-eye"></i>

                                </button>

                            </div>

                            <small class="text-muted">
                                Minimum of 8 characters.
                            </small>

                        </div>

                        <div class="form-group mb-0">

                            <label for="confirmPassword{{ $u->id }}">
                                Confirm New Password
                            </label>

                            <div class="account-password-wrap">

                                <input type="password"
                                       id="confirmPassword{{ $u->id }}"
                                       name="password_confirmation"
                                       class="form-control"
                                       minlength="8"
                                       autocomplete="new-password"
                                       placeholder="Re-enter new password"
                                       required>

                                <button type="button"
                                        class="account-password-toggle"
                                        data-password-toggle
                                        aria-label="Show password"
                                        aria-pressed="false">

                                    <i class="fas fa-eye"></i>

                                </button>

                            </div>

                        </div>

                    </div>

                    <div class="modal-footer">

                        <button type="button"
                                class="btn btn-secondary"
                                data-dismiss="modal">

                            Cancel

                        </button>

                        <button type="submit"
                                class="btn btn-success">

                            Save New Password

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

    @if ((int) $u->id !== (int) auth()->id())

        {{-- CHANGE ROLE MODAL --}}

        <div class="modal fade account-modal"
             id="roleModal{{ $u->id }}"
             tabindex="-1"
             role="dialog"
             aria-labelledby="roleTitle{{ $u->id }}"
             aria-hidden="true">

            <div class="modal-dialog modal-dialog-centered"
                 role="document">

                <div class="modal-content">

                    <form method="POST"
                          action="{{ route('staff.admin', $u->id) }}">

                        @csrf

                        <div class="modal-header">

                            <h5 class="modal-title"
                                id="roleTitle{{ $u->id }}">

                                <i class="fas fa-user-shield mr-1"></i>
                                Change Account Role

                            </h5>

                            <button type="button"
                                    class="close"
                                    data-dismiss="modal"
                                    aria-label="Close">

                                <span aria-hidden="true">&times;</span>

                            </button>

                        </div>

                        <div class="modal-body">

                            <div class="account-modal-user">

                                <strong>{{ $u->name }}</strong>

                                <div class="text-muted small">
                                    {{ $u->email }}
                                </div>

                            </div>

                            <div class="form-group">

                                <label>
                                    Current Role
                                </label>

                                <input type="text"
                                       class="form-control"
                                       value="{{ $u->is_admin ? 'Administrator' : 'Staff' }}"
                                       readonly>

                            </div>

                            <div class="form-group">

                                <label>
                                    New Role
                                </label>

                                <input type="text"
                                       class="form-control"
                                       value="{{ $u->is_admin ? 'Staff' : 'Administrator' }}"
                                       readonly>

                            </div>

                            <input type="hidden"
                                   name="is_admin"
                                   value="{{ $u->is_admin ? 0 : 1 }}">

                            @if ($u->is_admin)

                                <p class="text-muted small mb-0">

                                    This account will no longer
                                    have administrator permissions.

                                </p>

                            @else

                                <p class="text-muted small mb-0">

                                    This account will be granted
                                    administrator permissions.

                                </p>

                            @endif

                        </div>

                        <div class="modal-footer">

                            <button type="button"
                                    class="btn btn-secondary"
                                    data-dismiss="modal">

                                Cancel

                            </button>

                            <button type="submit"
                                    class="btn btn-success">

                                Confirm Role Change

                            </button>

                        </div>

                    </form>

                </div>

            </div>

        </div>

        {{-- DELETE ACCOUNT MODAL --}}

        <div class="modal fade account-modal"
             id="deleteModal{{ $u->id }}"
             tabindex="-1"
             role="dialog"
             aria-labelledby="deleteTitle{{ $u->id }}"
             aria-hidden="true">

            <div class="modal-dialog modal-dialog-centered"
                 role="document">

                <div class="modal-content">

                    <form method="POST"
                          action="{{ route('staff.delete', $u->id) }}">

                        @csrf

                        <div class="modal-header">

                            <h5 class="modal-title text-danger"
                                id="deleteTitle{{ $u->id }}">

                                <i class="fas fa-trash-alt mr-1"></i>
                                Delete Account

                            </h5>

                            <button type="button"
                                    class="close"
                                    data-dismiss="modal"
                                    aria-label="Close">

                                <span aria-hidden="true">&times;</span>

                            </button>

                        </div>

                        <div class="modal-body">

                            <div class="account-modal-user">

                                <strong>{{ $u->name }}</strong>

                                <div class="text-muted small">
                                    {{ $u->email }}
                                </div>

                            </div>

                            <p>

                                Are you sure you want to
                                delete this account?

                            </p>

                            <p class="text-danger small mb-0">

                                This action permanently removes
                                the user account and cannot be undone.

                            </p>

                        </div>

                        <div class="modal-footer">

                            <button type="button"
                                    class="btn btn-secondary"
                                    data-dismiss="modal">

                                Cancel

                            </button>

                            <button type="submit"
                                    class="btn btn-danger">

                                Delete Account

                            </button>

                        </div>

                    </form>

                </div>

            </div>

        </div>

    @endif

@endforeach

@endsection

@section('script')

<script>
(function () {
    'use strict';

    // ACCOUNT SEARCH

    var search = document.getElementById(
        'accountSearch'
    );

    var rows = Array.from(
        document.querySelectorAll('[data-account-row]')
    );

    var count = document.getElementById(
        'accountCount'
    );

    var empty = document.getElementById(
        'noAccountsFound'
    );

    function filterAccounts() {

        var keyword = search.value
            .trim()
            .toLowerCase();

        var visible = 0;

        rows.forEach(function (row) {

            var matches = row.textContent
                .toLowerCase()
                .includes(keyword);

            row.style.display = matches ? '' : 'none';

            if (matches) {
                visible++;
            }
        });

        count.textContent =
            'Showing ' + visible +
            ' of ' + rows.length +
            ' accounts';

        empty.style.display =
            visible === 0 ? '' : 'none';
    }

    if (search && count && empty) {

        search.addEventListener(
            'input',
            filterAccounts
        );

        filterAccounts();
    }

    // SHOW / HIDE PASSWORD

    document.addEventListener(
        'click',
        function (event) {

            var button = event.target.closest(
                '[data-password-toggle]'
            );

            if (!button) {
                return;
            }

            var wrapper = button.closest(
                '.account-password-wrap'
            );

            var input = wrapper.querySelector(
                'input'
            );

            var icon = button.querySelector('i');

            var show = input.type === 'password';

            input.type = show ? 'text' : 'password';

            button.setAttribute(
                'aria-label',
                show ? 'Hide password' : 'Show password'
            );

            button.setAttribute(
                'aria-pressed',
                show ? 'true' : 'false'
            );

            if (icon) {

                icon.className = show
                    ? 'fas fa-eye-slash'
                    : 'fas fa-eye';
            }
        }
    );

    // PASSWORD CONFIRMATION

    document.querySelectorAll(
        '.account-modal form'
    ).forEach(function (form) {

        var password = form.querySelector(
            '[name="password"]'
        );

        var confirmation = form.querySelector(
            '[name="password_confirmation"]'
        );

        if (!password || !confirmation) {
            return;
        }

        function validatePasswords() {

            confirmation.setCustomValidity(
                password.value !== confirmation.value
                    ? 'Passwords do not match.'
                    : ''
            );
        }

        password.addEventListener(
            'input',
            validatePasswords
        );

        confirmation.addEventListener(
            'input',
            validatePasswords
        );

        form.addEventListener(
            'submit',
            function (event) {

                validatePasswords();

                if (!form.checkValidity()) {

                    event.preventDefault();

                    form.reportValidity();
                }
            }
        );
    });

    // CLEAR PASSWORD FIELDS WHEN MODALS CLOSE

    if (window.jQuery) {

        window.jQuery('.account-modal').on(
            'hidden.bs.modal',
            function () {

                var modal = this;

                modal.querySelectorAll(
                    '.account-password-wrap input'
                ).forEach(function (input) {

                    input.value = '';
                    input.type = 'password';

                    input.setCustomValidity('');
                });

                modal.querySelectorAll(
                    '[data-password-toggle]'
                ).forEach(function (button) {

                    button.setAttribute(
                        'aria-label',
                        'Show password'
                    );

                    button.setAttribute(
                        'aria-pressed',
                        'false'
                    );

                    var icon = button.querySelector('i');

                    if (icon) {
                        icon.className = 'fas fa-eye';
                    }
                });
            }
        );

        window.jQuery('.account-modal').on(
            'show.bs.modal',
            function () {

                window.jQuery(
                    '.account-menu.show'
                ).removeClass('show');

                window.jQuery(
                    '.dropdown.show'
                ).removeClass('show');

                document.querySelectorAll(
                    '.account-action-button'
                ).forEach(function (button) {

                    button.setAttribute(
                        'aria-expanded',
                        'false'
                    );
                });
            }
        );
    }

})();
</script>

@endsection
