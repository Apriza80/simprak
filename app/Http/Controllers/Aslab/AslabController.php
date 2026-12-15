<?php

namespace App\Http\Controllers\Aslab;

use App\Http\Controllers\Controller;
use App\Models\Kelompok;
use App\Models\KritikSaran;
use App\Models\LaporanKomentar;
use App\Models\PengumpulanLaporan;
use App\Models\PindahKelompok;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AslabController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $kelompoks = Kelompok::with(['praktikum.sesiPraktikums', 'anggota'])
            ->where('aslab_id', $user->id)
            ->get();

        $kelompokIds = $kelompoks->pluck('id');

        $laporans = PengumpulanLaporan::with(['mahasiswa', 'sesiPraktikum.praktikum', 'komentars'])
            ->whereIn('kelompok_id', $kelompokIds)
            ->latest('uploaded_at')
            ->get();

        $belumDilihat = $laporans->whereNull('seen_by_aslab_at')->count();

        return view('aslab.dashboard', compact('user', 'kelompoks', 'laporans', 'belumDilihat'));
    }

    public function penilaian(Request $request): View
    {
        $user = Auth::user();

        $kelompoks = Kelompok::with(['praktikum.sesiPraktikums', 'anggota'])
            ->where('aslab_id', $user->id)
            ->get();

        $kelompokIds = $kelompoks->pluck('id');
        $tahap = $request->query('tahap', 'revisi');
        $sesiId = $request->query('sesi_id');

        $laporans = PengumpulanLaporan::with(['mahasiswa', 'kelompok', 'sesiPraktikum.praktikum', 'komentars'])
            ->whereIn('kelompok_id', $kelompokIds)
            ->when($sesiId, fn ($q) => $q->where('sesi_praktikum_id', $sesiId))
            ->when($tahap, fn ($q) => $q->where('tahap', $tahap))
            ->latest('uploaded_at')
            ->get();

        return view('aslab.penilaian', compact('user', 'kelompoks', 'laporans', 'tahap', 'sesiId'));
    }

    public function detailPenilaian(Request $request): View
    {
        $user = Auth::user();

        $laporanId = $request->query('laporan_id');
        $mahasiswaId = $request->query('mahasiswa_id');
        $sesiId = $request->query('sesi_id');
        $tahap = $request->query('tahap', 'revisi');

        $laporan = PengumpulanLaporan::with(['mahasiswa', 'kelompok', 'sesiPraktikum.praktikum', 'komentars.aslab'])
            ->when($laporanId, fn ($q) => $q->where('id', $laporanId))
            ->when(!$laporanId && $mahasiswaId, fn ($q) => $q->where('mahasiswa_id', $mahasiswaId))
            ->when(!$laporanId && $sesiId, fn ($q) => $q->where('sesi_praktikum_id', $sesiId))
            ->when(!$laporanId && $tahap, fn ($q) => $q->where('tahap', $tahap))
            ->latest('uploaded_at')
            ->first();

        // Saat Aslab membuka detail laporan yang sudah diunggah, catat waktu pertama dilihat jika masih kosong
        if ($laporan && $laporan->kelompok && $laporan->kelompok->aslab_id === $user->id) {
            $laporan->tandaiSudahDilihatAslab();
        }

        $riwayatLaporan = collect();
        if ($mahasiswaId) {
            $riwayatLaporan = PengumpulanLaporan::with(['sesiPraktikum', 'komentars.aslab'])
                ->where('mahasiswa_id', $mahasiswaId)
                ->when($sesiId, fn ($q) => $q->where('sesi_praktikum_id', $sesiId))
                ->latest('uploaded_at')
                ->get();
        }

        return view('aslab.penilaian-detail', compact('user', 'laporan', 'riwayatLaporan', 'tahap', 'sesiId'));
    }

    public function simpanKomentar(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'laporan_id' => ['required', 'exists:pengumpulan_laporans,id'],
            'bagian_komentar' => ['nullable', 'string', 'max:255'],
            'komentar_aslab' => ['required', 'string', 'max:1000'],
        ]);

        $laporan = PengumpulanLaporan::findOrFail($validated['laporan_id']);

        if (is_null($laporan->seen_by_aslab_at)) {
            $laporan->update(['seen_by_aslab_at' => now()]);
        }

        LaporanKomentar::create([
            'laporan_id' => $laporan->id,
            'aslab_id' => Auth::id(),
            'bagian_dokumen' => $validated['bagian_komentar'] ?? null,
            'isi_komentar' => $validated['komentar_aslab'],
        ]);

        return back()->with('success', 'Komentar laporan berhasil disimpan.');
    }

        public function bukaAksesUpload(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'sesi_praktikum_id' => ['required', 'exists:sesi_praktikums,id'],
        ]);

        $sesi = SesiPraktikum::findOrFail($validated['sesi_praktikum_id']);
        $sesi->update(['is_open' => true]);

        return back()->with('success', 'Akses upload sesi praktikum telah dibuka kembali.');
    }

    public function pindahKelompok(): View
    {
        $user = Auth::user();
        $kelompokIds = Kelompok::where('aslab_id', $user->id)->pluck('id');

        $pengajuans = PindahKelompok::with(['mahasiswa', 'praktikum', 'kelompokAsal', 'kelompokTujuan'])
            ->where(function ($q) use ($kelompokIds) {
                $q->whereIn('kelompok_asal_id', $kelompokIds)
                    ->orWhereIn('kelompok_tujuan_id', $kelompokIds);
            })
            ->latest()
            ->get();

        return view('aslab.pindah', compact('user', 'pengajuans'));
    }

    public function kritikSaran(): View
    {
        $user = Auth::user();
        $praktikumIds = Kelompok::where('aslab_id', $user->id)->pluck('praktikum_id')->unique();

        $masukanList = KritikSaran::with(['mahasiswa', 'praktikum'])
            ->where(function ($q) use ($praktikumIds) {
                $q->where('kategori', 'aslab')
                    ->whereIn('praktikum_id', $praktikumIds);
            })
            ->latest()
            ->get();

        return view('aslab.masukan', compact('user', 'masukanList'));
    }
}