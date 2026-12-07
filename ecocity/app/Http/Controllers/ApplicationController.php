<?php

namespace App\Http\Controllers;

use App\Enums\VolunteerApplicationStatus;
use App\Http\Requests\ApplicationIndexRequest;
use App\Http\Requests\RejectApplicationRequest;
use App\Models\VolunteerApplication;
use App\Services\VolunteerApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApplicationController extends Controller
{
    public function index(ApplicationIndexRequest $request): View
    {
        $this->authorize('viewAny', VolunteerApplication::class);
        $status = $request->validated('status') ?: VolunteerApplicationStatus::Pending->value;
        $term = trim((string) $request->validated('q'));

        $applications = VolunteerApplication::query()
            ->with(['direction', 'decider'])
            ->where('status', $status)
            ->when($term !== '', function ($q) use ($term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->orderBy('created_at')->orderBy('id')
            ->paginate(15)->withQueryString();

        return view('applications.index', ['applications' => $applications, 'status' => $status, 'q' => $term]);
    }

    public function approve(Request $request, VolunteerApplication $application, VolunteerApplicationService $service): RedirectResponse
    {
        $this->authorize('review', $application);
        $result = $service->approve($application, $request->user());

        $redirect = back()->with('success', __('accounts.application_approved', ['id' => $application->id, 'email' => $result['user']->email]));

        return $result['warning'] ? $redirect->with('warning', $result['warning']) : $redirect;
    }

    public function reject(RejectApplicationRequest $request, VolunteerApplication $application, VolunteerApplicationService $service): RedirectResponse
    {
        $this->authorize('review', $application);
        $service->reject($application, $request->validated('reason'), $request->user());

        return back()->with('success', __('accounts.application_rejected', ['id' => $application->id]));
    }
}
