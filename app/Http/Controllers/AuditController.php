<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        $type = $request->input('type');

        $logs = AuditLog::with('user')
            ->when($type, function ($q) use ($type) {
                $q->where('model', $type);
            })
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        return view('Admin.activity_log', compact('logs', 'type'));
    }
}
