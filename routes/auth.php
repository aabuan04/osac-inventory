<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;

/*
|--------------------------------------------------------------------------
| Registration
|--------------------------------------------------------------------------
| Public registration is disabled.
| Only administrators can create staff accounts.
|--------------------------------------------------------------------------
*/

Route::get('/register', function () {
    return redirect()->route('login');
})->middleware('guest')->name('register');


/*
|--------------------------------------------------------------------------
| Login
|--------------------------------------------------------------------------
*/

Route::get('/login', [
    AuthenticatedSessionController::class,
    'create'
])->middleware('guest')->name('login');

Route::post('/login', [
    AuthenticatedSessionController::class,
    'store'
])->middleware('guest');


/*
|--------------------------------------------------------------------------
| Forgot Password
|--------------------------------------------------------------------------
| Retain the existing admin password recovery functionality.
|--------------------------------------------------------------------------
*/

Route::get('/forgot-password', [
    PasswordResetLinkController::class,
    'create'
])->middleware('guest')->name('password.request');

Route::post('/forgot-password', [
    PasswordResetLinkController::class,
    'store'
])->middleware(['guest', 'throttle:5,1'])->name('password.email');


/*
|--------------------------------------------------------------------------
| Reset Password
|--------------------------------------------------------------------------
*/

Route::get('/reset-password/{token}', [
    NewPasswordController::class,
    'create'
])->middleware('guest')->name('password.reset');

Route::post('/reset-password', [
    NewPasswordController::class,
    'store'
])->middleware('guest')->name('password.update');


/*
|--------------------------------------------------------------------------
| Logout
|--------------------------------------------------------------------------
*/

Route::post('/logout', [
    AuthenticatedSessionController::class,
    'destroy'
])->middleware('auth')->name('logout');