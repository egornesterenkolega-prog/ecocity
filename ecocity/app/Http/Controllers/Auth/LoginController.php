<?php

namespace App\Http\Controllers\Auth;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, AuditLogger $audit): RedirectResponse
    {
        $email = $request->validated('email');
        $key = $email.'|'.$request->ip();
        $max = (int) config('ecocity.login_max_attempts');

        if (RateLimiter::tooManyAttempts($key, $max)) {
            throw BusinessRuleException::message('login_throttled', ['seconds' => RateLimiter::availableIn($key)]);
        }

        $user = User::query()->where('email', $email)->first();
        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            RateLimiter::hit($key, (int) config('ecocity.login_lockout_seconds'));
            $audit->logRaw('auth.login_failed', ['email' => $email]);
            throw BusinessRuleException::message('login_failed');
        }
        // блокировка проверяется после проверки учётных данных
        if ($user->is_blocked) {
            $audit->logRaw('auth.login_failed', ['email' => $email, 'reason' => 'blocked'], $user);
            throw BusinessRuleException::message('user_blocked');
        }

        RateLimiter::clear($key);
        Auth::login($user, (bool) $request->boolean('remember'));
        $request->session()->regenerate();
        $audit->logRaw('auth.login', ['email' => $email], $user);

        return redirect()->intended('/');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
