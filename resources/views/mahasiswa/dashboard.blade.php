@extends('layouts.app')

@section('title', 'Dashboard Mahasiswa - SIMPRAK')
@section('page-title', 'Dashboard')
@section('role-badge', 'Mahasiswa')
@section('user-initial', 'MH')

@section('sidebar-menu')
    @include('mahasiswa.partials.sidebar')
@endsection

@push('styles')
<style>
    .hero-banner {
        border: 1px solid #dbeafe;
        border-radius: 18px;
        background: linear-gradient(125deg, #eff6ff 0%, #ffffff 55%, #f8fafc 100%);
    }

    .stat-tile {
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        background: #ffffff;
        padding: 1.1rem 1.2rem;
        transition: transform 0.16s ease, border-color 0.16s ease, box-shadow 0.16s ease;
    }

    .stat-tile:hover {
        transform: translateY(-2px);
        border-color: #93c5fd;
        box-shadow: 0 10px 24px rgba(37, 99, 235, 0.06);
    }

    .stat-accent-blue { border-top: 3px solid #2563eb; }
    .stat-accent-sky { border-top: 3px solid #0284c7; }
    .stat-accent-amber { border-top: 3px solid #d97706; }
    .stat-accent-emerald { border-top: 3px solid #16a34a; }

    .jadwal-mini-card {
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        background: #ffffff;
        padding: 1rem 1.15rem;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .jadwal-mini-card:hover {
        border-color: #93c5fd;
        box-shadow: 0 6px 18px rgba(15, 23, 42, 0.04);
    }

    .pulse-panel {
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        background: #ffffff;
        padding: 1rem 1.15rem;
    }
</style>
@endpush

@section('content')
    @php
        $user = Auth::user();
        $kelompoks = $kelompoks ?? ($user
            ? $user->kelompoks()->with(['praktikum.sesiPraktikums', 'aslab'])->get()
            : collect());

        $laporanMhs = $user
            ? \App\Models\PengumpulanLaporan::with(['sesiPraktikum.praktikum', 'komentars'])
                ->where('mahasiswa_id', $user->id)
                ->latest('id')
                ->get()
            : collect();

        $jumlahPraktikum = $kelompoks->pluck('praktikum_id')->filter()->unique()->count();
        $jumlahAcc = $laporanMhs->where('tahap', 'acc')->count();
        $jumlahRevisi = $laporanMhs->where('tahap', 'revisi')->count();
        $jumlahFinal = $laporanMhs->where('tahap', 'final')->count();

        $now = \Carbon\Carbon::now();
        $semuaSesi = $kelompoks->flatMap(fn ($k) => $k->praktikum?->sesiPraktikums ?? collect())->unique('id');
        $nearestFinal = $semuaSesi->pluck('final_deadline')->filter()->map(fn ($d) => \Carbon\Carbon::parse($d))->sort()->first();
        $nearestRevisi = $semuaSesi->pluck('revisi_deadline')->filter()->map(fn ($d) => \Carbon\Carbon::parse($d))->sort()->first();
        $nearestAcc = $semuaSesi->pluck('acc_deadline')->filter()->map(fn ($d) => \Carbon\Carbon::parse($d))->sort()->first();

        $formatSelisih = function ($dt, string $emptyText) use ($now): string {
            if (!$dt) return $emptyText;
            $hours = $now->diffInHours($dt, false);
            $days = intdiv((int) abs($hours), 24);
            $remHours = (int) abs($hours) % 24;
            return $hours >= 0
                ? "Sisa {$days}h {$remHours}j"
                : "Lewat {$days}h {$remHours}j";
        };

        $formatJadwalSesi = function ($sesi, string $fallbackTanggal, string $fallbackJam): string {
            if (!$sesi) {
                return "{$fallbackTanggal} · {$fallbackJam}";
            }
            $rawTgl = $sesi->tanggal_mulai ?? $sesi->tanggal_praktikum ?? $sesi->tanggal ?? null;
            $tgl = $fallbackTanggal;
            if (!empty($rawTgl)) {
                try {
                    $tgl = \Carbon\Carbon::parse($rawTgl)->locale('id')->translatedFormat('l, d F Y');
                } catch (\Throwable $e) {
                    $tgl = (string) $rawTgl;
                }
            }

            $jam = $fallbackJam;
            if (!empty($sesi->jam_mulai) && !empty($sesi->jam_selesai)) {
                $jam = substr((string) $sesi->jam_mulai, 0, 5) . '–' . substr((string) $sesi->jam_selesai, 0, 5) . ' WIB';
            } elseif (!empty($sesi->jam_praktikum)) {
                $jam = (string) $sesi->jam_praktikum;
            }

            return "{$tgl} · {$jam}";
        };

        $komentarTerbaru = $laporanMhs->flatMap(function ($lap) {
            return ($lap->komentars ?? collect())->map(function ($k) use ($lap) {
                $k->setAttribute('nama_praktikum', $lap->sesiPraktikum?->praktikum?->nama_praktikum ?? 'Praktikum');
                $k->setAttribute('tahap_label', strtoupper((string) ($lap->tahap ?? 'acc')));
                return $k;
            });
        })->sortByDesc('id')->take(3);
    @endphp

    <!-- Hero Greeting -->
    <div class="hero-banner p-3 p-md-4 mb-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div class="min-w-0">
                <div class="d-inline-flex align-items-center gap-2 small fw-semibold text-primary mb-1">
                    <i class="bi bi-sparkles"></i>
                    <span>Portal Praktikum Mahasiswa</span>
                </div>
                <h3 class="fw-bold text-dark mb-1">Halo, {{ strtoupper($user->name ?? 'Mahasiswa') }}</h3>
                <div class="text-secondary small">
                    NIM {{ $user->nim_nip ?? '-' }} &bull; 2026/2027
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                <a href="{{ route('mahasiswa.praktikum') }}" class="btn btn-light border fw-semibold px-3 py-2">
                    <i class="bi bi-calendar3 me-1"></i> Jadwal
                </a>
                <a href="{{ route('mahasiswa.penilaian') }}" class="btn btn-primary fw-semibold px-3 py-2">
                    <i class="bi bi-upload me-1"></i> Upload Laporan
                </a>
            </div>
        </div>
    </div>

    <!-- 4 Kartu Ringkasan -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="stat-tile stat-accent-blue h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small fw-medium text-secondary">Praktikum Diikuti</span>
                    <i class="bi bi-journal-code text-primary"></i>
                </div>
                <div class="fw-bold text-dark fs-3 lh-1 mb-1">{{ $jumlahPraktikum }}</div>
                <div class="small text-secondary">Tahun ajaran aktif</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="stat-tile stat-accent-sky h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small fw-medium text-secondary">Final</span>
                    <i class="bi bi-patch-check text-info"></i>
                </div>
                <div class="fw-bold text-primary fs-3 lh-1 mb-1">{{ $jumlahFinal }}</div>
                <div class="small text-secondary">{{ $formatSelisih($nearestFinal, 'Belum diatur') }}</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="stat-tile stat-accent-amber h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small fw-medium text-secondary">Revisi</span>
                    <i class="bi bi-arrow-repeat text-warning"></i>
                </div>
                <div class="fw-bold text-warning-emphasis fs-3 lh-1 mb-1">{{ $jumlahRevisi }}</div>
                <div class="small {{ $nearestRevisi && $now->greaterThan($nearestRevisi) ? 'text-danger fw-medium' : 'text-secondary' }}">
                    {{ $formatSelisih($nearestRevisi, 'Belum diatur') }}
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="stat-tile stat-accent-emerald h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small fw-medium text-secondary">ACC</span>
                    <i class="bi bi-check2-circle text-success"></i>
                </div>
                <div class="fw-bold text-success fs-3 lh-1 mb-1">{{ $jumlahAcc }}</div>
                <div class="small text-secondary">{{ $formatSelisih($nearestAcc, 'Deadline belum diatur') }}</div>
            </div>
        </div>
    </div>

    <!-- Konten Utama: Jadwal Praktikum + Panel Pendukung -->
    <div class="row g-4">
        <div class="col-12 col-xl-8">
            <div class="card-simprak p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold text-dark mb-0">Jadwal Praktikum</h5>
                </div>

                <div class="d-flex flex-column gap-3">
                    @forelse ($kelompoks as $kel)
                        @php
                            $praktikum = $kel->praktikum;
                            $sesiList = ($praktikum?->sesiPraktikums ?? collect())->sortBy('nomor_sesi')->values();
                            $sesi1 = $sesiList->firstWhere('nomor_sesi', 1) ?? $sesiList->first();
                            $sesi2 = $sesiList->firstWhere('nomor_sesi', 2) ?? $sesiList->skip(1)->first();

                            $jadwalSesi1 = $formatJadwalSesi($sesi1, 'Senin, 02 November 2026', '07.50–11.10 WIB');
                            $jadwalSesi2 = $formatJadwalSesi($sesi2, 'Senin, 28 Desember 2026', '07.50–11.10 WIB');

                            $detailJadwalUrl = route('mahasiswa.praktikum', [
                                'praktikum_id' => $praktikum?->id,
                                'kelompok_id' => $kel->id,
                            ]);
                        @endphp

                        <div class="jadwal-mini-card">
                            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                                <div class="min-w-0">
                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                        <span class="fw-bold text-dark">{{ $praktikum->nama_praktikum ?? 'Praktikum' }}</span>
                                        <span class="badge bg-primary-subtle text-primary rounded-pill fw-semibold">
                                            {{ $kel->nama_kelompok }}
                                        </span>
                                    </div>
                                    <div class="small text-secondary">
                                        Aslab: <span class="text-dark fw-medium">{{ $kel->aslab->name ?? 'Belum ditugaskan' }}</span>
                                    </div>
                                </div>

                                <div class="small text-secondary">
                                    <div><strong class="text-dark">Sesi 1:</strong> {{ $jadwalSesi1 }}</div>
                                    <div><strong class="text-dark">Sesi 2:</strong> {{ $jadwalSesi2 }}</div>
                                </div>

                                <a href="{{ $detailJadwalUrl }}"
                                   class="btn btn-outline-primary btn-sm fw-semibold px-3 flex-shrink-0 align-self-start align-self-md-center">
                                    Detail
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-secondary small py-4">
                            Belum ada jadwal praktikum terdaftar.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-4 d-flex flex-column gap-3">
            <!-- Koreksi & Catatan Aslab Terbaru -->
            <div class="pulse-panel">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h6 class="fw-bold text-dark mb-0">Catatan Aslab Terbaru</h6>
                    <i class="bi bi-chat-dots text-primary"></i>
                </div>

                @if ($komentarTerbaru->isNotEmpty())
                    <div class="d-flex flex-column gap-2 small">
                        @foreach ($komentarTerbaru as $k)
                            <div class="p-2.5 rounded-3 border bg-light bg-opacity-50">
                                <div class="d-flex justify-content-between gap-2 mb-0.5">
                                    <span class="fw-semibold text-dark text-truncate">{{ $k->nama_praktikum }}</span>
                                    <span class="badge bg-warning-subtle text-warning-emphasis">{{ $k->tahap_label }}</span>
                                </div>
                                <div class="text-secondary text-truncate">{{ $k->isi_komentar ?? '' }}</div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-secondary small">Belum ada catatan koreksi terbaru.</div>
                @endif
            </div>

            <!-- Akses Cepat (2 Item Utama) -->
            <div class="pulse-panel">
                <h6 class="fw-bold text-dark mb-3">Akses Cepat</h6>
                <div class="d-flex flex-column gap-2">
                    <a href="{{ route('mahasiswa.pindah') }}" class="btn btn-light border text-start fw-semibold small py-2 px-3">
                        <i class="bi bi-arrow-left-right text-primary me-2"></i> Ajukan Pindah Kelompok
                    </a>
                    <a href="{{ route('mahasiswa.masukan') }}" class="btn btn-light border text-start fw-semibold small py-2 px-3">
                        <i class="bi bi-chat-left-heart text-success me-2"></i> Kirim Kritik &amp; Saran
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection