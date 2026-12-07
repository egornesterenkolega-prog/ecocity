<?php

namespace App\Http\Controllers;

use App\Http\Requests\AuditIndexRequest;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AuditController extends Controller
{
    public function index(AuditIndexRequest $request): View
    {
        Gate::authorize('admin');

        $logs = AuditLog::query()
            ->with('user:id,name')
            ->when($request->filled('user_id'), fn ($q) => $request->input('user_id') === 'system'
                ? $q->whereNull('user_id') : $q->where('user_id', (int) $request->input('user_id')))
            ->when($request->filled('subject_type'), fn ($q) => $q->where('subject_type', $request->input('subject_type')))
            ->when($request->filled('action'), fn ($q) => $q->where('action', $request->input('action')))
            ->when($request->fromUtc(), fn ($q, $d) => $q->where('created_at', '>=', $d))
            ->when($request->toUtc(), fn ($q, $d) => $q->where('created_at', '<=', $d))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $userOptions = ['system' => __('audit.system')]
            + User::query()->whereIn('id', AuditLog::query()->whereNotNull('user_id')->select('user_id'))
                ->orderBy('name')->pluck('name', 'id')->all();

        $actionOptions = collect(__('audit.actions'))->all();

        return view('audit.index', [
            'logs' => $logs,
            'userOptions' => $userOptions,
            'subjectOptions' => __('audit.subjects'),
            'actionOptions' => $actionOptions,
        ]);
    }
}
