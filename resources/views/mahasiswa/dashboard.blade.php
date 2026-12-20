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
    .stat-link-card {
        display: block;
        text-decoration: none;
        color: inherit;
        transition: transform 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .stat-link-card:hover {
        transform: translateY(-2px);
        border-color: #2563eb;
        box-shadow: 0 8px 20px rgba(37, 99, 235, 0.08);
    }
</style>
@endpush

@section('content')
    @php
        $mhsUser = $user ?? Auth::user();
        $daftarKelompok = $kelompoks ?? ($mhsUser
            ? $mhsUser->kelompoks()->with(['praktikum.sesiPraktikums', 'aslab'])->get()
            : collect());
        $daftarLaporan = $riwayatLaporan ?? ($mhsUser
            ? \App\Models\PengumpulanLaporan::with(['sesiPraktikum.praktikum', 'komentars.aslab'])
                ->where('mahasiswa_id', $mhsUser->id)
                ->latest('uploaded_at')
                ->get()
            : collect());

        $jumlahPraktikum = $daftarKelompok->pluck('praktikum_id')->filter()->unique()->count();
        $jumlahFinal = $daftarLaporan->where('tahap', 'final')->count();
        $jumlahRevisi = $daftarLaporan->where('tahap', 'revisi')->count();
        $jumlahAcc = $daftarLaporan->where('tahap', 'acc')->count();
        $tahunAjaranAktif = $daftarKelompok->first()?->praktikum?->tahun_ajaran ?? 'Ganjil 2026/2027';

        $semuaSesi = $daftarKelompok
            ->flatMap(fn ($kel) => $kel->praktikum?->sesiPraktikums ?? collect())
            ->values();

        $now = \Carbon\Carbon::now();

        $formatCountdown = function ($deadline) use ($now): array {
            if (!$deadline) {
                return ['text' => 'Deadline belum diatur', 'class' => 'text-secondary'];
            }
            $target = $deadline instanceof \Carbon\CarbonInterface ? $deadline : \Carbon\Carbon::parse($deadline);
            $diffMinutes = $now->diffInMinutes($target, false);

            if ($diffMinutes < 0) {
                $absMinutes = abs($diffMinutes);
                $days = intdiv($absMinutes, 1440);
                $hours = intdiv($absMinutes % 1440, 60);
                $label = $days > 0 ? "Lewat {$days}h {$hours}j" : "Lewat {$hours}j";
                return ['text' => $label, 'class' => 'text-danger fw-semibold'];
            }

            $days = intdiv($diffMinutes, 1440);
            $hours = intdiv($diffMinutes % 1440, 60);
            $mins = $diffMinutes % 60;

            if ($days > 0) {
                return ['text' => "Sisa {$days}h {$hours}j", 'class' => 'text-dark fw-medium'];
            }
            if ($hours > 0) {
                return ['text' => "Sisa {$hours}j {$mins}m", 'class' => 'text-warning-emphasis fw-semibold'];
            }
            return ['text' => "Sisa {$mins}m", 'class' => 'text-danger fw-semibold'];
        };

        $nearestFinal = $semuaSesi->pluck('final_deadline')->filter()->sort()->first();
        $nearestRevisi = $semuaSesi->pluck('revisi_deadline')->filter()->sort()->first();
        $nearestAcc = $semuaSesi->pluck('acc_deadline')->filter()->sort()->first();

        $cdFinal = $formatCountdown($nearestFinal);
        $cdRevisi = $formatCountdown($nearestRevisi);
        $cdAcc = $formatCountdown($nearestAcc);

        $formatJadwalSesi = function ($sesi, $fallbackJadwal) {
            if (!$sesi) {
                return $fallbackJadwal ?? '-';
            }
            $tanggal = $sesi->acc_deadline?->format('d M Y')
                ?? ($sesi->tanggal_praktikum ?? $fallbackJadwal ?? '-');

            $jamMulai = $sesi->jam_mulai ?? null;
            $jamSelesai = $sesi->jam_selesai ?? null;

            if ($jamMulai && $jamSelesai) {
                return "{$tanggal} · " . substr((string) $jamMulai, 0, 5) . '–' . substr((string) $jamSelesai, 0, 5);
            }
            if ($sesi->acc_deadline) {
                return $sesi->acc_deadline->format('d M Y · H:i');
            }
            return $tanggal;
        };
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
                <h4 class="fw-bold text-dark mb-0">Halo, {{ $mhsUser->name ?? 'Mahasiswa' }}</h4>
                <div class="text-secondary small mt-2">
                    NIM {{ $mhsUser->nim_nip ?? '-' }} &bull; {{ $tahunAjaranAktif }}
                </div>
            </div>
            <a href="/mahasiswa/penilaian" class="btn btn-primary btn-sm fw-semibold px-3 py-2 align-self-start align-self-sm-auto flex-shrink-0">
                <i class="bi bi-upload me-1"></i> Upload Laporan
            </a>
        </div>
    </div>

    <!-- 4 Card Ringkasan -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card-simprak p-3 p-md-4 h-100">
                <div class="text-secondary small mb-1">Praktikum Diikuti</div>
                <div class="fw-bold text-dark fs-4 fs-md-3 lh-1">{{ $jumlahPraktikum }}</div>
                <div class="small text-secondary mt-2">Tahun ajaran aktif</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <a href="/mahasiswa/penilaian?tahap=final" class="card-simprak stat-link-card p-3 p-md-4 h-100">
                <div class="text-secondary small mb-1">Final</div>
                <div class="fw-bold text-primary fs-4 fs-md-3 lh-1">{{ $jumlahFinal }}</div>
                <div class="small mt-2 {{ $cdFinal['class'] }}"
                     data-deadline="{{ $nearestFinal ? \Carbon\Carbon::parse($nearestFinal)->toIso8601String() : '' }}">
                    {{ $cdFinal['text'] }}
                </div>
            </a>
        </div>
        <div class="col-6 col-lg-3">
            <a href="/mahasiswa/penilaian?tahap=revisi" class="card-simprak stat-link-card p-3 p-md-4 h-100">
                <div class="text-secondary small mb-1">Revisi</div>
                <div class="fw-bold text-warning-emphasis fs-4 fs-md-3 lh-1">{{ $jumlahRevisi }}</div>
                <div class="small mt-2 {{ $cdRevisi['class'] }}"
                     data-deadline="{{ $nearestRevisi ? \Carbon\Carbon::parse($nearestRevisi)->toIso8601String() : '' }}">
                    {{ $cdRevisi['text'] }}
                </div>
            </a>
        </div>
        <div class="col-6 col-lg-3">
            <a href="/mahasiswa/penilaian?tahap=acc" class="card-simprak stat-link-card p-3 p-md-4 h-100">
                <div class="text-secondary small mb-1">ACC</div>
                <div class="fw-bold text-success fs-4 fs-md-3 lh-1">{{ $jumlahAcc }}</div>
                <div class="small mt-2 {{ $cdAcc['class'] }}"
                     data-deadline="{{ $nearestAcc ? \Carbon\Carbon::parse($nearestAcc)->toIso8601String() : '' }}">
                    {{ $cdAcc['text'] }}
                </div>
            </a>
        </div>
    </div>

    <!-- Jadwal Praktikum & Kelompok -->
    <div class="card-simprak p-3 p-md-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-bold text-dark mb-0">Jadwal Praktikum</h6>
            <a href="/mahasiswa/praktikum" class="text-decoration-none small fw-semibold">Selengkapnya &rarr;</a>
        </div>

        <div class="d-flex flex-column gap-3">
            @forelse ($daftarKelompok as $kel)
                @php
                    $praktikum = $kel->praktikum;
                    $sesiUrut = ($praktikum?->sesiPraktikums ?? collect())->sortBy('nomor_sesi')->values();
                    $sesi1 = $sesiUrut->firstWhere('nomor_sesi', 1) ?? $sesiUrut->first();
                    $sesi2 = $sesiUrut->firstWhere('nomor_sesi', 2) ?? $sesiUrut->skip(1)->first();
                    $sesiAktif = $sesi2 ?? $sesi1;
                @endphp
                <div class="p-3 rounded-3 border bg-light bg-opacity-50">
                    <div class="row g-3 align-items-center">
                        <div class="col-12 col-md-5 min-w-0">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <span class="fw-bold text-dark">{{ $praktikum->nama_praktikum ?? 'Praktikum' }}</span>
                                <span class="badge bg-primary-subtle text-primary rounded-pill">{{ $kel->nama_kelompok }}</span>
                            </div>
                            <div class="text-secondary small">Aslab: {{ $kel->aslab->name ?? 'Belum ditugaskan' }}</div>
                        </div>

                        <div class="col-12 col-md-5 small text-secondary">
                            <div class="mb-1">
                                <strong class="text-dark">Sesi 1:</strong>
                                {{ $formatJadwalSesi($sesi1, $kel->jadwal) }}
                            </div>
                            <div>
                                <strong class="text-dark">Sesi 2:</strong>
                                {{ $formatJadwalSesi($sesi2, $kel->jadwal) }}
                            </div>
                        </div>

                        <div class="col-12 col-md-2 d-flex justify-content-end">
                            <a href="/mahasiswa/praktikum/detail?kelompok_id={{ $kel->id }}&praktikum_id={{ $praktikum?->id }}&sesi_id={{ $sesiAktif?->id }}"
                               class="btn btn-outline-primary btn-sm fw-semibold flex-shrink-0">
                                Detail
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="p-3 rounded-3 border bg-light text-secondary small text-center">
                    Belum ada jadwal praktikum yang terdaftar untuk akun Anda.
                </div>
            @endforelse
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function refreshCountdowns() {
        const now = Date.now();
        document.querySelectorAll('[data-deadline]').forEach((el) => {
            const raw = el.getAttribute('data-deadline');
            if (!raw) return;
            const target = new Date(raw).getTime();
            if (Number.isNaN(target)) return;

            const diffMs = target - now;
            const totalMinutes = Math.floor(Math.abs(diffMs) / 60000);
            const days = Math.floor(totalMinutes / 1440);
            const hours = Math.floor((totalMinutes % 1440) / 60);
            const mins = totalMinutes % 60;

            el.classList.remove('text-dark', 'text-secondary', 'text-warning-emphasis', 'text-danger', 'fw-medium', 'fw-semibold');

            if (diffMs < 0) {
                el.textContent = days > 0 ? `Lewat ${days}h ${hours}j` : `Lewat ${hours}j`;
                el.classList.add('text-danger', 'fw-semibold');
            } else if (days > 0) {
                el.textContent = `Sisa ${days}h ${hours}j`;
                el.classList.add('text-dark', 'fw-medium');
            } else if (hours > 0) {
                el.textContent = `Sisa ${hours}j ${mins}m`;
                el.classList.add('text-warning-emphasis', 'fw-semibold');
            } else {
                el.textContent = `Sisa ${mins}m`;
                el.classList.add('text-danger', 'fw-semibold');
            }
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        refreshCountdowns();
        setInterval(refreshCountdowns, 60000);
    });
</script>
@endpush