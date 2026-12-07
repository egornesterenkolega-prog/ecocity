<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Http\Requests\PasswordUpdateRequest;
use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Event;
use App\Models\RegistrationMember;
use App\Models\VolunteerApplication;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $userId = $user->id;

        // предстоящие: пользователь ЛИЧНО включён в снимок подтверждённой регистрации
        $upcoming = Event::query()
            ->whereIn('status', [EventStatus::RegistrationOpen->value, EventStatus::RegistrationClosed->value])
            ->where('ends_at', '>', now())
            ->whereHas('confirmedRegistrations.members', fn ($q) => $q->where('user_id', $userId))
            ->orderBy('starts_at')->get();

        // история: завершённые мероприятия с отметкой присутствия
        $history = RegistrationMember::query()
            ->select('registration_members.*')
            ->join('event_registrations as r', 'r.id', '=', 'registration_members.registration_id')
            ->join('events as e', 'e.id', '=', 'r.event_id')
            ->where('registration_members.user_id', $userId)
            ->where('r.status', 'confirmed')
            ->where('e.status', EventStatus::Completed->value)
            ->orderByDesc('e.starts_at')
            ->with('registration.event')
            ->get();

        return view('profile.show', [
            'user' => $user,
            'membership' => $user->activeMembership,
            'application' => VolunteerApplication::query()->where('user_id', $userId)->with('direction')->latest('id')->first(),
            'upcoming' => $upcoming,
            'history' => $history,
        ]);
    }

    public function update(ProfileUpdateRequest $request, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        $old = $user->only(['name', 'phone', 'email']);
        $user->fill($request->validated())->save();
        $audit->log('profile.updated', $user, $old, $user->only(['name', 'phone', 'email']));

        return redirect()->route('profile.show')->with('success', __('accounts.profile_saved'));
    }

    public function editPassword(Request $request): View
    {
        return view('profile.password', ['mustChange' => $request->user()->must_change_password]);
    }

    public function updatePassword(PasswordUpdateRequest $request, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        $new = $request->validated('password');

        $user->forceFill(['password' => $new, 'must_change_password' => false])->save();
        // завершает все ОСТАЛЬНЫЕ сессии пользователя
        Auth::logoutOtherDevices($new);
        $audit->log('profile.password_changed', $user);

        return redirect()->route('profile.show')->with('success', __('accounts.password_changed'));
    }
}
