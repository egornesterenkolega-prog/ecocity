<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsDomain;
use Tests\TestCase;

class AccessAndAccountsTest extends TestCase
{
    use BuildsDomain, RefreshDatabase;

    private function registerPayload(array $o = []): array
    {
        return array_merge([
            'name' => 'Иван Петров', 'phone' => '+77011234567', 'email' => 'new@test.kz',
            'password' => 'secret123', 'password_confirmation' => 'secret123',
        ], $o);
    }

    /** 1. Регистрация с существующим email (в другом регистре) отклоняется. */
    public function test_register_with_existing_email_in_other_case_is_rejected(): void
    {
        $this->makeUser(['email' => 'ivan@test.kz']);
        $this->post('/register', $this->registerPayload(['email' => ' IVAN@Test.KZ ']))
            ->assertSessionHasErrors('email');
        $this->assertSame(1, User::count());
    }

    /** 2. Телефон в разных форматах сохраняется нормализованным. */
    public function test_phone_is_normalized_in_every_format(): void
    {
        $formats = ['+7 (701) 123-45-67', '87011234567', '7 701 123 45 67', '+77011234567'];
        foreach ($formats as $i => $format) {
            auth()->logout();
            $this->post('/register', $this->registerPayload(['phone' => $format, 'email' => "p{$i}@test.kz"]))
                ->assertSessionHasNoErrors();
            $this->assertSame('+77011234567', User::where('email', "p{$i}@test.kz")->value('phone'), $format);
            User::where('email', "p{$i}@test.kz")->delete(); // телефон уникален — освобождаем для следующего формата
            $this->app['auth']->forgetGuards();
        }
    }

    /** 3. Обычный пользователь получает 403 на закрытых для него страницах. */
    public function test_regular_user_gets_403_on_admin_pages(): void
    {
        $user = $this->makeUser();
        $event = $this->makeEvent();
        $this->actingAs($user)->get('/events/new')->assertForbidden();
        $this->actingAs($user)->get('/users')->assertForbidden();
        $this->actingAs($user)->get('/audit')->assertForbidden();
        $this->actingAs($user)->post("/events/{$event->id}/status", ['to' => 'registration_closed'])->assertForbidden();
    }

    /** 4. Черновик для пользователя — 404. */
    public function test_draft_event_is_404_for_user_and_guest(): void
    {
        $draft = $this->makeEvent(['status' => EventStatus::Draft]);
        $this->actingAs($this->makeUser())->get("/events/{$draft->id}")->assertNotFound();
        auth()->logout();
        $this->flushSession();
        $this->get("/events/{$draft->id}")->assertNotFound();
        $this->flushSession();

        $r = $this->actingAs($this->makeAdmin())->get("/events/{$draft->id}");
        dump($r->getStatusCode(), $r->headers->get('Location'), session()->all());
        $r->assertOk();
    }
}
