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
    <!-- Banner Sapaan & Pengingat Tenggat Waktu -->
    <div class="card-simprak p-3 p-md-4 mb-4 border-start border-primary border-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="text-primary fw-semibold small mb-1">Semester Ganjil 2026/2027 &bull; Kelas 1/A1</div>
                <h5 class="fw-bold text-dark mb-1">Halo, {{ Auth::user()->name ?? 'ALANG SATRIO WICAKSONO' }}!</h5>
                <p class="text-secondary small mb-0">
                    NIM: <span class="fw-semibold text-dark">{{ Auth::user()->nim ?? '261080200008' }}</span> &bull; Kamu terdaftar pada <strong>2 mata praktikum</strong> aktif semester ini.
                </p>
            </div>
            <a href="/mahasiswa/praktikum" class="btn btn-primary btn-sm fw-semibold px-3">
                <i class="bi bi-upload me-1"></i> Upload Laporan
            </a>
        </div>
    </div>

    <!-- Baris Ringkasan Status Singkat (3 Kolom Kompak) -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="card-simprak p-3 d-flex align-items-center gap-3">
                <div class="rounded-3 bg-primary-subtle text-primary d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px;">
                    <i class="bi bi-journals fs-5"></i>
                </div>
                <div>
                    <div class="text-muted small">Praktikum Diikuti</div>
                    <div class="fw-bold text-dark fs-5">2 Mata Kuliah</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card-simprak p-3 d-flex align-items-center gap-3">
                <div class="rounded-3 bg-warning-subtle text-warning-emphasis d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px;">
                    <i class="bi bi-clock-history fs-5"></i>
                </div>
                <div>
                    <div class="text-muted small">Menunggu Pengumpulan</div>
                    <div class="fw-bold text-dark fs-5">1 Laporan Akhir</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card-simprak p-3 d-flex align-items-center gap-3">
                <div class="rounded-3 bg-success-subtle text-success d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px;">
                    <i class="bi bi-check2-circle fs-5"></i>
                </div>
                <div>
                    <div class="text-muted small">Laporan Di-ACC</div>
                    <div class="fw-bold text-dark fs-5">2 Laporan</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Daftar Praktikum Aktif & Jadwal Terdekat (Model List Group Rapi) -->
    <div class="card-simprak overflow-hidden">
        <div class="p-3 bg-light border-bottom d-flex justify-content-between align-items-center">
            <h6 class="fw-bold text-dark mb-0">Praktikum Saya Semester Ini</h6>
            <a href="/mahasiswa/praktikum" class="text-decoration-none small fw-semibold">Lihat Semua Detail &rarr;</a>
        </div>

        <div class="list-group list-group-flush">
            <!-- Praktikum 1 -->
            <div class="list-group-item p-3 p-md-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                    <div>
                        <span class="badge bg-primary-subtle text-primary mb-1">Kelompok A1-1</span>
                        <h6 class="fw-bold text-dark mb-0">Algoritma & Pemrograman</h6>
                        <small class="text-muted">LAB Algoritma & Pemrograman &bull; Aslab: Aira Diandra Zanazubir M.</small>
                    </div>
                    <span class="badge bg-warning-subtle text-warning-emphasis px-2 py-1">
                        <i class="bi bi-exclamation-circle me-1"></i> Batas Lap. Akhir: 02 Jan 2027
                    </span>
                </div>

                <div class="row g-2 small text-secondary mt-2 pt-2 border-top align-items-center">
                    <div class="col-12 col-md-4">
                        <i class="bi bi-calendar-event text-primary me-1"></i>
                        <strong>Sesi 1 (Modul 1–3):</strong> Senin, 02 Nov 2026
                    </div>
                    <div class="col-12 col-md-4">
                        <i class="bi bi-calendar-check text-success me-1"></i>
                        <strong>Sesi 2 (Modul 4–6):</strong> Senin, 28 Des 2026
                    </div>
                    <div class="col-12 col-md-4 text-md-end mt-2 mt-md-0">
                        <a href="/mahasiswa/praktikum" class="btn btn-outline-primary btn-sm fw-semibold">
                            Buka Modul & Laporan &rarr;
                        </a>
                    </div>
                </div>
            </div>

            <!-- Praktikum 2 -->
            <div class="list-group-item p-3 p-md-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                    <div>
                        <span class="badge bg-info-subtle text-info-emphasis mb-1">Kelompok A1-2</span>
                        <h6 class="fw-bold text-dark mb-0">Basis Data</h6>
                        <small class="text-muted">LAB Basis Data &bull; Aslab: M Ubaidillah Dahlan</small>
                    </div>
                    <span class="badge bg-success-subtle text-success px-2 py-1">
                        <i class="bi bi-check-circle me-1"></i> Semua Laporan Di-ACC
                    </span>
                </div>

                <div class="row g-2 small text-secondary mt-2 pt-2 border-top align-items-center">
                    <div class="col-12 col-md-4">
                        <i class="bi bi-calendar-event text-primary me-1"></i>
                        <strong>Sesi 1 (Modul 1–3):</strong> Rabu, 04 Nov 2026
                    </div>
                    <div class="col-12 col-md-4">
                        <i class="bi bi-calendar-check text-success me-1"></i>
                        <strong>Sesi 2 (Modul 4–6):</strong> Rabu, 30 Des 2026
                    </div>
                    <div class="col-12 col-md-4 text-md-end mt-2 mt-md-0">
                        <a href="/mahasiswa/praktikum" class="btn btn-light border btn-sm fw-semibold text-secondary">
                            Lihat Riwayat & Modul &rarr;
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection