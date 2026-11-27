<?php

use App\Http\Controllers\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;

// Halaman Autentikasi (Login & Logout)
Route::get('/', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Halaman Khusus Role Laboran
Route::middleware('auth')->prefix('laboran')->group(function () {
    Route::get('/', function () {
        return view('laboran.dashboard');
    });

    Route::get('/jadwal', function () {
        return view('laboran.jadwal');
    });

    Route::get('/jadwal/detail', function () {
        return view('laboran.jadwal-detail');
    });

    Route::get('/jadwal/tambah', function () {
        return view('laboran.jadwal-tambah');
    });

    Route::post('/jadwal/simpan-demo', function () {
        return redirect('/laboran/jadwal')->with('success', 'Jadwal baru berhasil disimpan!');
    });

    Route::get('/kinerja-aslab', function () {
        return view('laboran.kinerja-aslab');
    });

    Route::get('/kinerja-aslab/detail', function () {
        return view('laboran.kinerja-aslab-detail');
    });

    Route::get('/pindah', function () {
        return view('laboran.pindah');
    });

    Route::get('/masukan', function () {
        return view('laboran.masukan');
    });

    Route::get('/akun', function () {
        return view('laboran.akun');
    });

    Route::get('/akun/tambah', function () {
        return view('laboran.akun-tambah');
    });

    Route::post('/akun/simpan-demo', function () {
        return redirect('/laboran/akun')->with('success', 'Akun pengguna baru berhasil ditambahkan!');
    });

    Route::post('/akun/reset-demo', function (Request $request) {
        return back()->with('success', 'Password ' . $request->nama . ' berhasil direset kembali ke NIP/NIM (' . $request->identitas . ').');
    });

    Route::post('/akun/toggle-status-demo', function (Request $request) {
        return back()->with('success', 'Akun ' . $request->nama . ' berhasil ' . $request->status_baru . '.');
    });

    Route::get('/modul', function () {
        return view('laboran.modul');
    });

    Route::get('/modul/tambah', function () {
        return view('laboran.modul-tambah');
    });

    Route::post('/modul/simpan-demo', function () {
        return redirect('/laboran/modul')->with('success', 'File modul praktikum berhasil diunggah!');
    });

    Route::post('/modul/hapus-demo', function (Request $request) {
        return back()->with('success', 'Modul "' . $request->judul . '" berhasil dihapus.');
    });
});

// Halaman Khusus Role Mahasiswa
Route::middleware('auth')->prefix('mahasiswa')->group(function () {
    Route::get('/', function () {
        return view('mahasiswa.dashboard');
    });

    Route::get('/praktikum', function () {
        return view('mahasiswa.praktikum');
    });

    Route::post('/praktikum/upload-laporan-demo', function (Request $request) {
        $jenis = $request->jenis_laporan === 'akhir' ? 'Laporan Akhir' : 'Laporan Sementara';
        return back()->with('success', $jenis . ' untuk ' . $request->mata_praktikum . ' berhasil diunggah!');
    });

    Route::get('/pindah', function () {
        return view('mahasiswa.pindah');
    });

    Route::post('/pindah/ajukan-demo', function () {
        return back()->with('success', 'Pengajuan pindah kelompok berhasil dikirim dan menunggu persetujuan Laboran.');
    });

    Route::get('/masukan', function () {
        return view('mahasiswa.masukan');
    });

    Route::post('/masukan/kirim-demo', function () {
        return back()->with('success', 'Terima kasih! Kritik & saran serta penilaian kinerja Aslab telah terkirim.');
    });
});

// Halaman Profil Umum (Semua Role)
Route::middleware('auth')->group(function () {
    Route::get('/profil', function () {
        return view('profil');
    });

    Route::post('/profil/update-demo', function () {
        return back()->with('success', 'Foto & informasi profil berhasil diperbarui!');
    });

    Route::post('/profil/password-demo', function (Request $request) {
        $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:8|confirmed',
        ]);

        $user = Auth::user();
        if ($user) {
            if (!Hash::check($request->current_password, $user->password)) {
                return back()->withErrors([
                    'current_password' => 'Password saat ini tidak sesuai.',
                ]);
            }

            $user->password = Hash::make($request->new_password);
            $user->is_password_changed = true;
            $user->save();
        }

        $request->session()->forget('show_password_warning');

        return back()->with('success', 'Password akun berhasil diubah!');
    });

    Route::post('/profil/password-awal-demo', function (Request $request) {
        $request->validate([
            'new_password' => 'required|string|min:8|confirmed',
        ]);

        $user = Auth::user();
        if ($user) {
            $user->password = Hash::make($request->new_password);
            $user->is_password_changed = true;
            $user->save();
        }

        $request->session()->forget('show_password_warning');

        return back()->with('success', 'Password baru berhasil disimpan! Akun Anda sekarang aman.');
    });
});