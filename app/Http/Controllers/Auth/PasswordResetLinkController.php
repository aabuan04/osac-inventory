<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

class PasswordResetLinkController extends Controller
{
    public function create()
    {
        return view('auth.forgot-password');
    }

    // Only admin accounts get a link. The answer is the same for every email, so nobody can use this page
    // to find out which emails exist.
    public function store(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $admin = User::where('email', $request->email)->where('is_admin', true)->first();

        if ($admin) {
            try {
                Password::sendResetLink(['email' => $admin->email]);
            } catch (\Throwable $e) {
                report($e);

                return back()->withInput()->withErrors(['email' => 'The email could not be sent. Check the internet connection, or ask another admin to reset your password.']);
            }
        }

        return back()->with('status', 'If that is an admin email, a reset link has been sent. Open the email on THIS computer (the one running the system).');
    }
}
