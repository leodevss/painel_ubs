<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function show(Request $request)
    {
        if ($request->user()) {
            return redirect($request->user()->homeUrl());
        }

        return view('auth.login');
    }

    public function store(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Bloqueio após 5 tentativas erradas por e-mail + IP.
        $key = Str::lower($credentials['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Muitas tentativas. Tente de novo em '.ceil(RateLimiter::availableIn($key) / 60).' minuto(s).',
            ]);
        }

        if (! Auth::attempt($credentials + ['active' => true], $request->boolean('remember'))) {
            RateLimiter::hit($key, 15 * 60);
            activity('acesso')->withProperties(['email' => $credentials['email'], 'ip' => $request->ip()])->log('login falhou');

            throw ValidationException::withMessages(['email' => 'E-mail ou senha incorretos.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        /** @var User $user */
        $user = $request->user();
        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        activity('acesso')->causedBy($user)->withProperties(['ip' => $request->ip()])->log('login');

        return redirect()->intended($user->homeUrl());
    }

    public function destroy(Request $request)
    {
        if ($user = $request->user()) {
            activity('acesso')->causedBy($user)->log('logout');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
