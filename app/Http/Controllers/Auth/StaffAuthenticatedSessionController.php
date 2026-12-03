<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StaffAuthenticatedSessionController extends Controller
{
    /**
     * Display the designer & admin login view.
     */
    public function create(): View
    {
        return view('auth.staff-login');
    }

    /**
     * Handle an incoming designer/admin authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $user = Auth::user();

        if (! in_array($user->role, [User::ROLE_ADMIN, User::ROLE_DESIGNER], true)) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'Akun customer silakan masuk melalui halaman login customer.',
            ]);
        }

        $request->session()->regenerate();

        return match ($user->role) {
            User::ROLE_DESIGNER => redirect()->intended(route('designer.dashboard')),
            User::ROLE_ADMIN    => redirect()->intended(route('admin.dashboard')),
        };
    }
}

