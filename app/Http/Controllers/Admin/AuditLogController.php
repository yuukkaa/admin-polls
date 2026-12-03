<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\DateTimeHelper;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', AuditLog::class);

        $query = AuditLog::query()
            ->with('user')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($request->filled('user_id')) {
            $query->where('user_id', (int) $request->input('user_id'));
        }

        if ($request->filled('entity_type')) {
            $query->where('entity_type', $request->string('entity_type')->toString());
        }

        if ($request->filled('date_from')) {
            $fromUtc = DateTimeHelper::dateStartToUtc($request->string('date_from')->toString());
            if ($fromUtc !== null) {
                $query->where('created_at', '>=', $fromUtc);
            }
        }

        if ($request->filled('date_to')) {
            $toUtc = DateTimeHelper::dateEndToUtc($request->string('date_to')->toString());
            if ($toUtc !== null) {
                $query->where('created_at', '<=', $toUtc);
            }
        }

        $logs = $query->paginate(25)->withQueryString();
        $users = User::query()->orderBy('name')->get(['id', 'name', 'login']);
        $entityTypes = AuditLog::query()
            ->select('entity_type')
            ->distinct()
            ->orderBy('entity_type')
            ->pluck('entity_type');

        return view('admin.audit.index', compact('logs', 'users', 'entityTypes'));
    }
}
