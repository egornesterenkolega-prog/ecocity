<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\EventRegistration;
use App\Services\EventRegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsDomain;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use BuildsDomain, RefreshDatabase;

    private function svc(): EventRegistrationService
    {
        return app(EventRegistrationService::class);
    }

    /** 7. Недостаток мест: регистрация не подтверждается; занятые места считаются по людям. */
    public function test_seats_are_counted_by_people_and_insufficient_seats_reject(): void
    {
        $event = $this->makeEvent(['capacity' => 10]);
        $a = $this->makeTeam(null, 4); // 5 человек
        $b = $this->makeTeam(null, 5); // 6 человек
        $this->svc()->register($a, $event, $this->captainOf($a));
        $this->assertSame(5, $this->svc()->occupiedSeats($event));
        try {
            $this->svc()->register($b, $event, $this->captainOf($b));
            $this->fail('Ожидалась ошибка нехватки мест');
        } catch (BusinessRuleException $e) {
            $this->assertStringContainsString('Недостаточно свободных мест: требуется 6, доступно 5', $e->getMessage());
        }
        $this->assertSame(5, $this->svc()->occupiedSeats($event));
        $this->assertSame(0, EventRegistration::where('team_id', $b->id)->count());
    }

    /** 8. Пересекающиеся по времени мероприятия. */
    public function test_overlapping_events_are_rejected(): void
    {
        $team = $this->makeTeam(null, 2);
        $cap = $this->captainOf($team);
        $e1 = $this->makeEvent(['starts_at' => now()->addDays(7)->setTime(10, 0)]);
        $e2 = $this->makeEvent(['starts_at' => now()->addDays(7)->setTime(13, 0)]);
        $this->svc()->register($team, $e1, $cap);
        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('время проведения которого пересекается');
        $this->svc()->register($team, $e2, $cap);
    }

    /** 9. Команда меньше min_team_size. */
    public function test_team_smaller_than_min_size_is_rejected(): void
    {
        $team = $this->makeTeam(null, 0);
        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('должно быть не менее 2 участников');
        $this->svc()->register($team, $this->makeEvent(), $this->captainOf($team));
    }

    /** 9b. Значение читается из config: min_team_size = 4. */
    public function test_min_team_size_is_read_from_config(): void
    {
        config(['ecocity.min_team_size' => 4]);
        $team = $this->makeTeam(null, 2); // 3 человека
        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('не менее 4 участников');
        $this->svc()->register($team, $this->makeEvent(), $this->captainOf($team));
    }

    /** 10. После окончания периода регистрации — отказ даже при статусе «Регистрация открыта» (планировщик не запускался). */
    public function test_registration_after_period_is_rejected_without_scheduler(): void
    {
        $event = $this->makeEvent(['registration_starts_at' => now()->subDays(3), 'registration_ends_at' => now()->subMinute()]);
        $this->assertSame(EventStatus::RegistrationOpen, $event->status);
        $team = $this->makeTeam(null, 2);
        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('закрыта');
        $this->svc()->register($team, $event, $this->captainOf($team));
    }

    /** 11. Отмена регистрации подтверждает подходящие команды из листа ожидания, неподходящая сохраняет позицию. */
    public function test_cancel_promotes_fitting_waitlist_teams_and_keeps_position_of_others(): void
    {
        $event = $this->makeEvent(['capacity' => 10]);
        $x = $this->makeTeam(null, 4); // 5
        $a = $this->makeTeam(null, 4); // 5
        $b = $this->makeTeam(null, 5); // 6 — не поместится
        $c = $this->makeTeam(null, 1); // 2 — поместится
        $this->makeRegistration($event, $x);
        $this->makeRegistration($event, $a);
        $rb = $this->makeRegistration($event, $b, RegistrationStatus::Waitlist, now()->subHour()->toDateTimeString());
        $rc = $this->makeRegistration($event, $c, RegistrationStatus::Waitlist, now()->subMinutes(30)->toDateTimeString());
        $rx = EventRegistration::where('team_id', $x->id)->first();

        $this->svc()->cancel($rx, $this->captainOf($x));

        $this->assertSame(RegistrationStatus::Waitlist, $rb->fresh()->status);
        $this->assertSame(RegistrationStatus::Confirmed, $rc->fresh()->status);
        $this->assertSame(7, $this->svc()->occupiedSeats($event));
        $this->assertDatabaseHas('registration_members', ['registration_id' => $rc->id]);
    }
}
