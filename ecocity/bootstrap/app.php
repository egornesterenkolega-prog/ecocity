<?php

use App\Exceptions\BusinessRuleException;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->redirectGuestsTo(fn (Request $request) => route('login'));
        $middleware->redirectUsersTo('/');
        // AuthenticateSession нужен для Auth::logoutOtherDevices() (смена пароля завершает остальные сессии)
        $middleware->web(append: [
            AuthenticateSession::class,
            EnsureUserIsActive::class,
            SecurityHeaders::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Операция запрещена бизнес-правилами: ничего не выполняем, показываем причину.
        $exceptions->render(function (BusinessRuleException $e, Request $request) {
            return back()->withInput()->with('error', $e->getMessage());
        });
    })->create();
