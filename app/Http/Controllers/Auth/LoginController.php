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
    public function showLoginForm()
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);
        // Gabungkan email dan IP agar percobaan dibatasi per akun sekaligus sumbernya.
        $throttleKey = Str::transliterate(Str::lower($credentials['email']).'|'.$request->ip());
        $gagalLogin = ['email' => 'Email atau password salah.'];

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages($gagalLogin);
        }

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            return $this->redirectByRole(Auth::user());
        }

        RateLimiter::hit($throttleKey, 60);

        throw ValidationException::withMessages($gagalLogin);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }

    private function redirectByRole(User $user)
    {
        return match ($user->role) {
            'admin'                    => redirect()->route('admin.dashboard'),
            'mitra_manager', 'mitra_staff' => redirect()->route('mitra.dashboard'),
            default                    => redirect('/'),
        };
    }
}
