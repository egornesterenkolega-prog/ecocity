<?php

namespace Tests\Feature;

use App\Enums\EventStatus as S;
use App\Enums\RegistrationStatus;
use App\Mail\EventCancelledMail;
use App\Models\EventRegistration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\BuildsDomain;
use Tests\TestCase;

class EventStatusTest extends TestCase
{
    use BuildsDomain, RefreshDatabase;

    /** @return array<string,array{0:string,1:string}> */
    public static function invalidTransitions(): array
    {
        $all = array_map(fn (S $s) => $s->value, S::cases());
        $out = [];
        foreach (S::cases() as $from) {
            foreach (S::cases() as $to) {
                if ($from !== $to && ! $from->canTransitionTo($to)) {
                    $out["{$from->value} -> {$to->value}"] = [$from->value, $to->value];
                }
            }
        }

        return $out;
    }

    /** 5. Каждый недопустимый переход отклоняется (data provider). */
    #[DataProvider('invalidTransitions')]
    public function test_invalid_transition_is_rejected(string $from, string $to): void
    {
        $event = $this->makeEvent(['status' => $from]);
        $this->actingAs($this->makeAdmin())
            ->post("/events/{$event->id}/status", ['to' => $to, 'comment' => 'Достаточно длинный комментарий'])
            ->assertSessionHas('error');
        $this->assertSame($from, $event->fresh()->status->value);
    }

    /** 6. «Завершено» до окончания мероприятия отклоняется. */
    public function test_complete_before_end_is_rejected(): void
    {
        $event = $this->makeEvent(['status' => S::RegistrationClosed]);
        $this->actingAs($this->makeAdmin())->post("/events/{$event->id}/status", ['to' => 'completed'])
            ->assertSessionHas('error');
        $this->assertSame(S::RegistrationClosed, $event->fresh()->status);
    }

    /** 18. Отмена мероприятия меняет статус регистраций и ставит письма в очередь. */
    public function test_event_cancellation_updates_registrations_and_queues_mail(): void
    {
        Mail::fake();
        $event = $this->makeEvent();
        $team = $this->makeTeam(null, 2);
        $reg = $this->makeRegistration($event, $team);
        $this->actingAs($this->makeAdmin())->post("/events/{$event->id}/status", [
            'to' => 'cancelled', 'comment' => 'Неблагоприятный прогноз погоды',
        ])->assertSessionHasNoErrors();
        $this->assertSame(S::Cancelled, $event->fresh()->status);
        $this->assertSame(RegistrationStatus::EventCancelled, $reg->fresh()->status);
        Mail::assertQueued(EventCancelledMail::class, 3);
    }

    /** 19. Оптимистическая блокировка: устаревшая форма не перезаписывает изменения. */
    public function test_stale_form_does_not_overwrite(): void
    {
        $admin = $this->makeAdmin();
        $event = $this->makeEvent();
        $stale = $this->eventPayload($event);
        $this->actingAs($admin)->put("/events/{$event->id}", $this->eventPayload($event, ['title' => 'Первое изменение']))
            ->assertSessionHasNoErrors();
        $this->actingAs($admin)->put("/events/{$event->id}", array_merge($stale, ['title' => 'Второе изменение']))
            ->assertSessionHas('error');
        $this->assertSame('Первое изменение', $event->fresh()->title);
    }

    /** 20. events:close-registrations закрывает регистрацию, лист ожидания «истекает», повтор ничего не меняет. */
    public function test_close_registrations_command_is_idempotent(): void
    {
        $event = $this->makeEvent(['registration_starts_at' => now()->subDays(3), 'registration_ends_at' => now()->subMinute(), 'capacity' => 5]);
        $team = $this->makeTeam(null, 2);
        $wait = $this->makeRegistration($event, $team, RegistrationStatus::Waitlist);

        Artisan::call('events:close-registrations');
        $this->assertSame(S::RegistrationClosed, $event->fresh()->status);
        $this->assertSame(RegistrationStatus::WaitlistExpired, $wait->fresh()->status);
        $this->assertDatabaseHas('event_status_history', ['event_id' => $event->id, 'to_status' => 'registration_closed', 'changed_by' => null]);

        $before = EventRegistration::count() + $event->statusHistory()->count();
        Artisan::call('events:close-registrations');
        $this->assertStringContainsString('0', Artisan::output());
        $this->assertSame($before, EventRegistration::count() + $event->statusHistory()->count());
    }
}
