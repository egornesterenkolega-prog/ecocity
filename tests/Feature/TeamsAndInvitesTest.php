<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\JoinRequestStatus;
use App\Mail\TemporaryPasswordMail;
use App\Models\Direction;
use App\Models\TeamInvite;
use App\Models\TeamJoinRequest;
use App\Models\User;
use App\Models\VolunteerApplication;
use App\Services\InviteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\BuildsDomain;
use Tests\TestCase;

class TeamsAndInvitesTest extends TestCase
{
    use BuildsDomain, RefreshDatabase;

    private function pendingRequest($team, $user): TeamJoinRequest
    {
        $r = new TeamJoinRequest;
        $r->forceFill(['team_id' => $team->id, 'user_id' => $user->id, 'status' => JoinRequestStatus::Pending])->save();

        return $r;
    }

    private function tokenFromUrl(string $url): string
    {
        return basename(parse_url($url, PHP_URL_PATH));
    }

    /** 12. Одобрение заявки сверх лимита мероприятия блокируется, ничего не меняется (откат). */
    public function test_approval_exceeding_event_capacity_is_blocked_and_rolled_back(): void
    {
        $team = $this->makeTeam(null, 2); // 3 человека
        $event = $this->makeEvent(['capacity' => 3]);
        $this->makeRegistration($event, $team);
        $candidate = $this->makeUser();
        $req = $this->pendingRequest($team, $candidate);

        $this->actingAs($this->captainOf($team))->post("/join-requests/{$req->id}/approve")->assertSessionHas('error');

        $this->assertSame(JoinRequestStatus::Pending, $req->fresh()->status);
        $this->assertSame(3, $team->activeMembers()->count());
        $this->assertSame(0, $candidate->memberships()->count());
    }

    /** 13. Выход участника из команды, зарегистрированной на мероприятие с закрытой регистрацией, блокируется. */
    public function test_member_cannot_leave_team_registered_on_closed_event(): void
    {
        $team = $this->makeTeam(null, 2);
        $event = $this->makeEvent(['status' => EventStatus::RegistrationClosed]);
        $this->makeRegistration($event, $team);
        $member = User::findOrFail($team->activeMembers()->where('is_captain', false)->value('user_id'));

        $this->actingAs($member)->post("/teams/{$team->id}/leave")->assertSessionHas('error');
        $this->assertSame(3, $team->activeMembers()->count());
    }

    /** 14. Капитан не может уйти при наличии участников; единственный участник расформировывает команду. */
    public function test_captain_cannot_leave_but_sole_member_disbands(): void
    {
        $team = $this->makeTeam(null, 1);
        $captain = $this->captainOf($team);
        $this->actingAs($captain)->post("/teams/{$team->id}/leave")
            ->assertSessionHas('error', 'Капитан не может покинуть команду. Передайте права капитана другому участнику.');
        $this->assertSame(2, $team->activeMembers()->count());

        $this->flushSession(); // AuthenticateSession: иначе хеш пароля прошлого пользователя разлогинит нового
        $this->app['auth']->forgetGuards();
        $solo = $this->makeTeam(null, 0);
        $this->actingAs($this->captainOf($solo))->post("/teams/{$solo->id}/leave")->assertSessionHasNoErrors();
        $this->assertNotNull($solo->fresh()->disbanded_at);
        $this->assertSame(0, $solo->activeMembers()->count());
    }

    /** 15. Просроченное и исчерпанное приглашения не работают; после регистрации по приглашению — возврат на страницу приглашения. */
    public function test_expired_and_exhausted_invites_fail_and_registration_returns_to_invite(): void
    {
        $team = $this->makeTeam(null, 1);
        $captain = $this->captainOf($team);
        $svc = app(InviteService::class);

        $expired = $svc->create($team, $captain);
        TeamInvite::query()->whereKey($expired['invite']->id)->update(['expires_at' => now()->subMinute()]);
        $this->get('/invite/'.$this->tokenFromUrl($expired['url']))->assertNotFound()
            ->assertSee('Ссылка-приглашение недействительна или срок её действия истёк.');

        $used = $svc->create($team, $captain);
        TeamInvite::query()->whereKey($used['invite']->id)->update(['uses_count' => 5]);
        $this->get('/invite/'.$this->tokenFromUrl($used['url']))->assertNotFound();

        $ok = $svc->create($team, $captain);
        $this->get($ok['url'])->assertOk();
        $this->post('/register', [
            'name' => 'Новый Участник', 'phone' => '+77019998877', 'email' => 'invitee@test.kz',
            'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->assertRedirect($ok['url']);
        $this->post('/invite/'.$this->tokenFromUrl($ok['url']))->assertSessionHasNoErrors();
        $this->assertSame(3, $team->activeMembers()->count());
        $this->assertSame(1, $ok['invite']->fresh()->uses_count);
    }

    /** 16. Вступление в команду аннулирует остальные заявки пользователя. */
    public function test_joining_a_team_annuls_other_pending_requests(): void
    {
        $t1 = $this->makeTeam(null, 1);
        $t2 = $this->makeTeam(null, 1);
        $t3 = $this->makeTeam(null, 1);
        $user = $this->makeUser();
        $r2 = $this->pendingRequest($t2, $user);
        $r3 = $this->pendingRequest($t3, $user);
        $r1 = $this->pendingRequest($t1, $user);

        $this->actingAs($this->captainOf($t1))->post("/join-requests/{$r1->id}/approve")->assertSessionHasNoErrors();

        $this->assertSame(JoinRequestStatus::Approved, $r1->fresh()->status);
        $this->assertSame(JoinRequestStatus::Cancelled, $r2->fresh()->status);
        $this->assertSame(JoinRequestStatus::Cancelled, $r3->fresh()->status);
    }

    /** 17. Одобрение заявки волонтёра создаёт пользователя, отправляет письмо и создаёт заявку в существующую команду. */
    public function test_volunteer_application_approval_creates_user_mail_and_join_request(): void
    {
        Mail::fake();
        $team = $this->makeTeam(null, 1, 'Листопад');
        $dir = Direction::create(['name' => 'Тест', 'slug' => 't', 'description' => 'д', 'placeholder_image' => 'event-park.jpg', 'sort_order' => 1]);
        $app = new VolunteerApplication;
        $app->forceFill([
            'name' => 'Анна Смирнова', 'email' => 'anna@test.kz', 'phone' => '+77015554433', 'format' => 'team',
            'team_name' => '  листопад ', 'direction_id' => $dir->id, 'time_slots' => ['weekend'], 'consent' => true, 'status' => 'pending',
        ])->save();

        $this->actingAs($this->makeAdmin())->post("/applications/{$app->id}/approve")->assertSessionHasNoErrors();

        $user = User::where('email', 'anna@test.kz')->firstOrFail();
        $this->assertTrue($user->must_change_password);
        Mail::assertSent(TemporaryPasswordMail::class, fn ($m) => $m->hasTo('anna@test.kz'));
        $this->assertDatabaseHas('team_join_requests', ['team_id' => $team->id, 'user_id' => $user->id, 'status' => 'pending']);
        // повторное рассмотрение невозможно
        $this->post("/applications/{$app->id}/approve")->assertSessionHas('error');
        $this->assertSame(1, User::where('email', 'anna@test.kz')->count());
    }
}
