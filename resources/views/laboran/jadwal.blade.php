@extends('layouts.app')

@section('title', 'Jadwal & Kelompok - SIMPRAK')
@section('page-title', 'Jadwal & Kelompok')
@section('role-badge', 'Laboran')
@section('user-initial', 'LB')

@section('sidebar-menu')
    <a href="/laboran" class="nav-menu-link">
        <i class="bi bi-grid-1x2-fill"></i>
        <span>Dashboard</span>
    </a>
    <a href="/laboran/jadwal" class="nav-menu-link active">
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
    @if (session('success'))
        <div class="alert alert-success py-2 px-3 small rounded-3 d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-check-circle-fill"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- 1. BOX IMPORT EXCEL & TOMBOL TAMBAH MANUAL -->
    <div class="card-simprak p-3 p-md-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h6 class="fw-bold text-dark mb-0">Import Jadwal Resmi (Excel)</h6>
                <small class="text-secondary">Otomatis membuat jadwal, kelompok & akun mahasiswa.</small>
            </div>
            <a href="/laboran/jadwal/tambah" class="btn btn-primary btn-sm fw-semibold px-3">
                <i class="bi bi-plus-lg me-1"></i> Tambah Manual
            </a>
        </div>

        <form action="#" method="POST" enctype="multipart/form-data" class="row g-2 align-items-center">
            @csrf
            <div class="col-12 col-md-8">
                <input type="file" name="file_excel" class="form-control" accept=".xlsx,.xls,.csv" required>
            </div>
            <div class="col-12 col-md-4">
                <button type="submit" class="btn btn-success w-100 fw-semibold">
                    <i class="bi bi-file-earmark-excel me-1"></i> Upload Excel
                </button>
            </div>
        </form>
    </div>

    <!-- 2. JUDUL & FILTER DAFTAR JADWAL PRAKTIKUM -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h6 class="fw-bold text-dark mb-0">Daftar Jadwal Praktikum</h6>
        <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1">TA 2026/2027</span>
    </div>

    <div class="card-simprak p-3 mb-4">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-md-6">
                <label for="filterMatkul" class="form-label small fw-semibold text-secondary mb-1">Mata Praktikum</label>
                <select id="filterMatkul" class="form-select form-select-sm">
                    <option value="all">Semua Mata Praktikum</option>
                    <option value="Algoritma dan Pemrograman">Algoritma dan Pemrograman</option>
                    <option value="Basis Data">Basis Data</option>
                </select>
            </div>
            <div class="col-12 col-md-6">
                <label for="filterKelompok" class="form-label small fw-semibold text-secondary mb-1">Kelompok</label>
                <select id="filterKelompok" class="form-select form-select-sm">
                    <option value="all">Semua Kelompok</option>
                    <option value="Kelompok 1">Kelompok 1</option>
                    <option value="Kelompok 2">Kelompok 2</option>
                </select>
            </div>
        </div>
    </div>

    <!-- 3. DAFTAR JADWAL TERKELOMPOK PER MATA PRAKTIKUM -->
    <div id="daftarJadwalWrapper">
        <!-- GRUP MATA PRAKTIKUM 1 -->
        <div class="matkul-group mb-4" data-matkul="Algoritma dan Pemrograman">
            <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                <span class="bg-primary text-white rounded-2 px-2 py-1 small">
                    <i class="bi bi-journal-code"></i>
                </span>
                <h6 class="fw-bold text-dark mb-0">Algoritma dan Pemrograman</h6>
            </div>

            <div class="row g-3">
                <!-- Kartu Kelompok 1 -->
                <div class="col-12 col-md-6 kelompok-item" data-kelompok="Kelompok 1">
                    <div class="card-simprak p-3 h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                    <span class="badge bg-warning-subtle text-dark fw-semibold px-2 py-1">Kelompok 1</span>
                                    <span class="badge bg-primary-subtle text-primary">Kelas 1/A1</span>
                                </div>
                                <div class="d-flex align-items-center gap-1">
                                    <a href="/laboran/jadwal/tambah" class="btn btn-light border btn-sm py-0 px-2 text-primary" title="Edit Jadwal">
                                        <i class="bi bi-pencil" style="font-size: 0.78rem;"></i>
                                    </a>
                                    <button type="button" class="btn btn-light border btn-sm py-0 px-2 text-danger" title="Hapus Jadwal" onclick="return confirm('Hapus jadwal kelompok ini?')">
                                        <i class="bi bi-trash" style="font-size: 0.78rem;"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="small text-secondary mb-3">
                                <i class="bi bi-person-badge me-1 text-primary"></i>Aslab: <strong class="text-dark">Aira Diandra Z.</strong>
                            </div>
                        </div>
                        <div class="pt-2 border-top d-flex justify-content-between align-items-center">
                            <small class="text-muted"><i class="bi bi-people me-1"></i>12 Praktikan</small>
                            <a href="/laboran/jadwal/detail" class="btn btn-outline-primary btn-sm fw-semibold px-3">
                                Detail <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Kartu Kelompok 2 -->
                <div class="col-12 col-md-6 kelompok-item" data-kelompok="Kelompok 2">
                    <div class="card-simprak p-3 h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                    <span class="badge bg-warning-subtle text-dark fw-semibold px-2 py-1">Kelompok 2</span>
                                    <span class="badge bg-primary-subtle text-primary">Kelas 1/A1</span>
                                </div>
                                <div class="d-flex align-items-center gap-1">
                                    <a href="/laboran/jadwal/tambah" class="btn btn-light border btn-sm py-0 px-2 text-primary" title="Edit Jadwal">
                                        <i class="bi bi-pencil" style="font-size: 0.78rem;"></i>
                                    </a>
                                    <button type="button" class="btn btn-light border btn-sm py-0 px-2 text-danger" title="Hapus Jadwal" onclick="return confirm('Hapus jadwal kelompok ini?')">
                                        <i class="bi bi-trash" style="font-size: 0.78rem;"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="small text-secondary mb-3">
                                <i class="bi bi-person-badge me-1 text-primary"></i>Aslab: <strong class="text-dark">M Ubaidillah Dahlan</strong>
                            </div>
                        </div>
                        <div class="pt-2 border-top d-flex justify-content-between align-items-center">
                            <small class="text-muted"><i class="bi bi-people me-1"></i>12 Praktikan</small>
                            <a href="/laboran/jadwal/detail" class="btn btn-outline-primary btn-sm fw-semibold px-3">
                                Detail <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- GRUP MATA PRAKTIKUM 2 -->
        <div class="matkul-group mb-4" data-matkul="Basis Data">
            <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                <span class="bg-primary text-white rounded-2 px-2 py-1 small">
                    <i class="bi bi-database"></i>
                </span>
                <h6 class="fw-bold text-dark mb-0">Basis Data</h6>
            </div>

            <div class="row g-3">
                <div class="col-12 col-md-6 kelompok-item" data-kelompok="Kelompok 1">
                    <div class="card-simprak p-3 h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                    <span class="badge bg-warning-subtle text-dark fw-semibold px-2 py-1">Kelompok 1</span>
                                    <span class="badge bg-primary-subtle text-primary">Kelas 3/A2</span>
                                </div>
                                <div class="d-flex align-items-center gap-1">
                                    <a href="/laboran/jadwal/tambah" class="btn btn-light border btn-sm py-0 px-2 text-primary" title="Edit Jadwal">
                                        <i class="bi bi-pencil" style="font-size: 0.78rem;"></i>
                                    </a>
                                    <button type="button" class="btn btn-light border btn-sm py-0 px-2 text-danger" title="Hapus Jadwal" onclick="return confirm('Hapus jadwal kelompok ini?')">
                                        <i class="bi bi-trash" style="font-size: 0.78rem;"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="small text-secondary mb-3">
                                <i class="bi bi-person-badge me-1 text-primary"></i>Aslab: <strong class="text-dark">M. Rafi Abiyu</strong>
                            </div>
                        </div>
                        <div class="pt-2 border-top d-flex justify-content-between align-items-center">
                            <small class="text-muted"><i class="bi bi-people me-1"></i>10 Praktikan</small>
                            <a href="/laboran/jadwal/detail" class="btn btn-outline-primary btn-sm fw-semibold px-3">
                                Detail <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const filterMatkul = document.getElementById('filterMatkul');
        const filterKelompok = document.getElementById('filterKelompok');

        function applyFilter() {
            const selectedMatkul = filterMatkul.value;
            const selectedKelompok = filterKelompok.value;

            document.querySelectorAll('.matkul-group').forEach(group => {
                const matkulName = group.getAttribute('data-matkul');
                const matkulMatch = (selectedMatkul === 'all' || matkulName === selectedMatkul);

                if (!matkulMatch) {
                    group.style.display = 'none';
                    return;
                }

                let visibleCards = 0;
                group.querySelectorAll('.kelompok-item').forEach(card => {
                    const kelompokName = card.getAttribute('data-kelompok');
                    const kelompokMatch = (selectedKelompok === 'all' || kelompokName === selectedKelompok);
                    card.style.display = kelompokMatch ? '' : 'none';
                    if (kelompokMatch) visibleCards++;
                });

                group.style.display = visibleCards > 0 ? '' : 'none';
            });
        }

        filterMatkul.addEventListener('change', applyFilter);
        filterKelompok.addEventListener('change', applyFilter);
    </script>
@endsection