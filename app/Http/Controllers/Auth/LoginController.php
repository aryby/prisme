<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check()) {
            return $this->redirectToTarget(Auth::user());
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            return $this->redirectToTarget(Auth::user());
        }

        return back()
            ->withErrors([
                'email' => 'These credentials do not match our records.',
            ])
            ->onlyInput('email');
    }

    protected function redirectToTarget($user)
    {
        if (! $user) {
            return redirect()->intended('/');
        }

        return match ($user->getAssignedPanel()) {
            'admin' => redirect()->intended($this->panelRoute('admin', '/admin')),
            'author' => redirect()->intended($this->panelRoute('author', '/author/dashboard')),
            'reviewer' => redirect()->intended($this->panelRoute('reviewer', '/reviewer/dashboard')),
            default => redirect()->intended('/'),
        };
    }

    protected function panelRoute(string $panelId, string $fallback): string
    {
        try {
            return route('filament.'.$panelId.'.pages.dashboard');
        } catch (\Throwable $e) {
            return $fallback;
        }
    }
}
