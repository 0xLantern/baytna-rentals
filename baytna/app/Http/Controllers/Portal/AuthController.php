<?php

namespace App\Http\Controllers\Portal;

use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController
{
    public function showLogin()
    {
        return view('portal.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required']]);

        $ok = Auth::guard('tenant')->attempt($credentials + ['portal_activated_at' => fn ($q) => $q->whereNotNull('portal_activated_at')], $request->boolean('remember'));

        if (! $ok) {
            throw ValidationException::withMessages(['email' => __('That email and password do not match.')])->redirectTo(route('portal.login'));
        }

        $request->session()->regenerate();
        $this->rememberLocale($request);

        return redirect()->intended(route('portal.home'));
    }

    public function logout(Request $request)
    {
        Auth::guard('tenant')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('portal.login');
    }

    public function showInvite(string $token)
    {
        $tenant = Tenant::findByInvite($token);

        return view('portal.invite', ['tenant' => $tenant, 'token' => $token]);
    }

    public function acceptInvite(Request $request, string $token)
    {
        $tenant = Tenant::findByInvite($token);
        abort_unless($tenant, 410);

        $data = $request->validate(['password' => ['required', 'confirmed', Password::min(8)]]);

        $tenant->forceFill([
            'password' => $data['password'],
            'invite_token' => null,
            'invite_expires_at' => null,
            'portal_activated_at' => $tenant->portal_activated_at ?? now(),
        ])->save();

        Auth::guard('tenant')->login($tenant);
        $request->session()->regenerate();
        $this->rememberLocale($request);

        return redirect()->route('portal.home');
    }

    private function rememberLocale(Request $request): void
    {
        $tenant = Auth::guard('tenant')->user();
        if ($tenant->locale) {
            $request->session()->put('locale', $tenant->locale);
        } elseif ($request->session()->has('locale')) {
            $tenant->forceFill(['locale' => $request->session()->get('locale')])->save();
        }
    }
}
