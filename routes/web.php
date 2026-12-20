<?php

use App\Http\Controllers\Aslab\AslabController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Laboran\JadwalImportController;
use App\Http\Controllers\Laboran\LaboranController;
use App\Http\Controllers\Mahasiswa\MahasiswaController;
use App\Http\Controllers\ProfilController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;

// Halaman Autentikasi (Login & Logout)
Route::get('/', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Halaman Khusus Role Laboran
Route::middleware(['auth', 'role:laboran'])->prefix('laboran')->group(function () {
    Route::get('/', [LaboranController::class, 'index'])->name('laboran.dashboard');

    Route::get('/jadwal', [LaboranController::class, 'jadwal'])->name('laboran.jadwal');
    Route::post('/jadwal/import', [JadwalImportController::class, 'store'])->name('laboran.jadwal.import');
    Route::post('/jadwal/simpan', [LaboranController::class, 'simpanJadwalManual'])->name('laboran.jadwal.simpan');

    Route::get('/jadwal/detail', function (Request $request) {
        $kelompok = \App\Models\Kelompok::with(['praktikum.sesiPraktikums', 'aslab', 'anggota'])
            ->when($request->query('kelompok_id'), fn ($q, $id) => $q->where('id', $id))
            ->first();

        return view('laboran.jadwal-detail', compact('kelompok'));
    })->name('laboran.jadwal.detail');

    Route::get('/jadwal/tambah', function () {
        $aslabs = \App\Models\User::where('role', 'aslab')->orderBy('name')->get();
        return view('laboran.jadwal-tambah', compact('aslabs'));
    })->name('laboran.jadwal.tambah');

    Route::get('/jadwal/{kelompok}/edit', function (\App\Models\Kelompok $kelompok) {
        $kelompok->load(['praktikum.sesiPraktikums', 'aslab', 'anggota']);
        $aslabs = \App\Models\User::where('role', 'aslab')->orderBy('name')->get();

        return view('laboran.jadwal-edit', compact('kelompok', 'aslabs'));
    })->name('laboran.jadwal.edit');

    Route::patch('/akun/{user}/toggle-status', function (\App\Models\User $user) {
        if (auth()->id() === $user->id) {
            return redirect('/laboran/akun')->with('error', 'Akun yang sedang digunakan tidak dapat dinonaktifkan.');
        }

        $statusBaru = !($user->is_active ?? true);
        $user->update(['is_active' => $statusBaru]);

        $pesan = $statusBaru
            ? "Akun {$user->name} berhasil diaktifkan kembali."
            : "Akun {$user->name} berhasil dinonaktifkan dan tidak dapat login.";

        return redirect('/laboran/akun')->with('success', $pesan);
    })->name('laboran.akun.toggle');

    Route::put('/akun/{user}', function (Request $request, \App\Models\User $user) {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nim_nip' => ['required', 'string', 'max:100', \Illuminate\Validation\Rule::unique('users', 'nim_nip')->ignore($user->id)],
            'role' => ['required', 'in:laboran,dosen,aslab,mahasiswa'],
            'no_hp' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
        ]);

        $updateData = [
            'name' => trim($validated['name']),
            'nim_nip' => trim($validated['nim_nip']),
            'role' => $validated['role'],
            'no_hp' => isset($validated['no_hp']) && trim($validated['no_hp']) !== '' ? trim($validated['no_hp']) : null,
        ];

        if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'email')) {
            $updateData['email'] = isset($validated['email']) && trim($validated['email']) !== '' ? trim($validated['email']) : null;
        }

        $user->update($updateData);

        return redirect('/laboran/akun')->with('success', 'Data akun berhasil diperbarui.');
    })->name('laboran.akun.update');

    Route::delete('/akun/{user}', function (\App\Models\User $user) {
        if (auth()->id() === $user->id) {
            return redirect('/laboran/akun')->with('error', 'Akun yang sedang digunakan tidak dapat dihapus.');
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($user) {
            if (\Illuminate\Support\Facades\Schema::hasColumn('kelompoks', 'aslab_id')) {
                \App\Models\Kelompok::where('aslab_id', $user->id)->update(['aslab_id' => null]);
            }

            if (method_exists($user, 'kelompoks')) {
                $user->kelompoks()->detach();
            }

            $user->delete();
        });

        return redirect('/laboran/akun')->with('success', 'Akun pengguna berhasil dihapus.');
    })->name('laboran.akun.hapus');

    Route::delete('/jadwal/{kelompok}', function (\App\Models\Kelompok $kelompok) {
        \Illuminate\Support\Facades\DB::transaction(function () use ($kelompok) {
            $praktikum = $kelompok->praktikum;

            if (method_exists($kelompok, 'anggota')) {
                $kelompok->anggota()->detach();
            }

            $kelompok->delete();

            if ($praktikum && $praktikum->kelompoks()->count() === 0) {
                if (method_exists($praktikum, 'sesiPraktikums')) {
                    $praktikum->sesiPraktikums()->delete();
                }
                $praktikum->delete();
            }
        });

        return redirect('/laboran/jadwal')->with('success', 'Jadwal kelompok berhasil dihapus.');
    })->name('laboran.jadwal.hapus');

    Route::put('/jadwal/{kelompok}', function (Request $request, \App\Models\Kelompok $kelompok) {
        $validated = $request->validate([
            'nama_praktikum' => ['required', 'string', 'max:255'],
            'kelas' => ['required', 'string', 'max:100'],
            'nama_kelompok' => ['required', 'string', 'max:100'],
            'nama_lab' => ['required', 'string', 'max:255'],
            'dosen_pengampu' => ['required', 'string', 'max:255'],
            'nama_aslab' => ['required', 'string', 'max:255'],
            'no_wa_aslab' => ['required', 'string', 'max:50'],
            'pertemuan_1' => ['required', 'string', 'max:255'],
            'pertemuan_2' => ['required', 'string', 'max:255'],
            'revisi_deadline' => ['required', 'date'],
            'final_deadline' => ['required', 'date'],
            'daftar_praktikan' => ['required', 'string'],
        ]);

        \Illuminate\Support\Facades\DB::transaction(function () use ($validated, $kelompok) {
            $praktikum = $kelompok->praktikum;
            if ($praktikum) {
                $updatePraktikum = [
                    'nama_praktikum' => trim($validated['nama_praktikum']),
                    'nama_lab' => trim($validated['nama_lab']),
                ];
                if (\Illuminate\Support\Facades\Schema::hasColumn('praktikums', 'dosen_pengampu')) {
                    $updatePraktikum['dosen_pengampu'] = trim($validated['dosen_pengampu']);
                }
                $praktikum->update($updatePraktikum);

                $sesiPertama = $praktikum->sesiPraktikums()->orderBy('nomor_sesi')->first();
                if ($sesiPertama) {
                    $sesiPertama->update([
                        'revisi_deadline' => $validated['revisi_deadline'],
                        'final_deadline' => $validated['final_deadline'],
                    ]);
                }
            }

            $normalisasiWa = function (?string $rawWa): string {
                $digits = preg_replace('/[^0-9]/', '', (string) $rawWa) ?? '';
                if ($digits === '') {
                    return '';
                }
                if (str_starts_with($digits, '62')) {
                    return '0' . substr($digits, 2);
                }
                if (str_starts_with($digits, '8')) {
                    return '0' . $digits;
                }
                return $digits;
            };

            $normalisasiNama = function (string $s): string {
                $s = mb_strtolower(trim($s));
                $s = preg_replace('/[^a-z0-9\s]/u', ' ', $s) ?? $s;
                return trim(preg_replace('/\s+/u', ' ', $s) ?? $s);
            };

            $namaAslabInput = trim($validated['nama_aslab']);
            $waAslabInput = trim($validated['no_wa_aslab']);
            $waNormal = $normalisasiWa($waAslabInput);
            $targetNama = $normalisasiNama($namaAslabInput);
            $targetTokens = array_values(array_filter(
                explode(' ', $targetNama),
                fn ($t) => mb_strlen($t) >= 2
            ));

            $aslabs = \App\Models\User::where('role', 'aslab')->get();

            // 1. Cari akun Aslab berdasarkan nomor WA
            $aslabCocok = $waNormal !== ''
                ? $aslabs->first(fn ($u) => $normalisasiWa((string) $u->no_hp) === $waNormal)
                : null;

            // 2. Jika belum ketemu, cari berdasarkan nama persis atau minimal 2 kata cocok
            if (!$aslabCocok && $targetNama !== '') {
                $aslabCocok = $aslabs->first(fn ($u) => $normalisasiNama((string) $u->name) === $targetNama);

                if (!$aslabCocok && count($targetTokens) >= 2) {
                    $kandidatToken = $aslabs->filter(function ($u) use ($targetTokens, $normalisasiNama) {
                        $dbTokens = array_values(array_filter(
                            explode(' ', $normalisasiNama((string) $u->name)),
                            fn ($t) => mb_strlen($t) >= 2
                        ));
                        return count(array_intersect($targetTokens, $dbTokens)) >= 2;
                    });

                    if ($kandidatToken->count() === 1) {
                        $aslabCocok = $kandidatToken->first();
                    }
                }
            }

            // 3. Fallback ke akun Aslab yang sebelumnya sudah tertaut pada kelompok ini
            if (!$aslabCocok && $kelompok->aslab_id) {
                $aslabCocok = $aslabs->firstWhere('id', $kelompok->aslab_id);
            }

            // 4. Sinkronkan nama & no_hp pada akun User Aslab agar terupdate di Kelola Akun & Mahasiswa
            if ($aslabCocok) {
                $updateUserAslab = [];
                if ($namaAslabInput !== '' && $aslabCocok->name !== $namaAslabInput) {
                    $updateUserAslab['name'] = $namaAslabInput;
                }
                if ($waAslabInput !== '' && $aslabCocok->no_hp !== $waAslabInput) {
                    $updateUserAslab['no_hp'] = $waAslabInput;
                }
                if (!empty($updateUserAslab)) {
                    $aslabCocok->update($updateUserAslab);
                }
            }

            $jadwalGabung = trim($validated['pertemuan_1']) . ' | ' . trim($validated['pertemuan_2']);

            $updateKelompok = [
                'nama_kelompok' => trim($validated['nama_kelompok']),
                'jadwal' => $jadwalGabung,
                'aslab_id' => $aslabCocok?->id,
            ];
            if (\Illuminate\Support\Facades\Schema::hasColumn('kelompoks', 'kelas')) {
                $updateKelompok['kelas'] = trim($validated['kelas']);
            }
            if (\Illuminate\Support\Facades\Schema::hasColumn('kelompoks', 'dosen_pengampu')) {
                $updateKelompok['dosen_pengampu'] = trim($validated['dosen_pengampu']);
            }

            $kelompok->update($updateKelompok);

            $lines = preg_split('/\r\n|\r|\n/', $validated['daftar_praktikan']) ?: [];
            $mhsIds = [];
            foreach ($lines as $line) {
                if (preg_match('/^(\d{6,20})\s*[-–—:|]\s*(.+)$/u', trim($line), $m)) {
                    $nim = trim($m[1]);
                    $nama = trim($m[2]);
                    $mhs = \App\Models\User::firstOrCreate(
                        ['nim_nip' => $nim],
                        [
                            'name' => $nama,
                            'role' => 'mahasiswa',
                            'is_password_changed' => false,
                            'password' => Hash::make($nim),
                        ]
                    );
                    $mhsIds[] = $mhs->id;
                }
            }

            if (!empty($mhsIds)) {
                $kelompok->anggota()->sync($mhsIds);
            }
        });

        return redirect('/laboran/jadwal')->with('success', 'Data jadwal & kelompok berhasil diperbarui.');
    })->name('laboran.jadwal.update');

    Route::get('/kinerja-aslab', function () {
        $aslabs = \App\Models\User::where('role', 'aslab')
            ->withCount('kelompokAslab')
            ->with(['kelompokAslab.praktikum', 'kelompokAslab.anggota'])
            ->get();
        return view('laboran.kinerja-aslab', compact('aslabs'));
    })->name('laboran.kinerja-aslab');

    Route::get('/kinerja-aslab/detail', function (Request $request) {
        $aslabId = $request->query('aslab_id');

        $aslab = \App\Models\User::where('role', 'aslab')
            ->when($aslabId, fn ($q) => $q->where('id', $aslabId))
            ->with(['kelompokAslab.praktikum', 'kelompokAslab.anggota'])
            ->first();

        $kelompokIds = $aslab?->kelompokAslab?->pluck('id') ?? collect();

        $laporans = \App\Models\PengumpulanLaporan::with(['komentars'])
            ->whereIn('kelompok_id', $kelompokIds)
            ->latest('uploaded_at')
            ->get();

        return view('laboran.kinerja-aslab-detail', compact('aslab', 'laporans'));
    })->name('laboran.kinerja-aslab.detail');

    Route::get('/pindah', [LaboranController::class, 'pindahKelompok'])->name('laboran.pindah');
    Route::post('/pindah/{pindah}', [LaboranController::class, 'prosesPindah'])->name('laboran.pindah.proses');

    Route::get('/masukan', [LaboranController::class, 'kritikSaran'])->name('laboran.masukan');
    Route::post('/masukan/{kritik}', [LaboranController::class, 'updateStatusKritik'])->name('laboran.masukan.status');

    Route::get('/akun', [LaboranController::class, 'akun'])->name('laboran.akun');
    Route::get('/akun/tambah', function () {
        return view('laboran.akun-tambah');
    })->name('laboran.akun.tambah');
    Route::post('/akun/simpan', [LaboranController::class, 'simpanAkun'])->name('laboran.akun.simpan');
    Route::post('/akun/{user}/reset', [LaboranController::class, 'resetPasswordAkun'])->name('laboran.akun.reset');

    Route::get('/modul', [LaboranController::class, 'modul'])->name('laboran.modul');
    Route::get('/modul/tambah', function () {
        $sesis = \App\Models\SesiPraktikum::with('praktikum')->get();
        return view('laboran.modul-tambah', compact('sesis'));
    })->name('laboran.modul.tambah');
    Route::post('/modul/simpan', [LaboranController::class, 'uploadModul'])->name('laboran.modul.simpan');
    Route::post('/modul/{sesi}/hapus', [LaboranController::class, 'hapusModul'])->name('laboran.modul.hapus');
});

// Halaman Khusus Role Mahasiswa
Route::middleware(['auth', 'role:mahasiswa'])->prefix('mahasiswa')->group(function () {
    Route::get('/', [MahasiswaController::class, 'index'])->name('mahasiswa.dashboard');

    Route::get('/praktikum', [MahasiswaController::class, 'praktikum'])->name('mahasiswa.praktikum');

    Route::get('/praktikum/detail', function (Request $request) {
        $user = Auth::user();
        $sesiId = $request->query('sesi_id');
        $praktikumId = $request->query('praktikum_id');
        $kelompokId = $request->query('kelompok_id');

        $kelompoks = $user
            ? $user->kelompoks()->with(['praktikum.sesiPraktikums', 'aslab', 'anggota'])->get()
            : collect();

        $kelompok = $kelompokId
            ? $kelompoks->firstWhere('id', (int) $kelompokId)
            : ($praktikumId
                ? $kelompoks->firstWhere('praktikum_id', (int) $praktikumId)
                : $kelompoks->first());

        $sesi = \App\Models\SesiPraktikum::with('praktikum.sesiPraktikums')
            ->when($sesiId, fn ($q) => $q->where('id', (int) $sesiId))
            ->when(!$sesiId && $praktikumId, fn ($q) => $q->where('praktikum_id', (int) $praktikumId))
            ->when(!$sesiId && !$praktikumId && $kelompok, fn ($q) => $q->where('praktikum_id', $kelompok->praktikum_id))
            ->first()
            ?? $kelompok?->praktikum?->sesiPraktikums?->sortBy('nomor_sesi')->first();

        if (!$kelompok && $sesi) {
            $kelompok = $kelompoks->firstWhere('praktikum_id', $sesi->praktikum_id);
        }

        $praktikum = $kelompok?->praktikum ?? $sesi?->praktikum;
        $anggota = $kelompok?->anggota ?? collect();

        $laporans = ($user && $sesi)
            ? \App\Models\PengumpulanLaporan::with('komentars.aslab')
                ->where('mahasiswa_id', $user->id)
                ->where('sesi_praktikum_id', $sesi->id)
                ->orderBy('id')
                ->get()
            : collect();

        return view('mahasiswa.praktikum-detail', compact('sesi', 'kelompok', 'praktikum', 'anggota', 'laporans'));
    })->name('mahasiswa.praktikum.detail');

    Route::get('/penilaian', function (Request $request) {
        $user = Auth::user();
        $praktikumId = $request->query('praktikum_id');
        $kelompokId = $request->query('kelompok_id');
        $sesiId = $request->query('sesi_id');

        $kelompoks = $user
            ? $user->kelompoks()->with(['praktikum.sesiPraktikums', 'aslab', 'anggota'])->get()
            : collect();

        $selectedPraktikum = $praktikumId
            ? $kelompoks->pluck('praktikum')->filter()->firstWhere('id', (int) $praktikumId)
            : null;

        $kelompokOptions = $selectedPraktikum
            ? $kelompoks->where('praktikum_id', $selectedPraktikum->id)->values()
            : $kelompoks->values();

        $selectedKelompok = $kelompokId
            ? $kelompokOptions->firstWhere('id', (int) $kelompokId)
            : ($selectedPraktikum ? $kelompokOptions->first() : null);

        $sesiOptions = $selectedPraktikum
            ? ($selectedPraktikum->sesiPraktikums ?? collect())->sortBy('nomor_sesi')->values()
            : $kelompoks->flatMap(fn ($k) => $k->praktikum?->sesiPraktikums ?? collect())
                ->sortBy('nomor_sesi')
                ->unique('nomor_sesi')
                ->values();

        $selectedSesi = $sesiId
            ? $sesiOptions->firstWhere('id', (int) $sesiId)
            : null;

        $targetKelompoks = $kelompoks
            ->when($selectedPraktikum, fn ($col) => $col->where('praktikum_id', $selectedPraktikum->id))
            ->when($selectedKelompok, fn ($col) => $col->where('id', $selectedKelompok->id))
            ->values();

        $targetSesiIds = $targetKelompoks
            ->flatMap(fn ($k) => $k->praktikum?->sesiPraktikums ?? collect())
            ->when($selectedSesi, fn ($col) => $col->where('nomor_sesi', (int) $selectedSesi->nomor_sesi))
            ->pluck('id')
            ->unique()
            ->values();

        $laporansBySesi = ($user && $targetSesiIds->isNotEmpty())
            ? \App\Models\PengumpulanLaporan::with('komentars.aslab')
                ->where('mahasiswa_id', $user->id)
                ->whereIn('sesi_praktikum_id', $targetSesiIds)
                ->orderBy('id')
                ->get()
                ->groupBy('sesi_praktikum_id')
                ->map(fn ($items) => $items->keyBy(fn ($row) => strtolower((string) $row->tahap)))
            : collect();

        $laporans = $selectedSesi
            ? ($laporansBySesi->get($selectedSesi->id) ?? collect())
            : collect();

        return view('mahasiswa.penilaian', compact(
            'kelompoks',
            'kelompokOptions',
            'sesiOptions',
            'selectedPraktikum',
            'selectedKelompok',
            'selectedSesi',
            'targetKelompoks',
            'laporansBySesi',
            'laporans'
        ));
    })->name('mahasiswa.penilaian');

    Route::get('/penilaian/tahap', function (Request $request) {
        $user = Auth::user();
        $tahap = strtolower((string) $request->query('tahap', 'acc'));
        if (!in_array($tahap, ['acc', 'revisi', 'final'], true)) {
            $tahap = 'acc';
        }

        $praktikumId = $request->query('praktikum_id');
        $kelompokId = $request->query('kelompok_id');
        $sesiId = $request->query('sesi_id');

        $kelompoks = $user
            ? $user->kelompoks()->with(['praktikum.sesiPraktikums', 'aslab', 'anggota'])->get()
            : collect();

        $kelompok = $kelompokId
            ? $kelompoks->firstWhere('id', (int) $kelompokId)
            : ($praktikumId
                ? $kelompoks->firstWhere('praktikum_id', (int) $praktikumId)
                : $kelompoks->first());

        $praktikum = $kelompok?->praktikum;
        $sesiList = ($praktikum?->sesiPraktikums ?? collect())->sortBy('nomor_sesi')->values();
        $sesi = $sesiId
            ? $sesiList->firstWhere('id', (int) $sesiId)
            : $sesiList->first();

        $laporans = ($user && $sesi)
            ? \App\Models\PengumpulanLaporan::with('komentars.aslab')
                ->where('mahasiswa_id', $user->id)
                ->where('sesi_praktikum_id', $sesi->id)
                ->where('tahap', $tahap)
                ->orderBy('id')
                ->get()
            : collect();

        return view('mahasiswa.penilaian-tahap', compact(
            'tahap',
            'kelompoks',
            'kelompok',
            'praktikum',
            'sesiList',
            'sesi',
            'laporans'
        ));
    })->name('mahasiswa.penilaian.tahap');

    Route::post('/praktikum/upload-laporan', [MahasiswaController::class, 'uploadLaporan'])->name('mahasiswa.praktikum.upload');

    Route::get('/pindah', [MahasiswaController::class, 'pindahKelompok'])->name('mahasiswa.pindah');
    Route::post('/pindah/ajukan', [MahasiswaController::class, 'ajukanPindah'])->name('mahasiswa.pindah.ajukan');

    Route::get('/masukan', [MahasiswaController::class, 'kritikSaran'])->name('mahasiswa.masukan');
    Route::post('/masukan/kirim', [MahasiswaController::class, 'kirimKritikSaran'])->name('mahasiswa.masukan.kirim');

    Route::get('/profil', function () {
        return view('mahasiswa.profil');
    })->name('mahasiswa.profil');

    Route::post('/profil/update', [ProfilController::class, 'update'])->name('mahasiswa.profil.update');

    Route::post('/profil/update-demo', function (Request $request) {
        return back()->with('success', 'Profil dan foto mahasiswa berhasil diperbarui.');
    });
});

// Halaman Khusus Role Aslab
Route::middleware(['auth', 'role:aslab'])->prefix('aslab')->group(function () {
    Route::get('/', [AslabController::class, 'index'])->name('aslab.dashboard');

    Route::get('/kelompok', [AslabController::class, 'kelompokBinaan'])->name('aslab.kelompok');

    Route::get('/penilaian', [AslabController::class, 'penilaian'])->name('aslab.penilaian');
    Route::get('/penilaian/detail', [AslabController::class, 'detailPenilaian'])->name('aslab.penilaian.detail');
    Route::post('/penilaian/komentar', [AslabController::class, 'simpanKomentar'])->name('aslab.penilaian.komentar');
    Route::post('/penilaian/komentar/resolve', [AslabController::class, 'toggleKomentar'])->name('aslab.penilaian.komentar.resolve');
    Route::post('/penilaian/deadline', [AslabController::class, 'simpanDeadline'])->name('aslab.penilaian.deadline');
    Route::post('/penilaian/status', [AslabController::class, 'ubahStatusLaporan'])->name('aslab.penilaian.status');
    Route::post('/penilaian/buka-akses', [AslabController::class, 'bukaAksesUpload'])->name('aslab.penilaian.buka-akses');
    Route::patch('/penilaian/komentar/{komentar}', [AslabController::class, 'updateKomentar'])
        ->name('aslab.penilaian.komentar.update');
    Route::delete('/penilaian/komentar/{komentar}', [AslabController::class, 'hapusKomentar'])
        ->name('aslab.penilaian.komentar.hapus');

    Route::get('/pindah', [AslabController::class, 'pindahKelompok'])->name('aslab.pindah');
    Route::post('/pindah/respon', [AslabController::class, 'responPindahKelompok'])->name('aslab.pindah.respon');

    Route::get('/masukan', [AslabController::class, 'kritikSaran'])->name('aslab.masukan');
    Route::post('/masukan/balas', [AslabController::class, 'balasKritikSaran'])->name('aslab.masukan.balas');

    Route::get('/profil', function () {
        return view('aslab.profil');
    })->name('aslab.profil');

    Route::post('/profil/update', [ProfilController::class, 'update'])->name('aslab.profil.update');

    Route::post('/profil/update-demo', function (Request $request) {
        return back()->with('success', 'Profil Aslab berhasil diperbarui.');
    });
});

// Halaman Profil Umum (Semua Role)
Route::middleware('auth')->group(function () {
    Route::get('/profil', function () {
        $role = Auth::user()?->role;

        if ($role === 'mahasiswa') {
            return redirect()->route('mahasiswa.profil');
        }

        if ($role === 'aslab') {
            return redirect()->route('aslab.profil');
        }

        return view('profil');
    })->name('profil');

    Route::post('/profil/update', [ProfilController::class, 'update'])->name('profil.update');
    Route::post('/profil/password', [ProfilController::class, 'updatePassword'])->name('profil.password');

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