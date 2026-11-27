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

        // Cek apakah input berupa email atau nim_nip
        $fieldType = filter_var($request->login_id, FILTER_VALIDATE_EMAIL) ? 'email' : 'nim_nip';

        $credentials = [
            $fieldType => $request->login_id,
            'password' => $request->password,
        ];

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            $request->session()->put('show_password_warning', true);

            $user = Auth::user();

            // Jika kolom is_active sudah ada dan bernilai false/0, tolak akses login
            if (Schema::hasColumn('users', 'is_active') && !$user->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'login_id' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi Laboran.',
                ])->onlyInput('login_id');
            }

            // Arahkan langsung sesuai role
            return match ($user->role) {
                'laboran'   => redirect('/laboran'),
                'aslab'     => redirect('/aslab'),
                'dosen'     => redirect('/dosen'),
                default     => redirect('/mahasiswa'),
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