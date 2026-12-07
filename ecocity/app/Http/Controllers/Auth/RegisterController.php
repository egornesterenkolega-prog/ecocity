<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validated();
        $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'], 'password' => $data['password']]);

        Auth::login($user);
        $request->session()->regenerate();
        $audit->log('auth.registered', $user, null, ['email' => $user->email], $user);

        // возврат на исходно запрошенный URL (например, страницу приглашения), иначе — /teams
        return redirect()->intended(route('teams.index'))->with('success', __('accounts.registered'));
    }
}
