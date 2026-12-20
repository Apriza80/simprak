<?php

namespace App\Http\Controllers\Aslab;

use App\Http\Controllers\Controller;
use App\Models\Kelompok;
use App\Models\KritikSaran;
use App\Models\LaporanKomentar;
use App\Models\PengumpulanLaporan;
use App\Models\PindahKelompok;
use App\Models\SesiPraktikum;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AslabController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $kelompoks = Kelompok::with(['praktikum.sesiPraktikums', 'anggota'])
            ->where('aslab_id', $user->id)
            ->orderBy('nama_kelompok')
            ->get();

        $kelompokIds = $kelompoks->pluck('id');

        $laporans = PengumpulanLaporan::with(['mahasiswa', 'kelompok', 'sesiPraktikum.praktikum', 'komentars'])
            ->whereIn('kelompok_id', $kelompokIds)
            ->latest('uploaded_at')
            ->get();

        $belumDilihat = $laporans->whereNull('seen_by_aslab_at')->count();

        $pendingPindahCount = Schema::hasTable('pindah_kelompoks')
            ? PindahKelompok::where(function ($q) use ($kelompokIds) {
                $q->whereIn('kelompok_asal_id', $kelompokIds)
                    ->orWhereIn('kelompok_tujuan_id', $kelompokIds);
            })->where('status', 'menunggu')->count()
            : 0;

        return view('aslab.dashboard', compact(
            'user',
            'kelompoks',
            'laporans',
            'belumDilihat',
            'pendingPindahCount'
        ));
    }

    public function kelompokBinaan(): View
    {
        $user = Auth::user();

        $kelompoks = Kelompok::with(['praktikum.sesiPraktikums', 'anggota'])
            ->where('aslab_id', $user->id)
            ->orderBy('nama_kelompok')
            ->get();

        return view('aslab.kelompok', compact('user', 'kelompoks'));
    }

    public function penilaian(Request $request): View
    {
        $user = Auth::user();

        $kelompoks = Kelompok::with(['praktikum.sesiPraktikums', 'anggota'])
            ->where('aslab_id', $user->id)
            ->orderBy('nama_kelompok')
            ->get();

        $praktikums = $kelompoks
            ->map(fn ($k) => $k->praktikum)
            ->filter()
            ->unique('id')
            ->values();

        $kelompokIds = $kelompoks->pluck('id');
        $tahap = $request->query('tahap');
        $sesiId = $request->query('sesi_id');
        $kelompokId = $request->query('kelompok_id');
        $status = $request->query('status');

        $tahapDbKey = $tahap ? match (strtolower((string) $tahap)) {
            'acc', 'acc awal' => 'acc',
            'revisi' => 'revisi',
            'final' => 'final',
            default => strtolower((string) $tahap),
        } : null;

        $sesis = $kelompoks
            ->flatMap(fn ($k) => $k->praktikum?->sesiPraktikums ?? collect())
            ->unique('id')
            ->sortBy('nomor_sesi')
            ->values();

        $laporans = PengumpulanLaporan::with(['mahasiswa', 'kelompok', 'sesiPraktikum.praktikum', 'komentars'])
            ->whereIn('kelompok_id', $kelompokIds)
            ->when($kelompokId, fn ($q) => $q->where('kelompok_id', $kelompokId))
            ->when($sesiId, fn ($q) => $q->where('sesi_praktikum_id', $sesiId))
            ->when($tahapDbKey, fn ($q) => $q->where('tahap', $tahapDbKey))
            ->when($status === 'belum_dicek', fn ($q) => $q->whereNull('seen_by_aslab_at'))
            ->latest('uploaded_at')
            ->get();

        return view('aslab.penilaian', compact(
            'user',
            'kelompoks',
            'praktikums',
            'sesis',
            'laporans',
            'tahap',
            'sesiId',
            'kelompokId',
            'status'
        ));
    }

    public function detailPenilaian(Request $request): View
    {
        $user = Auth::user();

        $laporanId = $request->query('laporan_id');
        $mahasiswaId = $request->query('mahasiswa_id');
        $sesiId = $request->query('sesi_id');
        $tahap = $request->query('tahap', 'revisi');

        $kelompokIds = Kelompok::where('aslab_id', $user->id)->pluck('id');

        $laporan = PengumpulanLaporan::with(['mahasiswa', 'kelompok', 'sesiPraktikum.praktikum', 'komentars.aslab'])
            ->whereIn('kelompok_id', $kelompokIds)
            ->when($laporanId, fn ($q) => $q->where('id', $laporanId))
            ->when(!$laporanId && $mahasiswaId, fn ($q) => $q->where('mahasiswa_id', $mahasiswaId))
            ->when(!$laporanId && $sesiId, fn ($q) => $q->where('sesi_praktikum_id', $sesiId))
            ->when(!$laporanId && $tahap, fn ($q) => $q->where('tahap', strtolower((string) $tahap)))
            ->latest('uploaded_at')
            ->first();

        if ($laporan && $laporan->kelompok && (int) $laporan->kelompok->aslab_id === (int) $user->id) {
            if (method_exists($laporan, 'tandaiSudahDilihatAslab')) {
                $laporan->tandaiSudahDilihatAslab();
            } elseif (is_null($laporan->seen_by_aslab_at)) {
                $laporan->update(['seen_by_aslab_at' => now()]);
            }
        }

        $riwayatLaporan = collect();
        if ($mahasiswaId) {
            $riwayatLaporan = PengumpulanLaporan::with(['sesiPraktikum', 'komentars.aslab'])
                ->whereIn('kelompok_id', $kelompokIds)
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

        $laporan = PengumpulanLaporan::with('kelompok')->findOrFail($validated['laporan_id']);

        if ((int) ($laporan->kelompok?->aslab_id) !== (int) Auth::id()) {
            abort(403, 'Anda tidak berhak mengomentari laporan di luar kelompok binaan Anda.');
        }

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

    public function simpanDeadline(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'sesi_praktikum_id' => ['required', 'exists:sesi_praktikums,id'],
            'acc_deadline' => ['nullable', 'date'],
            'revisi_deadline' => ['nullable', 'date'],
            'final_deadline' => ['nullable', 'date'],
        ]);

        $acc = !empty($validated['acc_deadline']) ? Carbon::parse($validated['acc_deadline']) : null;
        $revisi = !empty($validated['revisi_deadline']) ? Carbon::parse($validated['revisi_deadline']) : null;
        $final = !empty($validated['final_deadline']) ? Carbon::parse($validated['final_deadline']) : null;

        if ($acc && $revisi && $revisi->lt($acc)) {
            return back()->withErrors(['revisi_deadline' => 'Deadline Revisi tidak boleh lebih awal dari Deadline ACC.'])->withInput();
        }
        if ($revisi && $final && $final->lt($revisi)) {
            return back()->withErrors(['final_deadline' => 'Deadline Final tidak boleh lebih awal dari Deadline Revisi.'])->withInput();
        }
        if ($acc && $final && !$revisi && $final->lt($acc)) {
            return back()->withErrors(['final_deadline' => 'Deadline Final tidak boleh lebih awal dari Deadline ACC.'])->withInput();
        }

        $sesi = SesiPraktikum::with('praktikum.kelompoks')->findOrFail($validated['sesi_praktikum_id']);
        $mengampu = $sesi->praktikum?->kelompoks?->contains('aslab_id', Auth::id()) ?? false;

        if (!$mengampu) {
            abort(403, 'Anda tidak mengampu praktikum pada sesi ini.');
        }

        $sesi->update([
            'acc_deadline' => $acc,
            'revisi_deadline' => $revisi,
            'final_deadline' => $final,
        ]);

        return back()->with('success', 'Batas waktu tahap ACC, Revisi, dan Final berhasil disimpan.');
    }

    public function ubahStatusLaporan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'laporan_id' => ['required', 'exists:pengumpulan_laporans,id'],
            'tahap' => ['required', 'in:acc,revisi,final'],
        ]);

        $laporan = PengumpulanLaporan::with('kelompok')->findOrFail($validated['laporan_id']);

        if ((int) ($laporan->kelompok?->aslab_id) !== (int) Auth::id()) {
            abort(403, 'Anda tidak berhak mengubah status laporan di luar kelompok binaan Anda.');
        }

        $laporan->update([
            'tahap' => $validated['tahap'],
            'seen_by_aslab_at' => $laporan->seen_by_aslab_at ?? now(),
        ]);

        return back()->with('success', 'Status laporan diperbarui ke tahap ' . strtoupper($validated['tahap']) . '.');
    }

    public function bukaAksesUpload(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'sesi_praktikum_id' => ['required', 'exists:sesi_praktikums,id'],
            'kelompok_id' => ['nullable', 'exists:kelompoks,id'],
        ]);

        $sesi = SesiPraktikum::with('praktikum.kelompoks')->findOrFail($validated['sesi_praktikum_id']);
        $mengampu = $sesi->praktikum?->kelompoks?->contains('aslab_id', Auth::id()) ?? false;

        if (!$mengampu) {
            abort(403, 'Anda tidak mengampu sesi praktikum ini.');
        }

        $sesi->update(['is_open' => true]);

        if (!empty($validated['kelompok_id']) && Schema::hasColumn('pengumpulan_laporans', 'is_upload_unlocked')) {
            $laporanTerakhir = PengumpulanLaporan::where('sesi_praktikum_id', $sesi->id)
                ->where('kelompok_id', $validated['kelompok_id'])
                ->orderByDesc('id')
                ->first();

            if ($laporanTerakhir) {
                $laporanTerakhir->update(['is_upload_unlocked' => true]);
            }
        }

        return back()->with('success', 'Akses upload sesi praktikum telah dibuka kembali.');
    }

    public function pindahKelompok(): View
    {
        $user = Auth::user();
        $kelompokIds = Kelompok::where('aslab_id', $user->id)->pluck('id');
        $praktikumIds = Kelompok::where('aslab_id', $user->id)->pluck('praktikum_id')->filter()->unique();

        $pengajuans = PindahKelompok::with(['mahasiswa', 'praktikum', 'kelompokAsal', 'kelompokTujuan'])
            ->where(function ($q) use ($kelompokIds, $praktikumIds) {
                if ($kelompokIds->isNotEmpty()) {
                    $q->whereIn('kelompok_asal_id', $kelompokIds)
                        ->orWhereIn('kelompok_tujuan_id', $kelompokIds);
                }
                if ($praktikumIds->isNotEmpty()) {
                    $q->orWhereIn('praktikum_id', $praktikumIds);
                }
            })
            ->latest()
            ->get();

        return view('aslab.pindah', compact('user', 'pengajuans'));
    }

    public function responPindahKelompok(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pengajuan_id' => ['required', 'exists:pindah_kelompoks,id'],
            'keputusan' => ['required', 'in:setuju,tolak'],
            'catatan_aslab' => ['nullable', 'string', 'max:500'],
        ]);

        $kelompokIds = Kelompok::where('aslab_id', Auth::id())->pluck('id');
        $praktikumIds = Kelompok::where('aslab_id', Auth::id())->pluck('praktikum_id')->filter()->unique();

        $pengajuan = PindahKelompok::where(function ($q) use ($kelompokIds, $praktikumIds) {
            if ($kelompokIds->isNotEmpty()) {
                $q->whereIn('kelompok_asal_id', $kelompokIds)
                    ->orWhereIn('kelompok_tujuan_id', $kelompokIds);
            }
            if ($praktikumIds->isNotEmpty()) {
                $q->orWhereIn('praktikum_id', $praktikumIds);
            }
        })->findOrFail($validated['pengajuan_id']);

        $payload = [
            'status' => $validated['keputusan'] === 'setuju' ? 'disetujui_aslab' : 'ditolak_aslab',
        ];

        if (Schema::hasColumn('pindah_kelompoks', 'catatan_aslab')) {
            $payload['catatan_aslab'] = $validated['catatan_aslab'] ?? null;
        }

        $pengajuan->update($payload);

        return back()->with('success', 'Tanggapan pindah kelompok berhasil disimpan.');
    }

    public function kritikSaran(): View
    {
        $user = Auth::user();
        $praktikumIds = Kelompok::where('aslab_id', $user->id)->pluck('praktikum_id')->filter()->unique();

        $masukanList = KritikSaran::with(['mahasiswa', 'praktikum'])
            ->where('kategori', 'aslab')
            ->when($praktikumIds->isNotEmpty(), fn ($q) => $q->whereIn('praktikum_id', $praktikumIds))
            ->latest()
            ->get();

        return view('aslab.masukan', compact('user', 'masukanList'));
    }

    public function balasKritikSaran(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'masukan_id' => ['required', 'exists:kritik_sarans,id'],
            'balasan_aslab' => ['required', 'string', 'max:1000'],
        ]);

        $praktikumIds = Kelompok::where('aslab_id', Auth::id())->pluck('praktikum_id')->filter()->unique();

        $masukan = KritikSaran::where('kategori', 'aslab')
            ->when($praktikumIds->isNotEmpty(), fn ($q) => $q->whereIn('praktikum_id', $praktikumIds))
            ->findOrFail($validated['masukan_id']);

        if (Schema::hasColumn('kritik_sarans', 'balasan_aslab')) {
            $payload = ['balasan_aslab' => $validated['balasan_aslab']];
            if (Schema::hasColumn('kritik_sarans', 'dibalas_at')) {
                $payload['dibalas_at'] = now();
            }
            $masukan->update($payload);
        }

        return back()->with('success', 'Balasan kritik & saran berhasil disimpan.');
    }
}