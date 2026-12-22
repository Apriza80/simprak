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
        $tahap = strtolower((string) $request->query('tahap', 'acc'));

        $kelompokIds = Kelompok::where('aslab_id', $user->id)->pluck('id');

        $laporan = PengumpulanLaporan::with(['mahasiswa', 'kelompok', 'sesiPraktikum.praktikum', 'komentars.aslab'])
            ->whereIn('kelompok_id', $kelompokIds)
            ->when($laporanId, fn ($q) => $q->where('id', $laporanId))
            ->when(!$laporanId && $mahasiswaId, fn ($q) => $q->where('mahasiswa_id', $mahasiswaId))
            ->when(!$laporanId && $sesiId, fn ($q) => $q->where('sesi_praktikum_id', $sesiId))
            ->when(!$laporanId && $tahap, fn ($q) => $q->where('tahap', $tahap))
            ->latest('uploaded_at')
            ->orderByDesc('id')
            ->first();

        if (!$laporan && $mahasiswaId) {
            $laporan = PengumpulanLaporan::with(['mahasiswa', 'kelompok', 'sesiPraktikum.praktikum', 'komentars.aslab'])
                ->whereIn('kelompok_id', $kelompokIds)
                ->where('mahasiswa_id', $mahasiswaId)
                ->when($sesiId, fn ($q) => $q->where('sesi_praktikum_id', $sesiId))
                ->latest('uploaded_at')
                ->orderByDesc('id')
                ->first();
        }

        if ($laporan && $laporan->kelompok && (int) $laporan->kelompok->aslab_id === (int) $user->id) {
            if (method_exists($laporan, 'tandaiSudahDilihatAslab')) {
                $laporan->tandaiSudahDilihatAslab();
            } elseif (is_null($laporan->seen_by_aslab_at)) {
                $laporan->update(['seen_by_aslab_at' => now()]);
            }
        }

        $targetMahasiswaId = $mahasiswaId ?: $laporan?->mahasiswa_id;
        $targetSesiId = $sesiId ?: $laporan?->sesi_praktikum_id;

        $riwayatLaporan = collect();
        if ($targetMahasiswaId) {
            $urutanTahap = ['acc' => 1, 'revisi' => 2, 'final' => 3];

            $riwayatLaporan = PengumpulanLaporan::with(['sesiPraktikum', 'komentars.aslab'])
                ->whereIn('kelompok_id', $kelompokIds)
                ->where('mahasiswa_id', $targetMahasiswaId)
                ->when($targetSesiId, fn ($q) => $q->where('sesi_praktikum_id', $targetSesiId))
                ->orderBy('id')
                ->get()
                ->sortBy(fn ($item) => $urutanTahap[strtolower((string) $item->tahap)] ?? 99)
                ->values();
        }

        $komentars = $riwayatLaporan->isNotEmpty()
            ? $riwayatLaporan->flatMap(function ($item) {
                $tahapLaporan = strtolower((string) ($item->tahap ?? 'acc'));
                return $item->komentars->map(function ($komen) use ($tahapLaporan, $item) {
                    $komen->setAttribute('tahap_laporan', $tahapLaporan);
                    $komen->setAttribute('laporan_tahap', $komen->tahap ?: $tahapLaporan);
                    $komen->setAttribute('laporan_id_item', $item->id);
                    return $komen;
                });
            })->sortBy([
                ['halaman', 'asc'],
                ['id', 'asc'],
            ])->values()
            : ($laporan
                ? $laporan->komentars->sortBy([
                    ['halaman', 'asc'],
                    ['id', 'asc'],
                ])->values()
                : collect());

        $mahasiswa = $laporan?->mahasiswa
            ?? ($mahasiswaId ? \App\Models\User::find((int) $mahasiswaId) : null);

        $sesiDariRequest = $request->query('sesi');
        $sesiModel = $targetSesiId ? SesiPraktikum::find((int) $targetSesiId) : null;

        $sesiLabel = $sesiDariRequest
            ?: ($sesiModel?->nama_sesi ?? ($laporan?->sesiPraktikum?->nama_sesi ?? 'Sesi 1'));
        return view('aslab.penilaian-detail', compact(
            'user',
            'mahasiswa',
            'laporan',
            'riwayatLaporan',
            'komentars',
            'tahap',
            'sesiLabel'
        ) + ['sesiId' => $targetSesiId]);
    }

    public function simpanKomentar(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'laporan_id' => ['nullable', 'exists:pengumpulan_laporans,id'],
            'mahasiswa_id' => ['nullable', 'exists:users,id'],
            'sesi_id' => ['nullable', 'exists:sesi_praktikums,id'],
            'tahap' => ['nullable', 'in:acc,revisi,final'],
            'halaman' => ['nullable', 'integer', 'min:1'],
            'bagian' => ['nullable', 'string', 'max:255'],
            'bagian_komentar' => ['nullable', 'string', 'max:255'],
            'kutipan' => ['nullable', 'string', 'max:2000'],
            'komentar' => ['nullable', 'string', 'max:2000'],
            'komentar_aslab' => ['nullable', 'string', 'max:2000'],
            'pos_x' => ['nullable', 'numeric', 'between:0,100'],
            'pos_y' => ['nullable', 'numeric', 'between:0,100'],
            'pos_w' => ['nullable', 'numeric', 'between:0,100'],
            'pos_h' => ['nullable', 'numeric', 'between:0,100'],
        ]);

        $isiKomentar = trim((string) ($validated['komentar'] ?? $validated['komentar_aslab'] ?? ''));
        if ($isiKomentar === '') {
            return back()->withErrors(['komentar' => 'Komentar Aslab wajib diisi.'])->withInput();
        }

        $laporan = $this->resolveLaporanForAction(
            $validated['laporan_id'] ?? null,
            $validated['mahasiswa_id'] ?? null,
            $validated['sesi_id'] ?? null,
            $validated['tahap'] ?? 'acc'
        );

        if (is_null($laporan->seen_by_aslab_at)) {
            $laporan->update(['seen_by_aslab_at' => now()]);
        }

        $halaman = (int) ($validated['halaman'] ?? 1);
        $bagian = trim((string) ($validated['bagian'] ?? $validated['bagian_komentar'] ?? ''));
        if ($bagian === '') {
            $bagian = 'Halaman ' . $halaman;
        }

        $payload = [
            'pengumpulan_laporan_id' => $laporan->id,
            'aslab_id' => Auth::id(),
            'bagian_dokumen' => $bagian,
            'isi_komentar' => $isiKomentar,
        ];

        if (Schema::hasColumn('laporan_komentars', 'tahap')) {
            $payload['tahap'] = strtolower((string) ($validated['tahap'] ?? $laporan->tahap ?? 'acc'));
        }
        if (Schema::hasColumn('laporan_komentars', 'halaman')) {
            $payload['halaman'] = $halaman;
        }
        if (Schema::hasColumn('laporan_komentars', 'kutipan')) {
            $payload['kutipan'] = $validated['kutipan'] ?? null;
        }
        foreach (['pos_x', 'pos_y', 'pos_w', 'pos_h'] as $coord) {
            if (Schema::hasColumn('laporan_komentars', $coord)) {
                $payload[$coord] = $validated[$coord] ?? null;
            }
        }
        if (Schema::hasColumn('laporan_komentars', 'is_resolved')) {
            $payload['is_resolved'] = false;
        }

        LaporanKomentar::create($payload);

        return back()->with('success', 'Komentar laporan berhasil disimpan.');
    }

    public function toggleKomentar(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'komentar_id' => ['required', 'exists:laporan_komentars,id'],
        ]);

        $komen = LaporanKomentar::with('laporan.kelompok')->findOrFail($validated['komentar_id']);
        $aslabId = $komen->laporan?->kelompok?->aslab_id ?? $komen->aslab_id;

        if ((int) $aslabId !== (int) Auth::id()) {
            abort(403, 'Anda tidak berhak mengubah status komentar ini.');
        }

        if (Schema::hasColumn('laporan_komentars', 'is_resolved')) {
            $komen->update(['is_resolved' => !((bool) $komen->is_resolved)]);
        }

        return back()->with('success', 'Status komentar diperbarui.');
    }

    public function updateKomentar(Request $request, int $komentar): RedirectResponse
    {
        $validated = $request->validate([
            'komentar' => ['required', 'string', 'max:2000'],
        ]);

        $komen = LaporanKomentar::with('laporan.kelompok')->findOrFail($komentar);
        $aslabId = $komen->laporan?->kelompok?->aslab_id ?? $komen->aslab_id;

        if ((int) $aslabId !== (int) Auth::id()) {
            abort(403, 'Anda tidak berhak mengubah komentar ini.');
        }

        $dataUpdate = [];
        if (Schema::hasColumn('laporan_komentars', 'isi_komentar')) {
            $dataUpdate['isi_komentar'] = $validated['komentar'];
        }
        if (Schema::hasColumn('laporan_komentars', 'komentar')) {
            $dataUpdate['komentar'] = $validated['komentar'];
        }

        if (!empty($dataUpdate)) {
            $komen->update($dataUpdate);
        }

        return back()->with('success', 'Komentar berhasil diperbarui.');
    }

    public function hapusKomentar(int $komentar): RedirectResponse
    {
        $komen = LaporanKomentar::with('laporan.kelompok')->findOrFail($komentar);
        $aslabId = $komen->laporan?->kelompok?->aslab_id ?? $komen->aslab_id;

        if ((int) $aslabId !== (int) Auth::id()) {
            abort(403, 'Anda tidak berhak menghapus komentar ini.');
        }

        $komen->delete();

        return back()->with('success', 'Komentar berhasil dihapus.');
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

        $labelSesi = 'Sesi ' . ($sesi->nomor_sesi ?? 1);

        return back()->with('success', "Batas waktu tahap ACC, Revisi, dan Final untuk {$labelSesi} berhasil disimpan.");
    }

    public function ubahStatusLaporan(Request $request): RedirectResponse
    {
        $tahapInput = strtolower((string) ($request->input('status_keputusan') ?? $request->input('tahap') ?? ''));
        $request->merge(['tahap_normalized' => $tahapInput]);

        $validated = $request->validate([
            'laporan_id' => ['nullable', 'exists:pengumpulan_laporans,id'],
            'mahasiswa_id' => ['nullable', 'exists:users,id'],
            'sesi_id' => ['nullable', 'exists:sesi_praktikums,id'],
            'tahap_normalized' => ['required', 'in:acc,revisi,final'],
            'catatan_akhir' => ['nullable', 'string', 'max:1000'],
        ]);

        $laporan = $this->resolveLaporanForAction(
            $validated['laporan_id'] ?? null,
            $validated['mahasiswa_id'] ?? null,
            $validated['sesi_id'] ?? null,
            $validated['tahap_normalized']
        );

        $update = [
            'tahap' => $validated['tahap_normalized'],
            'seen_by_aslab_at' => $laporan->seen_by_aslab_at ?? now(),
        ];

        if (!empty($validated['catatan_akhir'])) {
            if (Schema::hasColumn('pengumpulan_laporans', 'catatan_aslab')) {
                $update['catatan_aslab'] = $validated['catatan_akhir'];
            } elseif (Schema::hasColumn('pengumpulan_laporans', 'catatan_revisi')) {
                $update['catatan_revisi'] = $validated['catatan_akhir'];
            }
        }

        $laporan->update($update);

        return back()->with('success', 'Status laporan diperbarui ke tahap ' . strtoupper($validated['tahap_normalized']) . '.');
    }

    public function bukaAksesUpload(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'sesi_praktikum_id' => ['required', 'exists:sesi_praktikums,id'],
            'kelompok_id' => ['nullable', 'exists:kelompoks,id'],
            'tahap' => ['nullable', 'in:acc,revisi,final'],
            'nomor_sesi' => ['nullable', 'integer', 'in:1,2'],
        ]);

        $sesi = SesiPraktikum::with('praktikum.kelompoks')->findOrFail($validated['sesi_praktikum_id']);
        if (!empty($validated['nomor_sesi']) && (int) ($sesi->nomor_sesi ?? 0) !== (int) $validated['nomor_sesi']) {
            $sesiTarget = SesiPraktikum::where('praktikum_id', $sesi->praktikum_id)
                ->where('nomor_sesi', (int) $validated['nomor_sesi'])
                ->first();
            if ($sesiTarget) {
                $sesi = $sesiTarget;
            }
        }

        $mengampu = $sesi->praktikum?->kelompoks?->contains('aslab_id', Auth::id()) ?? false;

        if (!$mengampu) {
            abort(403, 'Anda tidak mengampu sesi praktikum ini.');
        }

        $tahap = $validated['tahap'] ?? null;
        if ($tahap) {
            $kolomOpen = $tahap . '_open';
            if (Schema::hasColumn('sesi_praktikums', $kolomOpen)) {
                $statusSekarang = (bool) ($sesi->{$kolomOpen} ?? true);
                $sesi->update([$kolomOpen => !$statusSekarang]);
            } else {
                $sesi->update(['is_open' => true]);
            }
        } else {
            $sesi->update(['is_open' => true]);
        }

        if (!empty($validated['kelompok_id']) && Schema::hasColumn('pengumpulan_laporans', 'is_upload_unlocked')) {
            $laporanTerakhir = PengumpulanLaporan::where('sesi_praktikum_id', $sesi->id)
                ->where('kelompok_id', $validated['kelompok_id'])
                ->orderByDesc('id')
                ->first();

            if ($laporanTerakhir) {
                $laporanTerakhir->update(['is_upload_unlocked' => true]);
            }
        }

        $labelSesi = 'Sesi ' . ($sesi->nomor_sesi ?? 1);

        return back()->with('success', "Akses upload {$labelSesi} telah diperbarui.");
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

    private function resolveLaporanForAction(?int $laporanId, ?int $mahasiswaId, ?int $sesiId, string $tahap): PengumpulanLaporan
    {
        $userId = (int) Auth::id();

        if ($laporanId) {
            $laporan = PengumpulanLaporan::with('kelompok')->findOrFail($laporanId);
            if ((int) ($laporan->kelompok?->aslab_id) !== $userId) {
                abort(403, 'Anda tidak berhak mengakses laporan di luar kelompok binaan Anda.');
            }
            return $laporan;
        }

        if (!$mahasiswaId) {
            abort(422, 'Data laporan atau mahasiswa tidak ditemukan.');
        }

        $kelompok = Kelompok::with('praktikum.sesiPraktikums')
            ->where('aslab_id', $userId)
            ->whereHas('anggota', fn ($q) => $q->where('users.id', $mahasiswaId))
            ->first();

        if (!$kelompok) {
            abort(403, 'Mahasiswa tidak berada di kelompok binaan Anda.');
        }

        $resolvedSesiId = $sesiId
            ?? $kelompok->praktikum?->sesiPraktikums?->sortBy('nomor_sesi')->first()?->id;

        if (!$resolvedSesiId) {
            abort(422, 'Sesi praktikum belum ditemukan untuk kelompok ini.');
        }

        $tahapNormalized = in_array(strtolower($tahap), ['acc', 'revisi', 'final'], true)
            ? strtolower($tahap)
            : 'acc';

        $defaults = [
            'seen_by_aslab_at' => now(),
        ];
        if (Schema::hasColumn('pengumpulan_laporans', 'status')) {
            $defaults['status'] = 'menunggu';
        }
        if (Schema::hasColumn('pengumpulan_laporans', 'nama_file')) {
            $defaults['nama_file'] = 'draft-' . $mahasiswaId . '-sesi-' . $resolvedSesiId . '-' . $tahapNormalized;
        }
        if (Schema::hasColumn('pengumpulan_laporans', 'file_path')) {
            $defaults['file_path'] = '';
        }
        if (Schema::hasColumn('pengumpulan_laporans', 'uploaded_at')) {
            $defaults['uploaded_at'] = now();
        }
        if (Schema::hasColumn('pengumpulan_laporans', 'path_file')) {
            $defaults['path_file'] = '';
        }

        return PengumpulanLaporan::firstOrCreate(
            [
                'mahasiswa_id' => $mahasiswaId,
                'kelompok_id' => $kelompok->id,
                'sesi_praktikum_id' => $resolvedSesiId,
                'tahap' => $tahapNormalized,
            ],
            $defaults
        );
    }
}