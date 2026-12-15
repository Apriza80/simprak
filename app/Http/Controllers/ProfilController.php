<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProfilController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $emailRules = ['nullable', 'email', 'max:255'];
        if ($user && Schema::hasColumn('users', 'email')) {
            $emailRules[] = Rule::unique('users', 'email')->ignore($user->id);
        }

        $validated = $request->validate([
            'no_whatsapp' => ['nullable', 'string', 'max:30'],
            'no_wa' => ['nullable', 'string', 'max:30'],
            'email' => $emailRules,
            'foto_profil' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $updateData = [];

        if ($request->hasAny(['no_whatsapp', 'no_wa']) && Schema::hasColumn('users', 'no_hp')) {
            $noHpBaru = $validated['no_whatsapp'] ?? $validated['no_wa'] ?? null;
            $updateData['no_hp'] = $noHpBaru !== null ? trim($noHpBaru) : null;
        }

        if ($request->filled('email') && Schema::hasColumn('users', 'email')) {
            $updateData['email'] = trim($validated['email']);
        }

        if ($request->hasFile('foto_profil') && Schema::hasColumn('users', 'foto_profil')) {
            if (!empty($user->foto_profil) && Storage::disk('public')->exists($user->foto_profil)) {
                Storage::disk('public')->delete($user->foto_profil);
            }
            $updateData['foto_profil'] = $request->file('foto_profil')->store('avatars', 'public');
        }

        if (!empty($updateData)) {
            $user->update($updateData);
        }

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = Auth::user();

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Password saat ini tidak sesuai.']);
        }

        $updateData = [
            'password' => Hash::make($request->new_password),
        ];

        if (Schema::hasColumn('users', 'is_password_changed')) {
            $updateData['is_password_changed'] = true;
        }

        $user->update($updateData);
        $request->session()->forget('show_password_warning');

        return back()->with('success', 'Password berhasil diperbarui.');
    }
}