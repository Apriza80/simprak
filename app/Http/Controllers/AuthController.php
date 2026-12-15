<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'login_id' => 'required|string',
            'password' => 'required|string',
        ]);

        $loginId = trim($request->login_id);
        $fieldType = filter_var($loginId, FILTER_VALIDATE_EMAIL) ? 'email' : 'nim_nip';

        $credentials = [
            $fieldType => $loginId,
            'password' => $request->password,
        ];

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $user = Auth::user();

            // Tolak login lebih awal jika kolom is_active ada dan bernilai nonaktif (0 / false)
            if (Schema::hasColumn('users', 'is_active') && (int) ($user->is_active ?? 1) === 0) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'login_id' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi Laboran.',
                ])->onlyInput('login_id');
            }

            $request->session()->regenerate();
            $request->session()->put('show_password_warning', true);

            return match ($user->role) {
                'laboran' => redirect()->intended('/laboran'),
                'dosen' => redirect()->intended('/dosen'),
                'aslab' => redirect()->intended('/aslab'),
                default => redirect()->intended('/mahasiswa'),
            };
        }

        return back()->withErrors([
            'login_id' => 'NIM/NIP, Email, atau Password salah.',
        ])->onlyInput('login_id');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}