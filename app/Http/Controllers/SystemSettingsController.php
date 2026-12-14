<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Services\SystemStart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// System settings (admins only). For now: the system start date.
class SystemSettingsController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (!auth()->check() || !auth()->user()->is_admin) {
                abort(403, 'Admins only.');
            }

            return $next($request);
        });
    }

    public function index()
    {
        return view('Admin.system_settings', ['start' => SystemStart::date()]);
    }

    public function save(Request $request)
    {
        $request->validate([
            'start_date' => 'nullable|date',
            'reason'     => 'nullable|string|max:200',
        ]);

        $new = $request->start_date ? date('Y-m-d', strtotime($request->start_date)) : null;

        DB::transaction(function () use ($new, $request) {
            $setting = AppSetting::firstOrCreate(['key' => SystemStart::KEY], ['value' => null]);
            $old = $setting->value !== '' ? $setting->value : null;

            if ($old === $new) {
                return;
            }

            // Changing a date that is already set needs a reason
            if ($old !== null && trim((string) $request->reason) === '') {
                throw \Illuminate\Validation\ValidationException::withMessages(['reason' => 'Please write the reason for changing the system start date.']);
            }

            $setting->value = $new;
            $setting->save();

            AuditLog::record('update', $setting, ['system start date' => $old], ['system start date' => $new], $request->reason);
        });

        return redirect()->route('settings.index')->with('success', 'System start date saved.');
    }
}
