<?php

use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventRegistrationController;
use App\Http\Controllers\EventStatusController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InviteController;
use App\Http\Controllers\JoinRequestController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TeamMemberController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VolunteerController;
use Illuminate\Support\Facades\Route;

/*
 * Единая карта маршрутов (без /admin): набор данных и действий определяется ролью.
 * Полный список — expert_readme.txt.
 */

// ------------------------------------------------------------------ публичные
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

Route::get('/volunteer', [VolunteerController::class, 'show'])->name('volunteer.show');
Route::post('/volunteer', [VolunteerController::class, 'store'])->middleware('throttle:volunteer')->name('volunteer.store');
Route::get('/volunteer/thanks', [VolunteerController::class, 'thanks'])->name('volunteer.thanks');

Route::get('/events', [EventController::class, 'index'])->name('events.index');

// ------------------------------------------------------------------ гости
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

// Приглашение доступно и гостю, и пользователю (вход/регистрация возвращают на эту страницу)
Route::get('/invite/{token}', [InviteController::class, 'show'])->name('invite.show');

// ------------------------------------------------------------------ авторизованные
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // профиль
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profile/password', [ProfileController::class, 'editPassword'])->name('profile.password');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    // уведомления
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');

    // команды
    Route::get('/teams', [TeamController::class, 'index'])->name('teams.index');
    Route::get('/teams/new', [TeamController::class, 'create'])->name('teams.create');
    Route::post('/teams', [TeamController::class, 'store'])->name('teams.store');
    Route::get('/teams/{team}', [TeamController::class, 'show'])->whereNumber('team')->name('teams.show');
    Route::get('/teams/{team}/edit', [TeamController::class, 'edit'])->whereNumber('team')->name('teams.edit');
    Route::put('/teams/{team}', [TeamController::class, 'update'])->whereNumber('team')->name('teams.update');
    Route::post('/teams/{team}/leave', [TeamMemberController::class, 'leave'])->whereNumber('team')->name('teams.leave');
    Route::delete('/teams/{team}/members/{user}', [TeamMemberController::class, 'destroy'])->whereNumber(['team', 'user'])->name('teams.members.destroy');
    Route::post('/teams/{team}/captain', [TeamMemberController::class, 'transferCaptaincy'])->whereNumber('team')->name('teams.captain');

    // заявки на вступление в команду
    Route::post('/teams/{team}/requests', [JoinRequestController::class, 'store'])->whereNumber('team')->name('teams.requests.store');
    Route::delete('/join-requests/{joinRequest}', [JoinRequestController::class, 'destroy'])->whereNumber('joinRequest')->name('join-requests.destroy');
    Route::post('/join-requests/{joinRequest}/approve', [JoinRequestController::class, 'approve'])->whereNumber('joinRequest')->name('join-requests.approve');
    Route::post('/join-requests/{joinRequest}/reject', [JoinRequestController::class, 'reject'])->whereNumber('joinRequest')->name('join-requests.reject');

    // приглашения
    Route::post('/teams/{team}/invites', [InviteController::class, 'store'])->whereNumber('team')->name('teams.invites.store');
    Route::delete('/invites/{invite}', [InviteController::class, 'destroy'])->whereNumber('invite')->name('invites.destroy');
    Route::post('/invite/{token}', [InviteController::class, 'join'])->name('invite.join');

    // мероприятия: создание/редактирование (только админ; проверка — Policy)
    Route::get('/events/new', [EventController::class, 'create'])->name('events.create');
    Route::post('/events', [EventController::class, 'store'])->name('events.store');
    Route::get('/events/{event}/edit', [EventController::class, 'edit'])->whereNumber('event')->name('events.edit');
    Route::put('/events/{event}', [EventController::class, 'update'])->whereNumber('event')->name('events.update');
    Route::delete('/events/{event}', [EventController::class, 'destroy'])->whereNumber('event')->name('events.destroy');
    Route::post('/events/{event}/status', [EventStatusController::class, 'update'])->whereNumber('event')->name('events.status');
    Route::post('/events/{event}/attendance', [AttendanceController::class, 'update'])->whereNumber('event')->name('events.attendance');

    // регистрации команд на мероприятия
    Route::post('/events/{event}/registrations', [EventRegistrationController::class, 'store'])->whereNumber('event')->name('events.registrations.store');
    Route::post('/events/{event}/waitlist', [EventRegistrationController::class, 'waitlist'])->whereNumber('event')->name('events.waitlist.store');
    Route::delete('/registrations/{registration}', [EventRegistrationController::class, 'destroy'])->whereNumber('registration')->name('registrations.destroy');

    // администратор
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/export.csv', [UserController::class, 'export'])->name('users.export');
    Route::post('/users/{user}/block', [UserController::class, 'block'])->whereNumber('user')->name('users.block');
    Route::post('/users/{user}/unblock', [UserController::class, 'unblock'])->whereNumber('user')->name('users.unblock');

    Route::get('/applications', [ApplicationController::class, 'index'])->name('applications.index');
    Route::post('/applications/{application}/approve', [ApplicationController::class, 'approve'])->whereNumber('application')->name('applications.approve');
    Route::post('/applications/{application}/reject', [ApplicationController::class, 'reject'])->whereNumber('application')->name('applications.reject');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/events/{event}.csv', [ReportController::class, 'eventCsv'])->whereNumber('event')->name('reports.event.csv');
    Route::get('/reports/events/{event}', [ReportController::class, 'event'])->whereNumber('event')->name('reports.event');

    Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');
});

// Страница мероприятия — для всех (черновик скрывается политикой, 404). Должна идти ПОСЛЕ /events/new.
Route::get('/events/{event}', [EventController::class, 'show'])->whereNumber('event')->name('events.show');
