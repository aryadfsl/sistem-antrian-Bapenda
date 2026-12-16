<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;

class AuthController extends Controller
{
    public function showLogin()
    {
        return response()
            ->view('auth.login')
            ->withHeaders($this->noStoreHeaders());
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt([...$credentials, 'is_active' => true], $request->boolean('remember'))) {
            return back()->withErrors(['username' => 'Username atau password tidak sesuai.'])->onlyInput('username');
        }

        $request->session()->regenerate();
        $role = $request->user()->role;

        return match ($role) {
            'admin' => redirect()->route('admin.dashboard')->with('login_success', true),
            default => redirect()->route('loket.index')->with('login_success', true),
        };
    }

    public function logout(Request $request)
    {
        $guard = Auth::guard();
        $recallerName = method_exists($guard, 'getRecallerName') ? $guard->getRecallerName() : null;

        $guard->logout();

        $request->session()->flush();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $response = redirect()
            ->route('login')
            ->with('status', 'Anda sudah keluar.')
            ->withHeaders($this->noStoreHeaders());

        if ($recallerName) {
            $response->withCookie(Cookie::forget($recallerName));
        }

        return $response;
    }

    private function noStoreHeaders(): array
    {
        return [
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'Expires' => 'Fri, 01 Jan 1990 00:00:00 GMT',
        ];
    }
}
