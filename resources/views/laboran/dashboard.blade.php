@extends('layouts.app')

@section('title', 'Dashboard Laboran')
@section('page-title', 'Dashboard')
@section('role-badge', 'Laboran')
@section('user-initial', 'LB')

@section('sidebar-menu')
    <a href="/laboran" class="nav-menu-link active">
        <i class="bi bi-grid-1x2-fill"></i>
        <span>Dashboard</span>
    </a>
    <a href="/laboran/jadwal" class="nav-menu-link">
        <i class="bi bi-calendar-week"></i>
        <span>Jadwal & Kelompok</span>
    </a>
    <a href="/laboran/modul" class="nav-menu-link">
        <i class="bi bi-journal-bookmark"></i>
        <span>Modul Praktikum</span>
    </a>
    <a href="/laboran/kinerja-aslab" class="nav-menu-link">
        <i class="bi bi-bar-chart-line"></i>
        <span>Kinerja Aslab</span>
    </a>
    <a href="/laboran/pindah" class="nav-menu-link">
        <i class="bi bi-arrow-left-right"></i>
        <span>Pindah Kelompok</span>
    </a>
    <a href="/laboran/masukan" class="nav-menu-link">
        <i class="bi bi-chat-square-text"></i>
        <span>Kritik & Saran</span>
    </a>
    <a href="/laboran/akun" class="nav-menu-link">
        <i class="bi bi-person-gear"></i>
        <span>Kelola Akun</span>
    </a>
@endsection

@section('content')
    <div class="mb-4">
        <h5 class="fw-bold text-dark mb-1">Halo, Admin Laboran 👋</h5>
        <p class="text-secondary small mb-0">Ringkasan operasional praktikum semester ini.</p>
    </div>

    <!-- 4 Kartu Ringkasan Utama -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card-simprak p-3 h-100">
                <span class="badge bg-primary-subtle text-primary p-2 rounded-3 mb-2 d-inline-block">
                    <i class="bi bi-calendar-check fs-5"></i>
                </span>
                <h4 class="fw-bold mb-0">{{ $totalKelompok ?? 0 }}</h4>
                <small class="text-muted d-block text-truncate">Jadwal Kelompok</small>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card-simprak p-3 h-100">
                <span class="badge bg-success-subtle text-success p-2 rounded-3 mb-2 d-inline-block">
                    <i class="bi bi-person-badge fs-5"></i>
                </span>
                <h4 class="fw-bold mb-0">{{ $totalAslab ?? 0 }}</h4>
                <small class="text-muted d-block text-truncate">Aslab Aktif</small>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card-simprak p-3 h-100">
                <span class="badge bg-warning-subtle text-warning p-2 rounded-3 mb-2 d-inline-block">
                    <i class="bi bi-arrow-left-right fs-5"></i>
                </span>
                <h4 class="fw-bold text-warning mb-0">{{ $menungguPindah ?? 0 }}</h4>
                <small class="text-muted d-block text-truncate">Pindah Kelompok</small>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card-simprak p-3 h-100">
                <span class="badge bg-info-subtle text-info p-2 rounded-3 mb-2 d-inline-block">
                    <i class="bi bi-chat-dots fs-5"></i>
                </span>
                <h4 class="fw-bold mb-0">{{ \App\Models\KritikSaran::count() }}</h4>
                <small class="text-muted d-block text-truncate">Kritik & Saran</small>
            </div>
        </div>
    </div>

    <!-- Akses Cepat -->
    <div class="card-simprak p-3 p-md-4">
        <h6 class="fw-bold text-dark mb-3">Akses Cepat</h6>
        <div class="row g-2 g-md-3">
            <div class="col-12 col-sm-6 col-lg-3">
                <a href="/laboran/jadwal" class="btn btn-light border w-100 text-start p-3 rounded-3 d-flex align-items-center gap-3">
                    <i class="bi bi-file-earmark-excel text-success fs-4 flex-shrink-0"></i>
                    <div class="min-w-0 flex-grow-1">
                        <div class="fw-semibold small text-dark text-truncate">Jadwal & Import</div>
                        <div class="text-muted text-truncate" style="font-size: 0.75rem;">Upload Excel & kelola</div>
                    </div>
                </a>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <a href="/laboran/kinerja-aslab" class="btn btn-light border w-100 text-start p-3 rounded-3 d-flex align-items-center gap-3">
                    <i class="bi bi-bar-chart-line text-primary fs-4 flex-shrink-0"></i>
                    <div class="min-w-0 flex-grow-1">
                        <div class="fw-semibold small text-dark text-truncate">Kinerja Aslab</div>
                        <div class="text-muted text-truncate" style="font-size: 0.75rem;">Cek progres praktikan</div>
                    </div>
                </a>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <a href="/laboran/pindah" class="btn btn-light border w-100 text-start p-3 rounded-3 d-flex align-items-center gap-3">
                    <i class="bi bi-check2-square text-warning fs-4 flex-shrink-0"></i>
                    <div class="min-w-0 flex-grow-1">
                        <div class="fw-semibold small text-dark text-truncate">Pindah Kelompok</div>
                        <div class="text-muted text-truncate" style="font-size: 0.75rem;">{{ $menungguPindah ?? 0 }} permohonan baru</div>
                    </div>
                </a>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <a href="/laboran/akun" class="btn btn-light border w-100 text-start p-3 rounded-3 d-flex align-items-center gap-3">
                    <i class="bi bi-person-gear text-info fs-4 flex-shrink-0"></i>
                    <div class="min-w-0 flex-grow-1">
                        <div class="fw-semibold small text-dark text-truncate">Kelola Akun</div>
                        <div class="text-muted text-truncate" style="font-size: 0.75rem;">Dosen, Aslab & Mhs</div>
                    </div>
                </a>
            </div>
        </div>
    </div>
@endsection