<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->hasPermission('activity_logs.view') ?? false, 403);

        $logs = ActivityLog::query()
            ->with('user')
            ->when(
                $request->filled('search'),
                function ($query) use ($request): void {
                    $term = '%'.$request->string('search')->toString().'%';
                    $query->where(function ($q) use ($term): void {
                        $q->where('description', 'like', $term)
                            ->orWhere('user_name', 'like', $term)
                            ->orWhere('action', 'like', $term);
                    });
                }
            )
            ->when(
                $request->filled('action'),
                fn ($query) => $query->where('action', $request->string('action')->toString())
            )
            ->when(
                $request->filled('user_id'),
                fn ($query) => $query->where('user_id', $request->integer('user_id'))
            )
            ->when(
                $request->filled('date'),
                fn ($query) => $query->whereDate('created_at', $request->string('date')->toString())
            )
            ->latest('created_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $actions = ActivityLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        $users = User::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('activity-logs.index', [
            'logs' => $logs,
            'actions' => $actions,
            'users' => $users,
        ]);
    }
}
