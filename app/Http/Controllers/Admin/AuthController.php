<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View
    {
        return view('admin.auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $identity = trim($credentials['email']);
        if (!str_contains($identity, '@')) {
            unset($credentials['email']);
            $credentials['username'] = strtolower($identity);
        } else {
            $credentials['email'] = $identity;
        }

        if (! Auth::attempt($credentials + ['is_active' => true], $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'Email, username, atau kata sandi salah.',
            ]);
        }

        $request->session()->regenerate();
        $request->session()->put('admin_version', $request->user()->access_version);
        \App\Http\Middleware\AdminAccess::record($request->user()->id, 'Login');
        if ($request->user()->role === 'telemarketing') {
            $request->session()->forget('url.intended');
            return redirect()->route('admin.dashboard');
        }

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
