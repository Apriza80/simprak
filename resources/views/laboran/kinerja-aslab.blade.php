@extends('layouts.app')

@section('title', 'Kinerja Aslab - SIMPRAK')
@section('page-title', 'Kinerja Aslab')
@section('role-badge', 'Laboran')
@section('user-initial', 'LB')

@section('sidebar-menu')
    <a href="/laboran" class="nav-menu-link">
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
    <a href="/laboran/kinerja-aslab" class="nav-menu-link active">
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
    <!-- Pencarian Ringkas -->
    <div class="card-simprak p-3 mb-4">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-md-8">
                <input type="text" id="cariAslab" class="form-control form-control-sm" placeholder="Cari nama atau NIM Aslab...">
            </div>
            <div class="col-12 col-md-4 text-md-end">
                <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill">6 Aslab Aktif</span>
            </div>
        </div>
    </div>

    <!-- Daftar Aslab (1 Kartu = 1 Aslab, Ringkas & Bersih) -->
    <div class="row g-3" id="daftarAslabWrapper">
        <!-- Aslab 1 -->
        <div class="col-12 col-md-6 col-lg-4 aslab-card">
            <div class="card-simprak p-3 h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <h6 class="fw-bold text-dark mb-0">Aira Diandra Zanazubir M.</h6>
                        <span class="badge bg-success-subtle text-success">83%</span>
                    </div>
                    <div class="text-muted small mb-3">231080200014</div>

                    <div class="d-flex flex-wrap gap-1 mb-3">
                        <span class="badge bg-light text-dark border fw-medium">2 Mata Praktikum</span>
                        <span class="badge bg-primary-subtle text-primary fw-medium">3 Kelompok</span>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-secondary">Total Diperiksa</span>
                            <span class="fw-semibold text-dark">30 / 36 Mhs</span>
                        </div>
                        <div class="progress" style="height: 6px;">
                            <div class="progress-bar bg-success" style="width: 83%"></div>
                        </div>
                    </div>
                </div>

                <div class="pt-2 border-top d-flex justify-content-between align-items-center">
                    <small class="text-warning-emphasis fw-medium">6 belum dicek</small>
                    <a href="/laboran/kinerja-aslab/detail" class="btn btn-outline-primary btn-sm fw-semibold px-3">
                        Detail <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- Aslab 2 -->
        <div class="col-12 col-md-6 col-lg-4 aslab-card">
            <div class="card-simprak p-3 h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <h6 class="fw-bold text-dark mb-0">M Ubaidillah Dahlan</h6>
                        <span class="badge bg-warning-subtle text-warning-emphasis">50%</span>
                    </div>
                    <div class="text-muted small mb-3">231080200042</div>

                    <div class="d-flex flex-wrap gap-1 mb-3">
                        <span class="badge bg-light text-dark border fw-medium">1 Mata Praktikum</span>
                        <span class="badge bg-primary-subtle text-primary fw-medium">2 Kelompok</span>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-secondary">Total Diperiksa</span>
                            <span class="fw-semibold text-dark">12 / 24 Mhs</span>
                        </div>
                        <div class="progress" style="height: 6px;">
                            <div class="progress-bar bg-warning" style="width: 50%"></div>
                        </div>
                    </div>
                </div>

                <div class="pt-2 border-top d-flex justify-content-between align-items-center">
                    <small class="text-danger fw-medium">12 belum dicek</small>
                    <a href="/laboran/kinerja-aslab/detail" class="btn btn-outline-primary btn-sm fw-semibold px-3">
                        Detail <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- Aslab 3 -->
        <div class="col-12 col-md-6 col-lg-4 aslab-card">
            <div class="card-simprak p-3 h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <h6 class="fw-bold text-dark mb-0">M. Rafi Abiyu</h6>
                        <span class="badge bg-success-subtle text-success">100%</span>
                    </div>
                    <div class="text-muted small mb-3">241080200135</div>

                    <div class="d-flex flex-wrap gap-1 mb-3">
                        <span class="badge bg-light text-dark border fw-medium">2 Mata Praktikum</span>
                        <span class="badge bg-primary-subtle text-primary fw-medium">2 Kelompok</span>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-secondary">Total Diperiksa</span>
                            <span class="fw-semibold text-dark">22 / 22 Mhs</span>
                        </div>
                        <div class="progress" style="height: 6px;">
                            <div class="progress-bar bg-success" style="width: 100%"></div>
                        </div>
                    </div>
                </div>

                <div class="pt-2 border-top d-flex justify-content-between align-items-center">
                    <small class="text-success fw-medium">Semua selesai</small>
                    <a href="/laboran/kinerja-aslab/detail" class="btn btn-outline-primary btn-sm fw-semibold px-3">
                        Detail <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('cariAslab').addEventListener('keyup', function () {
            const keyword = this.value.toLowerCase();
            document.querySelectorAll('.aslab-card').forEach(card => {
                card.style.display = card.innerText.toLowerCase().includes(keyword) ? '' : 'none';
            });
        });
    </script>
@endsection