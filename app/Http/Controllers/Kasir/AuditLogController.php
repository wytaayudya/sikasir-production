<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $action = trim((string) $request->query('action', ''));
        $userId = $request->query('user_id');

        $logs = AuditLog::with('user')
            ->when($action !== '', fn ($q) => $q->where('action', 'like', "%{$action}%"))
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->latest('created_at')
            ->paginate(25)
            ->withQueryString();

        $users = User::orderBy('name')->get();

        return view('kasir.audit-logs.index', compact('logs', 'users', 'action', 'userId'));
    }
}
