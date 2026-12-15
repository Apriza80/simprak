@extends('layouts.app')

@section('title', 'Dashboard Mahasiswa - SIMPRAK')
@section('page-title', 'Dashboard')
@section('role-badge', 'Mahasiswa')
@section('user-initial', 'MH')

@section('sidebar-menu')
    <a href="/mahasiswa" class="nav-menu-link active">
        <i class="bi bi-grid-1x2-fill"></i>
        <span>Dashboard</span>
    </a>
    <a href="/mahasiswa/praktikum" class="nav-menu-link">
        <i class="bi bi-journal-code"></i>
        <span>Praktikum Saya</span>
    </a>
    <a href="/mahasiswa/pindah" class="nav-menu-link">
        <i class="bi bi-arrow-left-right"></i>
        <span>Pindah Kelompok</span>
    </a>
    <a href="/mahasiswa/masukan" class="nav-menu-link">
        <i class="bi bi-chat-square-text"></i>
        <span>Kritik & Saran</span>
    </a>
@endsection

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

    <!-- Header Ringkas: Nama di atas, NIM/Tahun/Kelas di bawah dengan spasi -->
    <div class="card-simprak p-3 p-md-4 mb-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
            <div class="min-w-0">
                <h4 class="fw-bold text-dark mb-0">Halo, {{ $mhsUser->name ?? 'Mahasiswa' }}</h4>
                <div class="text-secondary small mt-2">
                    NIM {{ $mhsUser->nim_nip ?? '-' }} &bull; {{ $tahunAjaranAktif }}
                </div>
            </div>
            <a href="/mahasiswa/praktikum" class="btn btn-primary btn-sm fw-semibold px-3 py-2 align-self-start align-self-sm-auto flex-shrink-0">
                <i class="bi bi-upload me-1"></i> Upload Laporan
            </a>
        </div>
    </div>

    <!-- 4 Card Ringkasan: Praktikum Diikuti, Final, Revisi, ACC -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card-simprak p-3 p-md-4 h-100">
                <div class="text-secondary small mb-1">Praktikum Diikuti</div>
                <div class="fw-bold text-dark fs-4 fs-md-3 lh-1">{{ $jumlahPraktikum }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card-simprak p-3 p-md-4 h-100">
                <div class="text-secondary small mb-1">Final</div>
                <div class="fw-bold text-primary fs-4 fs-md-3 lh-1">{{ $jumlahFinal }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card-simprak p-3 p-md-4 h-100">
                <div class="text-secondary small mb-1">Revisi</div>
                <div class="fw-bold text-warning-emphasis fs-4 fs-md-3 lh-1">{{ $jumlahRevisi }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card-simprak p-3 p-md-4 h-100">
                <div class="text-secondary small mb-1">ACC</div>
                <div class="fw-bold text-success fs-4 fs-md-3 lh-1">{{ $jumlahAcc }}</div>
            </div>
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
                    $deadlineBadge = $sesiAktif?->final_deadline
                        ? 'Lap. Akhir: ' . $sesiAktif->final_deadline->format('d M Y')
                        : ($sesiAktif?->revisi_deadline
                            ? 'Revisi: ' . $sesiAktif->revisi_deadline->format('d M Y')
                            : ($kel->jadwal ?? 'Jadwal Aktif'));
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

                        <div class="col-12 col-md-4 small text-secondary">
                            <div class="mb-1">
                                <strong class="text-dark">Sesi 1 (M1–3):</strong>
                                {{ $sesi1?->acc_deadline?->format('d M Y') ?? ($kel->jadwal ?? '-') }}
                            </div>
                            <div>
                                <strong class="text-dark">Sesi 2 (M4–6):</strong>
                                {{ $sesi2?->acc_deadline?->format('d M Y') ?? ($kel->jadwal ?? '-') }}
                            </div>
                        </div>

                        <div class="col-12 col-md-3 d-flex flex-row flex-md-column align-items-center align-items-md-end justify-content-between gap-2">
                            <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-2 py-1">
                                {{ $deadlineBadge }}
                            </span>
                            <a href="/mahasiswa/praktikum/detail?praktikum_id={{ $praktikum?->id }}&sesi_id={{ $sesiAktif?->id }}" class="btn btn-outline-primary btn-sm fw-semibold flex-shrink-0">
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