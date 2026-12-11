<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class StaffController extends Controller
{
    public function __construct()
    {
        // Admin lang ang pwedeng pumasok dito
        $this->middleware(function ($request, $next) {
            if (!auth()->check() || !auth()->user()->is_admin) {
                abort(403, 'Admins only.');
            }

            return $next($request);
        });
    }

    public function index()
    {
        $users = User::orderBy('id')->get();

        return view('Admin.staff_index', compact('users'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = new User;
        $user->name = trim($request->name);
        $user->email = strtolower(trim($request->email));
        $user->password = Hash::make($request->password);
        $user->is_admin = $request->boolean('is_admin');
        $user->save();

        return redirect()->route('staff.index')
            ->with('success', 'Account created for ' . $user->name . '.');
    }

    public function resetPassword(Request $request, $id)
    {
        $request->validate([
            'password' => 'required|string|min:8',
        ]);

        $user = User::findOrFail($id);
        $user->password = Hash::make($request->password);
        $user->save();

        return redirect()->route('staff.index')
            ->with('success', 'Password changed for ' . $user->name . '.');
    }

    public function toggleAdmin($id)
    {
        $user = User::findOrFail($id);

        if ($user->is_admin) {
            if (User::where('is_admin', true)->count() <= 1) {
                return redirect()->route('staff.index')
                    ->withErrors(['staff' => 'The last admin cannot be removed.']);
            }
            $user->is_admin = false;
        } else {
            $user->is_admin = true;
        }

        $user->save();

        // Kung ang sarili ang inalis sa admin, hindi na siya makakabalik sa page na ito
        if ((int) $user->id === (int) auth()->id() && !$user->is_admin) {
            return redirect()->route('dashboard');
        }

        return redirect()->route('staff.index')
            ->with('success', 'Role changed for ' . $user->name . '.');
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);

        if ((int) $user->id === (int) auth()->id()) {
            return redirect()->route('staff.index')
                ->withErrors(['staff' => 'You cannot delete your own account.']);
        }

        $user->delete();

        return redirect()->route('staff.index')
            ->with('success', 'Account deleted: ' . $user->name . '.');
    }
}