@extends('layouts.app')

@section('title', 'Dashboard Aslab - SIMPRAK')
@section('page-title', 'Dashboard')
@section('role-badge', 'Aslab')
@section('user-initial', 'AL')

@section('sidebar-menu')
    @include('aslab.partials.sidebar')
@endsection

@push('styles')
<style>
    .aslab-dash a,
    .aslab-dash a:hover,
    .aslab-dash a:focus {
        text-decoration: none !important;
    }

    .kpi-tile {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        height: 100%;
        padding: 1rem 1.1rem;
        border-radius: 16px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
        color: #0f172a !important;
        transition: transform 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .kpi-tile:hover {
        transform: translateY(-2px);
        border-color: #93c5fd;
        box-shadow: 0 10px 24px rgba(15, 23, 42, 0.07);
    }

    .kpi-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        margin-bottom: 0.65rem;
    }

    .kpi-label {
        font-size: 0.82rem;
        font-weight: 600;
        color: #64748b;
        line-height: 1.25;
    }

    .kpi-badge-icon {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 1rem;
    }

    .kpi-value {
        font-size: 1.75rem;
        font-weight: 700;
        line-height: 1.05;
        margin-bottom: 0.35rem;
    }

    .kpi-sub {
        font-size: 0.78rem;
        color: #64748b;
    }

    .dash-panel {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 1.15rem 1.25rem;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
    }

    .queue-row {
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        border-radius: 12px;
        padding: 0.9rem 1rem;
    }

    .deadline-item {
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        border-radius: 12px;
        padding: 0.75rem 0.9rem;
    }

    .empty-state-box {
        border: 1px dashed #cbd5e1;
        background: #f8fafc;
        border-radius: 12px;
        padding: 2rem 1rem;
        text-align: center;
        color: #64748b;
        font-size: 0.875rem;
    }

    @media (min-width: 768px) {
        .kpi-tile,
        .dash-panel {
            padding: 1.35rem 1.45rem;
        }
    }
</style>
@endpush

@section('content')
    @php
        $aslabUser = Auth::user();
        $kelompokBinaan = $kelompoks ?? ($aslabUser
            ? \App\Models\Kelompok::with(['praktikum.sesiPraktikums', 'anggota'])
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

        $antreanTerbaru = $semuaLaporan->whereNull('seen_by_aslab_at')->take(5);
        if ($antreanTerbaru->isEmpty()) {
            $antreanTerbaru = $semuaLaporan->take(5);
        }

        $sesiTerkait = $kelompokBinaan
            ->flatMap(fn ($k) => $k->praktikum?->sesiPraktikums ?? collect())
            ->unique('id')
            ->sortBy(fn ($s) => $s->acc_deadline ?? $s->revisi_deadline ?? $s->final_deadline ?? now()->addYears(5))
            ->take(4);

        $pendingPindah = $pendingPindahCount ?? (\Illuminate\Support\Facades\Schema::hasTable('pindah_kelompoks')
            ? \App\Models\PindahKelompok::where(function ($q) use ($kelompokIds) {
                $q->whereIn('kelompok_asal_id', $kelompokIds)
                    ->orWhereIn('kelompok_tujuan_id', $kelompokIds);
            })->where('status', 'menunggu')->count()
            : 0);
    @endphp

    <div class="aslab-dash">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-4 mb-4" role="alert">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-check-circle-fill fs-5 flex-shrink-0"></i>
                    <span class="fw-medium">{{ session('success') }}</span>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        <!-- Header -->
        <div class="dash-panel mb-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div class="min-w-0">
                    <h4 class="fw-bold text-dark mb-1">Halo, {{ $aslabUser->name ?? 'Asisten Laboratorium' }}</h4>
                    <div class="d-flex flex-wrap align-items-center gap-2 text-secondary small">
                        <span class="d-inline-flex align-items-center gap-1">
                            <i class="bi bi-shield-check text-primary"></i> Asisten Laboratorium
                        </span>
                        <span>&bull;</span>
                        <span>{{ $jumlahKelompok }} Kelompok Aktif</span>
                        @if ($pendingPindah > 0)
                            <a href="/aslab/pindah" class="badge rounded-pill text-bg-warning">
                                {{ $pendingPindah }} Pindah Menunggu
                            </a>
                        @endif
                    </div>
                </div>
                <div class="d-flex flex-column flex-sm-row gap-2 flex-shrink-0">
                    <a href="/aslab/kelompok" class="btn btn-outline-secondary btn-sm fw-semibold px-3 py-2">
                        <i class="bi bi-people me-1"></i> Kelompok Saya
                    </a>
                    <a href="/aslab/penilaian" class="btn btn-primary btn-sm fw-semibold px-3 py-2">
                        <i class="bi bi-clipboard-check me-1"></i> Cek Laporan
                    </a>
                </div>
            </div>
        </div>

        <!-- 4 KPI Card -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-xl-3">
                <a href="/aslab/kelompok" class="kpi-tile">
                    <div class="kpi-top">
                        <span class="kpi-label">Kelompok Binaan</span>
                        <span class="kpi-badge-icon bg-primary-subtle text-primary">
                            <i class="bi bi-people-fill"></i>
                        </span>
                    </div>
                    <div class="kpi-value text-dark">{{ $jumlahKelompok }}</div>
                    <div class="kpi-sub text-primary fw-medium">Lihat daftar &rarr;</div>
                </a>
            </div>

            <div class="col-6 col-xl-3">
                <a href="/aslab/penilaian?status=belum_dicek" class="kpi-tile">
                    <div class="kpi-top">
                        <span class="kpi-label">Perlu Dicek</span>
                        <span class="kpi-badge-icon bg-info-subtle text-info-emphasis">
                            <i class="bi bi-hourglass-split"></i>
                        </span>
                    </div>
                    <div class="kpi-value text-primary">{{ $perluDicek }}</div>
                    <div class="kpi-sub">Antrean laporan baru</div>
                </a>
            </div>

            <div class="col-6 col-xl-3">
                <a href="/aslab/penilaian?tahap=revisi" class="kpi-tile">
                    <div class="kpi-top">
                        <span class="kpi-label">Tahap Revisi</span>
                        <span class="kpi-badge-icon bg-warning-subtle text-warning-emphasis">
                            <i class="bi bi-pencil-square"></i>
                        </span>
                    </div>
                    <div class="kpi-value text-warning-emphasis">{{ $tahapRevisi }}</div>
                    <div class="kpi-sub">Menunggu perbaikan</div>
                </a>
            </div>

            <div class="col-6 col-xl-3">
                <a href="/aslab/penilaian?tahap=final" class="kpi-tile">
                    <div class="kpi-top">
                        <span class="kpi-label">Sudah Final</span>
                        <span class="kpi-badge-icon bg-success-subtle text-success">
                            <i class="bi bi-patch-check-fill"></i>
                        </span>
                    </div>
                    <div class="kpi-value text-success">{{ $sudahFinal }}</div>
                    <div class="kpi-sub">Selesai tahap akhir</div>
                </a>
            </div>
        </div>

        <!-- Antrean & Deadline -->
        <div class="row g-4 align-items-start">
            <div class="col-12 col-lg-8">
                <div class="dash-panel">
                    <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                        <div class="min-w-0">
                            <h6 class="fw-bold text-dark mb-0">Antrean Pengecekan Terbaru</h6>
                            <div class="text-secondary small">Laporan terbaru pada kelompok binaan Anda</div>
                        </div>
                        <a href="/aslab/penilaian" class="small fw-semibold text-primary flex-shrink-0">Lihat Semua &rarr;</a>
                    </div>

                    <div class="d-flex flex-column gap-3">
                        @forelse ($antreanTerbaru as $lap)
                            @php
                                $namaKelompok = $lap->kelompok->nama_kelompok ?? 'Kelompok';
                                $judulSesi = $lap->sesiPraktikum->judul_sesi ?? ('Sesi ' . ($lap->sesiPraktikum->nomor_sesi ?? 1));
                                $namaFile = $lap->nama_file ?: ($lap->file_name_original ?: basename((string) ($lap->path_file ?? $lap->file_path ?? 'file')));
                                $uploadFmt = $lap->uploaded_at ? $lap->uploaded_at->format('d M Y, H:i') : '-';
                                $tahapLabel = match ($lap->tahap) {
                                    'final' => 'Final',
                                    'revisi' => 'Revisi',
                                    default => 'ACC',
                                };
                                $deadlineObj = $lap->sesiPraktikum?->deadlineTahap($lap->tahap ?? 'acc');
                                $deadlineFmt = $deadlineObj ? $deadlineObj->format('d M Y, H:i') : 'Belum diatur';
                                $badgeClass = match ($lap->tahap) {
                                    'final' => 'bg-success-subtle text-success',
                                    'revisi' => 'bg-warning-subtle text-warning-emphasis',
                                    default => 'bg-primary-subtle text-primary',
                                };
                            @endphp
                            <div class="queue-row">
                                <div class="d-flex flex-column flex-sm-row justify-content-between gap-3">
                                    <div class="min-w-0 flex-grow-1">
                                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                            <span class="fw-bold text-dark">{{ $namaKelompok }}</span>
                                            <span class="badge bg-secondary-subtle text-dark rounded-pill">{{ $judulSesi }}</span>
                                            <span class="badge {{ $badgeClass }} rounded-pill">{{ $tahapLabel }}</span>
                                        </div>
                                        <div class="text-secondary small text-truncate mb-1" title="{{ $namaFile }}">
                                            <i class="bi bi-file-earmark-text me-1"></i><code>{{ $namaFile }}</code>
                                        </div>
                                        <div class="d-flex flex-wrap gap-2 text-secondary small">
                                            <span>Upload: <strong>{{ $uploadFmt }}</strong></span>
                                            <span class="d-none d-sm-inline">&bull;</span>
                                            <span>Deadline: <strong>{{ $deadlineFmt }}</strong></span>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-sm-center flex-shrink-0">
                                        <a href="/aslab/penilaian/detail?laporan_id={{ $lap->id }}" class="btn btn-outline-primary btn-sm fw-semibold w-100 px-3">
                                            Periksa
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="empty-state-box">
                                <i class="bi bi-inbox fs-4 d-block mb-1 text-muted"></i>
                                Belum ada laporan pada kelompok binaan Anda.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-4">
                <div class="dash-panel">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold text-dark mb-0">Deadline Terdekat</h6>
                        <a href="/aslab/penilaian" class="small fw-semibold text-primary">Atur</a>
                    </div>

                    <div class="d-flex flex-column gap-2">
                        @forelse ($sesiTerkait as $sesi)
                            @php
                                $nextDeadline = $sesi->acc_deadline ?? $sesi->revisi_deadline ?? $sesi->final_deadline;
                                $isLewat = $nextDeadline ? now()->gt($nextDeadline) : false;
                            @endphp
                            <div class="deadline-item">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                    <div class="fw-semibold text-dark small text-truncate">
                                        {{ $sesi->praktikum->nama_praktikum ?? 'Praktikum' }} &bull; Sesi {{ $sesi->nomor_sesi }}
                                    </div>
                                    <span class="badge rounded-pill flex-shrink-0 {{ !$sesi->is_open ? 'bg-secondary-subtle text-secondary' : ($isLewat ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success') }}">
                                        {{ !$sesi->is_open ? 'Tutup' : ($isLewat ? 'Lewat' : 'Aktif') }}
                                    </span>
                                </div>
                                <div class="text-secondary small">
                                    ACC: {{ $sesi->acc_deadline?->format('d M, H:i') ?? '-' }} &bull;
                                    Rev: {{ $sesi->revisi_deadline?->format('d M, H:i') ?? '-' }}
                                </div>
                            </div>
                        @empty
                            <div class="text-secondary small py-2">Belum ada jadwal deadline sesi.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection