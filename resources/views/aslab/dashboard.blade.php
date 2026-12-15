@extends('layouts.app')

@section('title', 'Dashboard Aslab - SIMPRAK')
@section('page-title', 'Dashboard')
@section('role-badge', 'Aslab')
@section('user-initial', 'AL')

@section('sidebar-menu')
    <a href="/aslab" class="nav-menu-link {{ request()->is('aslab') ? 'active' : '' }}">
        <i class="bi bi-grid-1x2-fill"></i>
        <span>Dashboard</span>
    </a>
    <a href="/aslab/penilaian" class="nav-menu-link {{ request()->is('aslab/penilaian*') ? 'active' : '' }}">
        <i class="bi bi-clipboard-check"></i>
        <span>Penilaian Laporan</span>
    </a>
    <a href="/aslab/pindah" class="nav-menu-link {{ request()->is('aslab/pindah*') ? 'active' : '' }}">
        <i class="bi bi-arrow-left-right"></i>
        <span>Pindah Kelompok</span>
    </a>
    <a href="/aslab/masukan" class="nav-menu-link {{ request()->is('aslab/masukan*') ? 'active' : '' }}">
        <i class="bi bi-chat-square-text"></i>
        <span>Kritik & Saran</span>
    </a>
@endsection

@section('content')
    @php
        $aslabUser = Auth::user();
        $kelompokBinaan = $kelompoks ?? ($aslabUser
            ? \App\Models\Kelompok::with('praktikum')
                ->where('aslab_id', $aslabUser->id)
                ->get()
            : collect());

        $kelompokIds = $kelompokBinaan->pluck('id');
        $semuaLaporan = $laporans ?? \App\Models\PengumpulanLaporan::with(['kelompok', 'sesiPraktikum.praktikum', 'mahasiswa'])
            ->whereIn('kelompok_id', $kelompokIds)
            ->latest('uploaded_at')
            ->get();

        $jumlahKelompok = $kelompokBinaan->count();
        $perluDicek = $semuaLaporan->whereNull('seen_by_aslab_at')->count();
        $tahapRevisi = $semuaLaporan->where('tahap', 'revisi')->count();
        $sudahFinal = $semuaLaporan->where('tahap', 'final')->count();

        $matkulBinaan = $kelompokBinaan
            ->map(fn ($k) => $k->praktikum->nama_praktikum ?? null)
            ->filter()
            ->unique()
            ->implode(', ');
        $tahunAjaran = $kelompokBinaan->first()?->praktikum?->tahun_ajaran ?? 'Ganjil 2026/2027';

        $antreanTerbaru = $semuaLaporan->whereNull('seen_by_aslab_at')->take(5);
        if ($antreanTerbaru->isEmpty()) {
            $antreanTerbaru = $semuaLaporan->take(5);
        }
    @endphp

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-4 mb-4" role="alert">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-check-circle-fill fs-5 flex-shrink-0"></i>
                <span class="fw-medium">{{ session('success') }}</span>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    <!-- Header Ringkas -->
    <div class="card-simprak p-3 p-md-4 mb-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
            <div class="min-w-0">
                <h4 class="fw-bold text-dark mb-0">Halo, {{ $aslabUser->name ?? 'Asisten Laboratorium' }}</h4>
                <div class="text-secondary small mt-2">
                    Asisten Laboratorium &bull; {{ $tahunAjaran }}@if($matkulBinaan) &bull; {{ $matkulBinaan }}@endif
                </div>
            </div>
            <a href="/aslab/penilaian" class="btn btn-primary btn-sm fw-semibold px-3 py-2 align-self-start align-self-sm-auto flex-shrink-0">
                <i class="bi bi-clipboard-check me-1"></i> Cek Laporan
            </a>
        </div>
    </div>

    <!-- 4 Card Ringkasan -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card-simprak p-3 p-md-4 h-100">
                <div class="text-secondary small mb-1">Kelompok Binaan</div>
                <div class="fw-bold text-dark fs-4 fs-md-3 lh-1">{{ $jumlahKelompok }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card-simprak p-3 p-md-4 h-100">
                <div class="text-secondary small mb-1">Perlu Dicek</div>
                <div class="fw-bold text-primary fs-4 fs-md-3 lh-1">{{ $perluDicek }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card-simprak p-3 p-md-4 h-100">
                <div class="text-secondary small mb-1">Tahap Revisi</div>
                <div class="fw-bold text-warning-emphasis fs-4 fs-md-3 lh-1">{{ $tahapRevisi }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card-simprak p-3 p-md-4 h-100">
                <div class="text-secondary small mb-1">Sudah Final</div>
                <div class="fw-bold text-success fs-4 fs-md-3 lh-1">{{ $sudahFinal }}</div>
            </div>
        </div>
    </div>

    <!-- Antrean Pengecekan Terbaru -->
    <div class="card-simprak p-3 p-md-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-bold text-dark mb-0">Antrean Pengecekan Terbaru</h6>
            <a href="/aslab/penilaian" class="text-decoration-none small fw-semibold">Lihat Semua &rarr;</a>
        </div>

        <div class="d-flex flex-column gap-3">
            @forelse ($antreanTerbaru as $index => $lap)
                @php
                    $namaKelompok = $lap->kelompok->nama_kelompok ?? 'Kelompok';
                    $judulSesi = $lap->sesiPraktikum->judul_sesi ?? ('Sesi ' . ($lap->sesiPraktikum->nomor_sesi ?? 1));
                    $namaFile = $lap->file_name_original ?: basename((string) $lap->file_path);
                    $uploadFmt = $lap->uploaded_at ? $lap->uploaded_at->format('d M Y, H.i') : '-';
                    $tahapLabel = match ($lap->tahap) {
                        'final' => 'Final',
                        'revisi' => 'Revisi',
                        default => 'ACC Awal',
                    };
                    $deadlineObj = $lap->tahap === 'final'
                        ? $lap->sesiPraktikum?->final_deadline
                        : ($lap->tahap === 'revisi'
                            ? $lap->sesiPraktikum?->revisi_deadline
                            : $lap->sesiPraktikum?->acc_deadline);
                    $deadlineFmt = $deadlineObj ? $deadlineObj->format('d M Y, H.i') : '-';
                    $badgeClass = $index % 2 === 0
                        ? 'bg-primary-subtle text-primary'
                        : 'bg-info-subtle text-info-emphasis';
                @endphp
                <div class="p-3 rounded-3 border bg-light bg-opacity-50">
                    <div class="row g-3 align-items-center">
                        <div class="col-12 col-md-5 min-w-0">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <span class="fw-bold text-dark">{{ $namaKelompok }}</span>
                                <span class="badge {{ $badgeClass }} rounded-pill">{{ $judulSesi }}</span>
                            </div>
                            <div class="text-secondary small text-break">
                                File: <code>{{ $namaFile }}</code> &bull; Upload: {{ $uploadFmt }}
                            </div>
                        </div>
                        <div class="col-12 col-md-4 small text-secondary">
                            <div><strong class="text-dark">Tahap:</strong> {{ $tahapLabel }}</div>
                            <div><strong class="text-dark">Deadline:</strong> {{ $deadlineFmt }}</div>
                        </div>
                        <div class="col-12 col-md-3 d-flex justify-content-md-end">
                            <a href="/aslab/penilaian" class="btn btn-outline-primary btn-sm fw-semibold flex-shrink-0">Periksa</a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="p-3 rounded-3 border bg-light text-secondary small text-center">
                    Belum ada laporan pada kelompok binaan Anda.
                </div>
            @endforelse
        </div>
    </div>
@endsection