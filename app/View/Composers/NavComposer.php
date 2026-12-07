<?php

namespace App\View\Composers;

use App\Enums\VolunteerApplicationStatus;
use App\Models\TeamMember;
use App\Models\VolunteerApplication;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** Данные шапки: загружаются один раз на запрос (3 коротких запроса максимум, не по одному на ссылку). */
class NavComposer
{
    public function compose(View $view): void
    {
        $user = Auth::user();
        $teamId = null;
        $unread = 0;
        $pending = 0;

        if ($user) {
            $unread = $user->unreadNotifications()->count();
            if ($user->isAdmin()) {
                $pending = VolunteerApplication::query()->where('status', VolunteerApplicationStatus::Pending->value)->count();
            } else {
                $teamId = TeamMember::query()->where('user_id', $user->id)->whereNull('left_at')->value('team_id');
            }
        }

        $view->with([
            'navUser' => $user,
            'navTeamId' => $teamId,
            'navUnread' => $unread,
            'navPending' => $pending,
        ]);
    }
}
