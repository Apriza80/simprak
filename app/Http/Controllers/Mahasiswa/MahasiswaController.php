<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Kelompok;
use App\Models\KritikSaran;
use App\Models\PengumpulanLaporan;
use App\Models\PindahKelompok;
use App\Models\Praktikum;
use App\Models\SesiPraktikum;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class MahasiswaController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $kelompoks = $user->kelompoks()
            ->with(['praktikum.sesiPraktikums', 'aslab'])
            ->get();

        $riwayatLaporan = PengumpulanLaporan::with(['sesiPraktikum.praktikum', 'komentars.aslab'])
            ->where('mahasiswa_id', $user->id)
            ->latest('uploaded_at')
            ->get();

        return view('mahasiswa.dashboard', compact('user', 'kelompoks', 'riwayatLaporan'));
    }

    public function praktikum(Request $request): View
    {
        $user = Auth::user();

        $kelompoks = $user->kelompoks()
            ->with(['praktikum.sesiPraktikums', 'aslab', 'anggota'])
            ->get();

        $laporans = PengumpulanLaporan::with(['sesiPraktikum.praktikum', 'komentars.aslab'])
            ->where('mahasiswa_id', $user->id)
            ->latest('uploaded_at')
            ->get();

        $praktikumId = $request->query('praktikum_id');
        $sesiId = $request->query('sesi_id');

        return view('mahasiswa.praktikum', compact('user', 'kelompoks', 'laporans', 'praktikumId', 'sesiId'));
    }

    public function detailPraktikum(Request $request): View
    {
        $user = Auth::user();

        $kelompoks = $user->kelompoks()
            ->with(['praktikum.sesiPraktikums', 'aslab'])
            ->get();

        $laporans = PengumpulanLaporan::with(['sesiPraktikum.praktikum', 'komentars.aslab'])
            ->where('mahasiswa_id', $user->id)
            ->latest('uploaded_at')
            ->get();

        $praktikumId = $request->query('praktikum_id');
        $sesiId = $request->query('sesi_id');

        return view('mahasiswa.praktikum-detail', compact('user', 'kelompoks', 'laporans', 'praktikumId', 'sesiId'));
    }

    public function uploadLaporan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'sesi_praktikum_id' => ['required', 'exists:sesi_praktikums,id'],
            'kelompok_id' => ['required', 'exists:kelompoks,id'],
            'tahap' => ['required', 'in:acc,revisi,final'],
            'file_laporan' => ['required', 'file', 'mimes:pdf,doc,docx,zip,rar', 'max:20480'],
        ]);

        $user = Auth::user();
        $sesi = SesiPraktikum::findOrFail($validated['sesi_praktikum_id']);
        $kelompok = Kelompok::findOrFail($validated['kelompok_id']);

        if (!$kelompok->anggota()->where('users.id', $user->id)->exists()) {
            abort(403, 'Anda bukan anggota kelompok ini.');
        }

        $laporanTerakhir = PengumpulanLaporan::where('sesi_praktikum_id', $sesi->id)
            ->where('kelompok_id', $kelompok->id)
            ->where('mahasiswa_id', $user->id)
            ->where('tahap', $validated['tahap'])
            ->latest('id')
            ->first();

        $unlockedByAslab = (bool) ($laporanTerakhir?->is_upload_unlocked ?? false);

        if ($sesi->isTahapTerkunci($validated['tahap'], $unlockedByAslab)) {
            return back()->withErrors([
                'file_laporan' => 'Periode unggah untuk tahap ' . strtoupper($validated['tahap']) . ' sudah ditutup/melewati deadline.',
            ]);
        }

        $versiBerikutnya = PengumpulanLaporan::where('sesi_praktikum_id', $sesi->id)
            ->where('mahasiswa_id', $user->id)
            ->where('tahap', $validated['tahap'])
            ->count() + 1;

        $file = $request->file('file_laporan');
        // Pertahankan nama file asli yang diunggah mahasiswa
        $namaFileAsli = $file->getClientOriginalName();
        $namaSimpan = time() . '_' . $user->nim_nip . '_' . $namaFileAsli;
        $pathFile = $file->storeAs('laporan_mahasiswa', $namaSimpan, 'public');

        PengumpulanLaporan::create([
            'sesi_praktikum_id' => $sesi->id,
            'kelompok_id' => $kelompok->id,
            'mahasiswa_id' => $user->id,
            'tahap' => $validated['tahap'],
            'versi_revisi' => $versiBerikutnya,
            'nama_file' => $namaFileAsli,
            'path_file' => $pathFile,
            'uploaded_at' => now(),
            'seen_by_aslab_at' => null,
            'is_upload_unlocked' => false,
        ]);

        return back()->with('success', 'File "' . $namaFileAsli . '" berhasil diunggah tanpa menghapus riwayat sebelumnya.');
    }

    public function pindahKelompok(): View
    {
        $user = Auth::user();

        $kelompokSaya = $user->kelompoks()
            ->with(['praktikum', 'aslab'])
            ->get();

        $semuaKelompok = Kelompok::with(['praktikum', 'aslab'])
            ->withCount('anggota')
            ->orderBy('nama_kelompok')
            ->get();

        $riwayatPindah = PindahKelompok::with(['praktikum', 'kelompokAsal', 'kelompokTujuan'])
            ->where('mahasiswa_id', $user->id)
            ->latest()
            ->get();

        return view('mahasiswa.pindah', compact('user', 'kelompokSaya', 'semuaKelompok', 'riwayatPindah'));
    }

    public function ajukanPindah(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'praktikum_id' => ['required', 'exists:praktikums,id'],
            'kelompok_asal_id' => ['required', 'exists:kelompoks,id'],
            'kelompok_tujuan_id' => ['required', 'exists:kelompoks,id', 'different:kelompok_asal_id'],
            'alasan' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $user = Auth::user();

        PindahKelompok::create([
            'mahasiswa_id' => $user->id,
            'praktikum_id' => $validated['praktikum_id'],
            'kelompok_asal_id' => $validated['kelompok_asal_id'],
            'kelompok_tujuan_id' => $validated['kelompok_tujuan_id'],
            'alasan' => $validated['alasan'],
            'status' => 'menunggu',
        ]);

        return back()->with('success', 'Pengajuan pindah kelompok berhasil dikirim dan menunggu persetujuan Laboran.');
    }

    public function kritikSaran(): View
    {
        $user = Auth::user();

        $praktikums = Praktikum::orderBy('nama_praktikum')->get();

        $riwayatMasukan = KritikSaran::with('praktikum')
            ->where('mahasiswa_id', $user->id)
            ->latest()
            ->get();

        return view('mahasiswa.masukan', compact('user', 'praktikums', 'riwayatMasukan'));
    }

    public function kirimKritikSaran(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kategori' => ['required', 'in:aslab,lab,sistem,lainnya'],
            'praktikum_id' => ['nullable', 'exists:praktikums,id'],
            'praktikum_aslab' => ['nullable', 'string', 'max:255'],
            'nama_lab' => ['nullable', 'string', 'max:255'],
            'topik_lainnya' => ['nullable', 'string', 'max:255'],
            'rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'pesan' => ['required', 'string', 'max:1000'],
            'foto_bukti' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'anonim' => ['nullable', 'boolean'],
        ]);

        $fotoPath = null;
        if ($request->hasFile('foto_bukti')) {
            $fotoPath = $request->file('foto_bukti')->store('bukti_masukan', 'public');
        }

        $praktikumId = $validated['praktikum_id'] ?? null;
        if (!$praktikumId && !empty($validated['praktikum_aslab'])) {
            $praktikumId = Praktikum::where('nama_praktikum', 'like', '%' . $validated['praktikum_aslab'] . '%')->value('id');
        }

        KritikSaran::create([
            'mahasiswa_id' => Auth::id(),
            'praktikum_id' => $praktikumId,
            'kategori' => $validated['kategori'],
            'nama_lab' => $validated['kategori'] === 'lab' ? ($validated['nama_lab'] ?? null) : null,
            'topik_lainnya' => $validated['kategori'] === 'lainnya' ? ($validated['topik_lainnya'] ?? null) : null,
            'rating' => $validated['rating'] ?? null,
            'pesan' => $validated['pesan'],
            'foto_bukti' => $fotoPath,
            'is_anonim' => $request->boolean('anonim'),
            'status' => 'diterima',
        ]);

        return back()->with('success', 'Kritik & saran berhasil dikirim.');
    }
}