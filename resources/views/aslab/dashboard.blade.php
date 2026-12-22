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
    .aslab-hero {
        border: 1px solid #dbeafe;
        border-radius: 18px;
        background: linear-gradient(125deg, #eff6ff 0%, #ffffff 55%, #f8fafc 100%);
    }

    .aslab-stat {
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        background: #ffffff;
        padding: 1.1rem 1.2rem;
        transition: transform 0.16s ease, border-color 0.16s ease, box-shadow 0.16s ease;
    }

    .aslab-stat:hover {
        transform: translateY(-2px);
        border-color: #93c5fd;
        box-shadow: 0 10px 24px rgba(37, 99, 235, 0.06);
    }

    .accent-blue { border-top: 3px solid #2563eb; }
    .accent-sky { border-top: 3px solid #0284c7; }
    .accent-amber { border-top: 3px solid #d97706; }
    .accent-emerald { border-top: 3px solid #16a34a; }

    .queue-item {
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        background: #ffffff;
        padding: 0.95rem 1.1rem;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .queue-item:hover {
        border-color: #93c5fd;
        box-shadow: 0 6px 18px rgba(15, 23, 42, 0.04);
    }

    .side-panel {
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        background: #ffffff;
        padding: 1.1rem 1.2rem;
    }

    .deadline-row {
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        background: #f8fafc;
        padding: 0.75rem 0.9rem;
    }
</style>
@endpush

@section('content')
    @php
        $aslab = $user ?? Auth::user();
        $kelompokList = $kelompoks ?? collect();
        $laporanList = $laporans ?? collect();

        $totalKelompok = $kelompokList->count();
        $jumlahRevisi = $laporanList->where('tahap', 'revisi')->count();
        $jumlahFinal = $laporanList->where('tahap', 'final')->count();
        $perluDicek = $belumDilihat ?? $laporanList->whereNull('seen_by_aslab_at')->count();

        $antreanTerbaru = $laporanList->take(5);

        $now = \Carbon\Carbon::now();
        $daftarSesi = $kelompokList
            ->flatMap(function ($kel) {
                $praktikum = $kel->praktikum;
                return ($praktikum?->sesiPraktikums ?? collect())->map(function ($sesi) use ($praktikum, $kel) {
                    return (object) [
                        'praktikum_id' => $praktikum?->id,
                        'nama_praktikum' => $praktikum?->nama_praktikum ?? 'Praktikum',
                        'kelompok_id' => $kel->id,
                        'nomor_sesi' => (int) ($sesi->nomor_sesi ?? 1),
                        'acc_deadline' => $sesi->acc_deadline,
                        'revisi_deadline' => $sesi->revisi_deadline,
                        'final_deadline' => $sesi->final_deadline,
                    ];
                });
            })
            ->unique(fn ($item) => $item->praktikum_id . '-' . $item->nomor_sesi)
            ->sortBy([
                ['nomor_sesi', 'asc'],
                ['nama_praktikum', 'asc'],
            ])
            ->take(4)
            ->values();
    @endphp

    <!-- Hero Header (Tanpa Tombol "Kelompok Saya") -->
    <div class="aslab-hero p-3 p-md-4 mb-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div class="min-w-0">
                <div class="d-inline-flex align-items-center gap-2 small fw-semibold text-primary mb-1">
                    <i class="bi bi-shield-check"></i>
                    <span>Panel Asisten Laboratorium</span>
                </div>
                <h3 class="fw-bold text-dark mb-1">Halo, {{ $aslab->name ?? 'Aslab' }}</h3>
                <div class="text-secondary small">
                    {{ $totalKelompok }} Kelompok Binaan Aktif
                </div>
            </div>

            <a href="{{ route('aslab.penilaian') }}" class="btn btn-primary fw-semibold px-4 py-2 flex-shrink-0 align-self-start align-self-md-center">
                <i class="bi bi-clipboard-check me-1"></i> Cek Laporan
            </a>
        </div>
    </div>

    <!-- 4 Kartu Ringkasan -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="aslab-stat accent-blue h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small fw-medium text-secondary">Kelompok Binaan</span>
                    <i class="bi bi-people text-primary"></i>
                </div>
                <div class="fw-bold text-dark fs-3 lh-1 mb-1">{{ $totalKelompok }}</div>
                <a href="{{ route('aslab.kelompok') }}" class="small text-primary text-decoration-none fw-medium">Lihat daftar &rarr;</a>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="aslab-stat accent-sky h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small fw-medium text-secondary">Perlu Dicek</span>
                    <i class="bi bi-hourglass-split text-info"></i>
                </div>
                <div class="fw-bold text-primary fs-3 lh-1 mb-1">{{ $perluDicek }}</div>
                <div class="small text-secondary">Laporan baru masuk</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="aslab-stat accent-amber h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small fw-medium text-secondary">Tahap Revisi</span>
                    <i class="bi bi-pencil-square text-warning"></i>
                </div>
                <div class="fw-bold text-warning-emphasis fs-3 lh-1 mb-1">{{ $jumlahRevisi }}</div>
                <div class="small text-secondary">Menunggu perbaikan</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="aslab-stat accent-emerald h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small fw-medium text-secondary">Sudah Final</span>
                    <i class="bi bi-patch-check text-success"></i>
                </div>
                <div class="fw-bold text-success fs-3 lh-1 mb-1">{{ $jumlahFinal }}</div>
                <div class="small text-secondary">Selesai tahap akhir</div>
            </div>
        </div>
    </div>

    <!-- Konten Utama -->
    <div class="row g-4">
        <!-- Antrean Pengecekan (Ringkas & Bersih) -->
        <div class="col-12 col-xl-8">
            <div class="card-simprak p-3 p-md-4 h-100">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h5 class="fw-bold text-dark mb-0">Antrean Pengecekan</h5>
                        <div class="text-secondary small">Laporan terbaru yang masuk</div>
                    </div>
                    <a href="{{ route('aslab.penilaian') }}" class="small fw-semibold text-primary text-decoration-none">
                        Lihat Semua &rarr;
                    </a>
                </div>

                <div class="d-flex flex-column gap-2.5">
                    @forelse ($antreanTerbaru as $lap)
                        @php
                            $tahapKey = strtolower((string) ($lap->tahap ?? 'acc'));
                            $tahapClass = match ($tahapKey) {
                                'revisi' => 'bg-warning-subtle text-warning-emphasis',
                                'final' => 'bg-success-subtle text-success',
                                default => 'bg-primary-subtle text-primary',
                            };
                            $namaPraktikum = $lap->sesiPraktikum?->praktikum?->nama_praktikum ?? 'Praktikum';
                            $namaKelompok = $lap->kelompok?->nama_kelompok ?? 'Kelompok';
                            $namaMhs = $lap->mahasiswa?->name ?? 'Mahasiswa';
                            $waktuRaw = $lap->uploaded_at ?? $lap->created_at;
                            $waktuLabel = $waktuRaw
                                ? \Carbon\Carbon::parse($waktuRaw)->locale('id')->translatedFormat('d M Y · H:i')
                                : '-';
                            $periksaUrl = route('aslab.penilaian.detail', [
                                'laporan_id' => $lap->id,
                                'mahasiswa_id' => $lap->mahasiswa_id,
                                'sesi_id' => $lap->sesi_praktikum_id,
                                'tahap' => $tahapKey,
                            ]);
                        @endphp

                        <div class="queue-item">
                            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                                <div class="min-w-0">
                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                        <span class="fw-bold text-dark">{{ $namaMhs }}</span>
                                        <span class="badge rounded-pill {{ $tahapClass }} fw-semibold">
                                            {{ strtoupper($tahapKey) }}
                                        </span>
                                        @if (is_null($lap->seen_by_aslab_at))
                                            <span class="badge rounded-pill bg-danger-subtle text-danger">Baru</span>
                                        @endif
                                    </div>
                                    <div class="small text-secondary">
                                        {{ $namaPraktikum }} &bull; {{ $namaKelompok }} &bull; {{ $waktuLabel }}
                                    </div>
                                </div>

                                <a href="{{ $periksaUrl }}" class="btn btn-outline-primary btn-sm fw-semibold px-3 flex-shrink-0 align-self-start align-self-sm-center">
                                    Periksa
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-secondary small py-5">
                            <i class="bi bi-inbox fs-3 d-block mb-2 opacity-50"></i>
                            Belum ada laporan masuk untuk diperiksa.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Status Deadline Sesi (Lebih Jelas dari "Deadline Terdekat") -->
        <div class="col-12 col-xl-4">
            <div class="side-panel h-100">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h6 class="fw-bold text-dark mb-0">Status Deadline Sesi</h6>
                        <div class="text-secondary small">Sesi 1 &amp; Sesi 2 binaan Anda</div>
                    </div>
                    <a href="{{ route('aslab.kelompok') }}" class="small fw-semibold text-primary text-decoration-none">
                        Atur &rarr;
                    </a>
                </div>

                <div class="d-flex flex-column gap-2">
                    @forelse ($daftarSesi as $s)
                        @php
                            $accSet = !empty($s->acc_deadline);
                            $revSet = !empty($s->revisi_deadline);
                            $finSet = !empty($s->final_deadline);
                            $terisi = ($accSet ? 1 : 0) + ($revSet ? 1 : 0) + ($finSet ? 1 : 0);

                            if ($terisi === 0) {
                                $statusBadge = ['label' => 'Belum Diatur', 'class' => 'bg-secondary-subtle text-secondary'];
                            } elseif ($terisi < 3) {
                                $statusBadge = ['label' => 'Sebagian', 'class' => 'bg-warning-subtle text-warning-emphasis'];
                            } else {
                                $statusBadge = ['label' => 'Lengkap', 'class' => 'bg-success-subtle text-success'];
                            }
                        @endphp

                        <div class="deadline-row">
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                <span class="fw-semibold text-dark small text-truncate">
                                    {{ $s->nama_praktikum }} &bull; Sesi {{ $s->nomor_sesi }}
                                </span>
                                <span class="badge rounded-pill {{ $statusBadge['class'] }}" style="font-size: 0.7rem;">
                                    {{ $statusBadge['label'] }}
                                </span>
                            </div>
                            <div class="small text-secondary">
                                ACC: {{ $accSet ? \Carbon\Carbon::parse($s->acc_deadline)->format('d M') : '-' }}
                                &bull; Rev: {{ $revSet ? \Carbon\Carbon::parse($s->revisi_deadline)->format('d M') : '-' }}
                                &bull; Fin: {{ $finSet ? \Carbon\Carbon::parse($s->final_deadline)->format('d M') : '-' }}
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-secondary small py-4">
                            Belum ada sesi praktikum.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection