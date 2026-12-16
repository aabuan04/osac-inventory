<?php

namespace App\Http\Controllers;

use App\Services\BackupService;

class BackupController extends Controller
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

    public function index(BackupService $backup)
    {
        return view('Admin.backup_index', [
            'files' => $backup->files(),
            'dir' => $backup->dir(),
            'database' => config('database.connections.' . config('database.default') . '.database'),
        ]);
    }

    public function run(BackupService $backup)
    {
        if (!$backup->supported()) {
            return redirect()->route('backup.index')->withErrors('File backup is only available with SQLite. Use the database provider\'s backup.');
        }

        $name = $backup->run('manual');

        return redirect()->route('backup.index')->with('success', 'Backup saved.');
    }

    public function download($name, BackupService $backup)
    {
        $path = $backup->path($name);
        abort_unless($path, 404);

        return response()->download($path, $backup->friendlyName($path));
    }

    // Make a fresh backup and download it at once
    public function downloadNow(BackupService $backup)
    {
        if (!$backup->supported()) {
            return redirect()->route('backup.index')->withErrors('File backup is only available with SQLite. Use the database provider\'s backup.');
        }

        $name = $backup->run('manual');

        $path = $backup->path($name);

        return response()->download($path, $backup->friendlyName($path));
    }
}
