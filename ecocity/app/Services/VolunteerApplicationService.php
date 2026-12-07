<?php

namespace App\Services;

use App\Enums\ParticipationFormat;
use App\Enums\UserRole;
use App\Enums\VolunteerApplicationStatus;
use App\Exceptions\BusinessRuleException;
use App\Mail\ApplicationRejectedMail;
use App\Mail\TemporaryPasswordMail;
use App\Models\Team;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Support\Text;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class VolunteerApplicationService
{
    public function __construct(
        private readonly Notifier $notifier,
        private readonly AuditLogger $audit,
        private readonly TeamJoinRequestService $joinRequests,
    ) {}

    /** @param array<string,mixed> $data name,email,phone,format,team_name,direction_id,time_slots,comment,consent */
    public function submit(array $data, ?string $ip): VolunteerApplication
    {
        return DB::transaction(function () use ($data, $ip) {
            $format = $data['format'] instanceof ParticipationFormat ? $data['format']->value : (string) $data['format'];
            $app = new VolunteerApplication([
                'name' => $data['name'],
                'email' => mb_strtolower(trim($data['email'])),
                'phone' => $data['phone'],
                'format' => $format,
                'team_name' => $format === ParticipationFormat::Team->value ? Text::collapse($data['team_name'] ?? '') : null,
                'direction_id' => $data['direction_id'],
                'time_slots' => array_values($data['time_slots'] ?? []),
                'comment' => $data['comment'] ?? null,
                'consent' => (bool) ($data['consent'] ?? false),
            ]);
            $app->forceFill(['status' => VolunteerApplicationStatus::Pending->value, 'ip' => $ip])->save();

            $admins = User::query()->where('role', UserRole::Admin->value)->get();
            $this->notifier->send($admins, 'volunteer_application_new', ['name' => $app->name], route('applications.index'));

            return $app;
        });
    }

    /** @return array{user:User, warning:?string} */
    public function approve(VolunteerApplication $application, User $admin): array
    {
        $plain = Str::random(12);

        $result = DB::transaction(function () use ($application, $admin, $plain) {
            $a = $this->lockPending($application);

            if (User::query()->where('email', $a->email)->orWhere('phone', $a->phone)->exists()) {
                throw BusinessRuleException::message('application_user_exists');
            }

            $user = new User(['name' => $a->name, 'email' => $a->email, 'phone' => $a->phone, 'password' => $plain]);
            $user->forceFill(['role' => UserRole::User->value, 'must_change_password' => true])->save();

            $warning = null;
            if ($a->format === ParticipationFormat::Team && $a->team_name) {
                $team = Team::query()->active()
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower(Text::collapse($a->team_name))])->first();
                if ($team) {
                    try {
                        $this->joinRequests->apply($user, $team);
                    } catch (BusinessRuleException $e) {
                        $warning = $e->getMessage();
                    }
                } else {
                    $warning = __('messages.application_team_not_found', ['team' => $a->team_name]);
                }
            }

            $a->status = VolunteerApplicationStatus::Approved;
            $a->forceFill(['user_id' => $user->id, 'decided_by' => $admin->id, 'decided_at' => now()])->save();
            $this->audit->log('volunteer_application.approved', $a, ['status' => 'pending'], ['status' => 'approved', 'user_id' => $user->id], $admin);

            return ['user' => $user, 'warning' => $warning];
        }, 3);

        // пароль отправляется только после фиксации транзакции и нигде не сохраняется
        Mail::to($result['user']->email)->send(new TemporaryPasswordMail($result['user']->name, $result['user']->email, $plain));

        return $result;
    }

    public function reject(VolunteerApplication $application, string $reason, User $admin): void
    {
        $reason = trim($reason);
        $a = DB::transaction(function () use ($application, $reason, $admin) {
            $a = $this->lockPending($application);
            if (mb_strlen($reason) < 10) {
                throw BusinessRuleException::message('reason_required');
            }
            $a->status = VolunteerApplicationStatus::Rejected;
            $a->forceFill(['reject_reason' => $reason, 'decided_by' => $admin->id, 'decided_at' => now()])->save();
            $this->audit->log('volunteer_application.rejected', $a, ['status' => 'pending'], ['status' => 'rejected', 'reason' => $reason], $admin);

            return $a;
        }, 3);

        Mail::to($a->email)->send(new ApplicationRejectedMail($a->name, $reason));
    }

    /** Блокировка строки и повторная проверка статуса: защита от двойной обработки. */
    private function lockPending(VolunteerApplication $application): VolunteerApplication
    {
        $a = VolunteerApplication::query()->whereKey($application->id)->lockForUpdate()->firstOrFail();
        if ($a->status !== VolunteerApplicationStatus::Pending) {
            throw BusinessRuleException::message('application_already_decided', ['id' => $a->id]);
        }

        return $a;
    }
}
