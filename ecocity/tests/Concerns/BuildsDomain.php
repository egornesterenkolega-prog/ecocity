<?php

namespace Tests\Concerns;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Direction;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\RegistrationMember;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

/** Помощники для тестов: данные создаются напрямую (без бизнес-сервисов). */
trait BuildsDomain
{
    private static int $seq = 0;

    protected function makeUser(array $o = []): User
    {
        $n = ++self::$seq;
        $u = new User;
        $u->forceFill(array_merge([
            'name' => 'Тест Пользователь',
            'email' => "u{$n}@test.kz",
            'phone' => '+7701'.str_pad((string) (1000000 + $n), 7, '0', STR_PAD_LEFT),
            'password' => 'password1',
            'role' => 'user',
            'is_blocked' => false,
            'must_change_password' => false,
        ], $o))->save();

        return $u;
    }

    protected function makeAdmin(): User
    {
        return $this->makeUser(['role' => 'admin', 'name' => 'Админ Тестов']);
    }

    /** Команда: капитан + $extra обычных участников. */
    protected function makeTeam(?User $captain = null, int $extra = 1, ?string $name = null): Team
    {
        $captain ??= $this->makeUser();
        $team = new Team(['name' => $name ?? 'Команда '.(++self::$seq)]);
        $team->save();
        $this->member($team, $captain, true);
        for ($i = 0; $i < $extra; $i++) {
            $this->member($team, $this->makeUser());
        }

        return $team->fresh();
    }

    protected function member(Team $team, User $user, bool $captain = false): TeamMember
    {
        $m = new TeamMember;
        $m->team_id = $team->id;
        $m->user_id = $user->id;
        $m->is_captain = $captain;
        $m->joined_at = now()->subDays(5);
        $m->save();

        return $m;
    }

    protected function captainOf(Team $team): User
    {
        return User::findOrFail($team->captainMembership()->value('user_id'));
    }

    protected function makeEvent(array $o = []): Event
    {
        $dir = Direction::query()->first() ?? Direction::create([
            'name' => 'Уборка парков и скверов', 'slug' => 'parks', 'description' => 'Тест',
            'placeholder_image' => 'event-park.jpg', 'sort_order' => 1,
        ]);
        $start = $o['starts_at'] ?? now()->addDays(7)->setTime(10, 0);
        $e = new Event;
        $e->forceFill(array_merge([
            'title' => 'Тестовое мероприятие '.(++self::$seq),
            'direction_id' => $dir->id,
            'description' => str_repeat('Описание тестового мероприятия. ', 3),
            'starts_at' => $start,
            'ends_at' => (clone $start)->addHours(4),
            'address' => 'Астана, тестовая улица, 1',
            'capacity' => 20,
            'registration_starts_at' => now()->subDay(),
            'registration_ends_at' => now()->addDays(5),
            'status' => EventStatus::RegistrationOpen,
            'version' => 1,
        ], $o))->save();

        return $e->fresh();
    }

    /** Регистрация напрямую (подтверждённая со снимком или лист ожидания). */
    protected function makeRegistration(Event $event, Team $team, RegistrationStatus $status = RegistrationStatus::Confirmed, ?string $queuedAt = null): EventRegistration
    {
        $size = $team->activeMembers()->count();
        $r = new EventRegistration;
        $r->forceFill([
            'event_id' => $event->id, 'team_id' => $team->id, 'status' => $status,
            'members_count' => $size, 'registered_by' => $this->captainOf($team)->id,
            'confirmed_at' => $status === RegistrationStatus::Confirmed ? now() : null,
            'queued_at' => $status === RegistrationStatus::Waitlist ? ($queuedAt ?? now()) : null,
        ])->save();
        if ($status === RegistrationStatus::Confirmed) {
            foreach ($team->activeMembers()->pluck('user_id') as $uid) {
                RegistrationMember::query()->insert(['registration_id' => $r->id, 'user_id' => $uid, 'attended' => null]);
            }
        }

        return $r;
    }

    protected function eventPayload(Event $e, array $o = []): array
    {
        $f = fn ($d) => \App\Support\Dt::forInput($d);

        return array_merge([
            'title' => $e->title, 'direction_id' => $e->direction_id, 'description' => $e->description,
            'starts_at' => $f($e->starts_at), 'ends_at' => $f($e->ends_at), 'address' => $e->address,
            'capacity' => $e->capacity, 'registration_starts_at' => $f($e->registration_starts_at),
            'registration_ends_at' => $f($e->registration_ends_at), 'version' => $e->version,
        ], $o);
    }
}
