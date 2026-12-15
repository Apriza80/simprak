<?php

namespace App\Http\Controllers\Laboran;

use App\Http\Controllers\Controller;
use App\Models\Kelompok;
use App\Models\KritikSaran;
use App\Models\PindahKelompok;
use App\Models\Praktikum;
use App\Models\SesiPraktikum;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class LaboranController extends Controller
{
    public function index(): View
    {
        $totalPraktikum = Praktikum::count();
        $totalKelompok = Kelompok::count();
        $totalMahasiswa = User::where('role', 'mahasiswa')->count();
        $totalAslab = User::where('role', 'aslab')->count();
        $menungguPindah = PindahKelompok::where('status', 'menunggu')->count();
        $kritikBaru = KritikSaran::where('status', 'diterima')->count();

        $praktikums = Praktikum::with(['sesiPraktikums', 'kelompoks.aslab', 'kelompoks.anggota'])
            ->latest()
            ->get();

        return view('laboran.dashboard', compact(
            'totalPraktikum',
            'totalKelompok',
            'totalMahasiswa',
            'totalAslab',
            'menungguPindah',
            'kritikBaru',
            'praktikums'
        ));
    }

    public function jadwal(): View
    {
        $praktikums = Praktikum::with(['sesiPraktikums', 'kelompoks.aslab', 'kelompoks.anggota'])
            ->latest()
            ->get();

        $aslabs = User::where('role', 'aslab')->orderBy('name')->get();

        return view('laboran.jadwal', compact('praktikums', 'aslabs'));
    }

    public function simpanJadwalManual(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_praktikum' => ['required', 'string', 'max:255'],
            'kelas' => ['nullable', 'string', 'max:100'],
            'nama_kelompok' => ['required', 'string', 'max:100'],
            'nama_lab' => ['required', 'string', 'max:255'],
            'tahun_ajaran' => ['nullable', 'string', 'max:100'],
            'dosen_pengampu' => ['nullable', 'string', 'max:255'],
            'nama_aslab' => ['nullable', 'string', 'max:255'],
            'no_wa_aslab' => ['nullable', 'string', 'max:30'],
            'pertemuan_1' => ['nullable', 'string', 'max:150'],
            'pertemuan_2' => ['nullable', 'string', 'max:150'],
            'revisi_deadline' => ['nullable', 'date'],
            'final_deadline' => ['nullable', 'date'],
            'daftar_praktikan' => ['nullable', 'string'],
        ]);

        $aslabBelumTerdaftar = null;

        DB::transaction(function () use ($validated, &$aslabBelumTerdaftar) {
            $tahunAjaran = !empty($validated['tahun_ajaran'])
                ? $validated['tahun_ajaran']
                : (!empty($validated['kelas']) ? 'Kelas ' . $validated['kelas'] : 'Ganjil 2026/2027');

            $praktikum = Praktikum::firstOrCreate(
                [
                    'nama_praktikum' => $validated['nama_praktikum'],
                    'tahun_ajaran' => $tahunAjaran,
                ],
                [
                    'nama_lab' => $validated['nama_lab'],
                    'dosen_pengampu' => $validated['dosen_pengampu'] ?? null,
                    'is_pindah_kelompok_open' => true,
                ]
            );

            if (!empty($validated['dosen_pengampu'])) {
                $praktikum->update(['dosen_pengampu' => $validated['dosen_pengampu']]);
            }

            SesiPraktikum::updateOrCreate(
                [
                    'praktikum_id' => $praktikum->id,
                    'nomor_sesi' => 1,
                ],
                [
                    'judul_sesi' => 'Sesi 1',
                    'revisi_deadline' => $validated['revisi_deadline'] ?? null,
                    'final_deadline' => $validated['final_deadline'] ?? null,
                    'is_open' => true,
                ]
            );

            $aslabId = null;
            $namaAslab = trim((string) ($validated['nama_aslab'] ?? ''));

            if ($namaAslab !== '') {
                $aslab = $this->cariAkunAslab($namaAslab);
                if ($aslab) {
                    $aslabId = $aslab->id;
                    if (!empty($validated['no_wa_aslab']) && empty($aslab->no_hp)) {
                        $aslab->update(['no_hp' => $validated['no_wa_aslab']]);
                    }
                } else {
                    $aslabBelumTerdaftar = $namaAslab;
                }
            }

            $jadwalGabungan = collect([$validated['pertemuan_1'] ?? null, $validated['pertemuan_2'] ?? null])
                ->filter()
                ->implode(' | ');

            $kelompok = Kelompok::updateOrCreate(
                [
                    'praktikum_id' => $praktikum->id,
                    'nama_kelompok' => $validated['nama_kelompok'],
                ],
                [
                    'jadwal' => $jadwalGabungan !== '' ? $jadwalGabungan : null,
                    'aslab_id' => $aslabId,
                ]
            );

            if (!empty($validated['daftar_praktikan'])) {
                $barisList = preg_split('/\r\n|\r|\n/', trim($validated['daftar_praktikan']));
                $anggotaIds = [];

                foreach ($barisList as $baris) {
                    $baris = trim($baris);
                    if ($baris === '') {
                        continue;
                    }

                    $parts = preg_split('/\s*-\s*/', $baris, 2);
                    $nim = trim($parts[0] ?? '');
                    $nama = trim($parts[1] ?? ("Mahasiswa {$nim}"));

                    if ($nim === '') {
                        continue;
                    }

                    $mhs = User::firstOrCreate(
                        ['nim_nip' => $nim],
                        [
                            'name' => $nama,
                            'role' => 'mahasiswa',
                            'is_password_changed' => false,
                            'password' => Hash::make($nim),
                        ]
                    );
                    $anggotaIds[] = $mhs->id;
                }

                if (!empty($anggotaIds)) {
                    $kelompok->anggota()->syncWithoutDetaching($anggotaIds);
                }
            }
        });

        $redirect = redirect('/laboran/jadwal')->with('success', 'Jadwal & kelompok berhasil disimpan ke database.');

        if ($aslabBelumTerdaftar) {
            $redirect->with(
                'warning',
                "Kelompok tetap disimpan, namun akun Aslab \"{$aslabBelumTerdaftar}\" belum terdaftar sehingga statusnya masih dalam pencocokan."
            );
        }

        return $redirect;
    }

    private function cariAkunAslab(string $namaAslab): ?User
    {
        $bersih = trim((string) preg_replace('/\s+/', ' ', $namaAslab));
        if ($bersih === '' || $bersih === '-') {
            return null;
        }

        $byNimOrNip = User::where('role', 'aslab')
            ->where('nim_nip', $bersih)
            ->first();

        if ($byNimOrNip) {
            return $byNimOrNip;
        }

        $exact = User::where('role', 'aslab')
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($bersih)])
            ->first();

        if ($exact) {
            return $exact;
        }

        $kandidat = User::where('role', 'aslab')
            ->where('name', 'like', '%' . $bersih . '%')
            ->get();

        return $kandidat->count() === 1 ? $kandidat->first() : null;
    }

    public function modul(): View
    {
        $sesis = SesiPraktikum::with('praktikum')
            ->orderByDesc('id')
            ->get();

        return view('laboran.modul', compact('sesis'));
    }

    public function uploadModul(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'sesi_praktikum_id' => ['nullable', 'exists:sesi_praktikums,id'],
            'mata_praktikum' => ['nullable', 'string', 'max:255'],
            'sesi' => ['nullable', 'string', 'max:100'],
            'judul' => ['nullable', 'string', 'max:255'],
            'file_modul' => ['required', 'file', 'mimes:pdf,doc,docx,zip', 'max:20480'],
        ]);

        $sesi = null;
        if (!empty($validated['sesi_praktikum_id'])) {
            $sesi = SesiPraktikum::findOrFail($validated['sesi_praktikum_id']);
        } else {
            $nomorSesi = str_contains((string) ($validated['sesi'] ?? ''), '4') ? 2 : 1;
            $praktikum = Praktikum::where('nama_praktikum', 'like', '%' . ($validated['mata_praktikum'] ?? '') . '%')->first();

            if ($praktikum) {
                $sesi = SesiPraktikum::firstOrCreate(
                    ['praktikum_id' => $praktikum->id, 'nomor_sesi' => $nomorSesi],
                    [
                        'judul_sesi' => $validated['judul'] ?? ("Sesi {$nomorSesi}"),
                        'is_open' => true,
                    ]
                );
            }
        }

        if (!$sesi) {
            return back()->withErrors(['file_modul' => 'Sesi praktikum tidak ditemukan di database.'])->withInput();
        }

        if ($sesi->file_modul && Storage::disk('public')->exists($sesi->file_modul)) {
            Storage::disk('public')->delete($sesi->file_modul);
        }

        $file = $request->file('file_modul');
        $namaAsli = $file->getClientOriginalName();
        $path = $file->storeAs('modul_praktikum', time() . '_' . $namaAsli, 'public');

        $updateData = ['file_modul' => $path];
        if (!empty($validated['judul'])) {
            $updateData['judul_sesi'] = $validated['judul'];
        }

        $sesi->update($updateData);

        return redirect('/laboran/modul')->with('success', 'File modul "' . $namaAsli . '" berhasil diunggah!');
    }

    public function hapusModul(SesiPraktikum $sesi): RedirectResponse
    {
        if ($sesi->file_modul && Storage::disk('public')->exists($sesi->file_modul)) {
            Storage::disk('public')->delete($sesi->file_modul);
        }

        $sesi->update(['file_modul' => null]);

        return back()->with('success', 'File modul pada ' . $sesi->judul_sesi . ' berhasil dihapus.');
    }

    public function akun(): View
    {
        $users = User::orderBy('role')->orderBy('name')->get();
        return view('laboran.akun', compact('users'));
    }

    public function simpanAkun(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nim_nip' => ['required', 'string', 'max:50', 'unique:users,nim_nip'],
            'name' => ['required', 'string', 'max:255'],
            'role' => ['required', 'in:laboran,aslab,mahasiswa'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'no_hp' => ['nullable', 'string', 'max:30'],
        ]);

        User::create([
            'nim_nip' => $validated['nim_nip'],
            'name' => $validated['name'],
            'role' => $validated['role'],
            'email' => $validated['email'] ?? null,
            'no_hp' => $validated['no_hp'] ?? null,
            'is_password_changed' => false,
            'password' => Hash::make($validated['nim_nip']),
        ]);

        return redirect('/laboran/akun')->with('success', 'Akun ' . $validated['name'] . ' berhasil ditambahkan (password awal = NIM/NIP).');
    }

    public function resetPasswordAkun(User $user): RedirectResponse
    {
        $user->update([
            'password' => Hash::make($user->nim_nip),
            'is_password_changed' => false,
        ]);

        return back()->with('success', 'Password ' . $user->name . ' berhasil direset kembali ke NIM/NIP (' . $user->nim_nip . ').');
    }

    public function pindahKelompok(): View
    {
        $pengajuans = PindahKelompok::with([
            'mahasiswa',
            'praktikum',
            'kelompokAsal',
            'kelompokTujuan',
        ])->latest()->get();

        return view('laboran.pindah', compact('pengajuans'));
    }

    public function prosesPindah(Request $request, PindahKelompok $pindah): RedirectResponse
    {
        $aksiInput = $request->input('aksi');
        $statusBaru = match ($aksiInput) {
            'setujui', 'disetujui' => 'disetujui',
            'tolak', 'ditolak' => 'ditolak',
            default => null,
        };

        if (!$statusBaru) {
            return back()->withErrors(['aksi' => 'Keputusan pindah kelompok tidak valid.']);
        }

        $request->validate([
            'catatan_laboran' => [$statusBaru === 'ditolak' ? 'required' : 'nullable', 'string', 'max:500'],
        ], [
            'catatan_laboran.required' => 'Catatan / alasan laboran wajib diisi jika permohonan ditolak.',
        ]);

        DB::transaction(function () use ($pindah, $statusBaru, $request) {
            $pindah->update([
                'status' => $statusBaru,
                'catatan_laboran' => $request->input('catatan_laboran'),
            ]);

            if ($statusBaru === 'disetujui') {
                $kelompokAsal = Kelompok::find($pindah->kelompok_asal_id);
                $kelompokTujuan = Kelompok::find($pindah->kelompok_tujuan_id);

                if ($kelompokAsal) {
                    $kelompokAsal->anggota()->detach($pindah->mahasiswa_id);
                }
                if ($kelompokTujuan) {
                    $kelompokTujuan->anggota()->syncWithoutDetaching([$pindah->mahasiswa_id]);
                }
            }
        });

        $pesan = $statusBaru === 'disetujui'
            ? 'Permohonan pindah kelompok disetujui dan anggota kelompok telah diperbarui.'
            : 'Permohonan pindah kelompok telah ditolak.';

        return back()->with('success', $pesan);
    }

    public function kritikSaran(): View
    {
        $masukanList = KritikSaran::with(['mahasiswa', 'praktikum'])
            ->latest()
            ->get();

        return view('laboran.masukan', compact('masukanList'));
    }

    public function updateStatusKritik(Request $request, KritikSaran $kritik): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['nullable', 'in:diterima,ditinjau,selesai'],
            'catatan_laboran' => ['nullable', 'string', 'max:500'],
            'foto_laboran' => ['nullable', 'image', 'max:5120'],
        ]);

        $data = [
            'status' => $validated['status'] ?? 'selesai',
        ];

        if (!empty($validated['catatan_laboran'])) {
            $data['catatan_laboran'] = $validated['catatan_laboran'];
        }

        if ($request->hasFile('foto_laboran')) {
            $data['foto_laboran'] = $request->file('foto_laboran')->store('bukti_laboran', 'public');
        }

        $kritik->update($data);

        return back()->with('success', 'Tindak lanjut kritik & saran berhasil disimpan.');
    }
}