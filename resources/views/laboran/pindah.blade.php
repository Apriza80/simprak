@extends('layouts.app')

@section('title', 'Pindah Kelompok - SIMPRAK')
@section('page-title', 'Pindah Kelompok')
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
    <a href="/laboran/kinerja-aslab" class="nav-menu-link">
        <i class="bi bi-bar-chart-line"></i>
        <span>Kinerja Aslab</span>
    </a>
    <a href="/laboran/pindah" class="nav-menu-link active">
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

    <!-- Header Ringkas -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h6 class="fw-bold text-dark mb-0">Permohonan Pindah Kelompok</h6>
        <span class="badge bg-warning-subtle text-warning-emphasis px-3 py-2 rounded-pill">2 Menunggu</span>
    </div>

    <!-- Filter Dropdown Mata Praktikum & Kelompok -->
    <div class="card-simprak p-3 mb-4">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-md-6">
                <label for="filterMatkulPindah" class="form-label small fw-semibold text-secondary mb-1">Mata Praktikum</label>
                <select id="filterMatkulPindah" class="form-select form-select-sm">
                    <option value="all">Semua Mata Praktikum</option>
                    <option value="Algoritma dan Pemrograman">Algoritma dan Pemrograman</option>
                    <option value="Basis Data">Basis Data</option>
                </select>
            </div>
            <div class="col-12 col-md-6">
                <label for="filterKelompokPindah" class="form-label small fw-semibold text-secondary mb-1">Kelompok</label>
                <select id="filterKelompokPindah" class="form-select form-select-sm">
                    <option value="all">Semua Kelompok</option>
                    <option value="Kelompok 1">Kelompok 1</option>
                    <option value="Kelompok 2">Kelompok 2</option>
                    <option value="Kelompok 3">Kelompok 3</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Daftar Permohonan Terkelompok per Mata Praktikum -->
    <div id="daftarPindahWrapper">
        <!-- GRUP 1: ALGORITMA DAN PEMROGRAMAN -->
        <div class="pindah-matkul-group mb-4" data-matkul="Algoritma dan Pemrograman">
            <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                <span class="bg-primary text-white rounded-2 px-2 py-1 small">
                    <i class="bi bi-journal-code"></i>
                </span>
                <h6 class="fw-bold text-dark mb-0">Algoritma dan Pemrograman</h6>
            </div>

            <div class="row g-3">
                <!-- Kartu Permohonan 1 -->
                <div class="col-12 col-lg-6 pindah-item" data-kelompok="Kelompok 1 Kelompok 2">
                    <div class="card-simprak p-3 h-100 d-flex flex-column justify-content-between">
                        <div>
                            <!-- Identitas Mahasiswa -->
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                                <div>
                                    <div class="fw-bold text-dark">GALA PRIMA</div>
                                    <small class="text-muted">261080200019 &bull; 15 Nov 2026</small>
                                </div>
                                <span class="badge bg-warning-subtle text-warning-emphasis">Menunggu</span>
                            </div>

                            <!-- Alur Perpindahan -->
                            <div class="p-2 px-3 rounded-3 bg-light small mb-2 d-flex align-items-center justify-content-between gap-2">
                                <div>
                                    <span class="text-muted d-block" style="font-size: 0.7rem;">Dari</span>
                                    <strong class="text-dark">Kelompok 1 (1/A1)</strong>
                                </div>
                                <i class="bi bi-arrow-right text-primary"></i>
                                <div class="text-end">
                                    <span class="text-muted d-block" style="font-size: 0.7rem;">Ke</span>
                                    <strong class="text-success">Kelompok 2 (1/A1)</strong>
                                </div>
                            </div>

                            <!-- Alasan Mahasiswa -->
                            <p class="small text-secondary mb-3">
                                <strong class="text-dark">Alasan Mhs:</strong> Jadwal bentrok dengan kegiatan UKM kampus.
                            </p>
                        </div>

                        <!-- Form Keputusan & Catatan Laboran -->
                        <form action="#" method="POST" class="pt-2 border-top">
                            @csrf
                            <div class="mb-2">
                                <input type="text" name="catatan_laboran" class="form-control form-control-sm" placeholder="Catatan / alasan laboran (wajib jika ditolak)...">
                            </div>
                            <div class="d-flex gap-2">
                                <button type="submit" name="aksi" value="tolak" class="btn btn-outline-danger btn-sm flex-fill fw-semibold">
                                    <i class="bi bi-x-lg me-1"></i> Tolak
                                </button>
                                <button type="submit" name="aksi" value="setujui" class="btn btn-success btn-sm flex-fill fw-semibold">
                                    <i class="bi bi-check-lg me-1"></i> Setujui
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- GRUP 2: BASIS DATA -->
        <div class="pindah-matkul-group mb-4" data-matkul="Basis Data">
            <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                <span class="bg-primary text-white rounded-2 px-2 py-1 small">
                    <i class="bi bi-database"></i>
                </span>
                <h6 class="fw-bold text-dark mb-0">Basis Data</h6>
            </div>

            <div class="row g-3">
                <!-- Kartu Permohonan 2 -->
                <div class="col-12 col-lg-6 pindah-item" data-kelompok="Kelompok 1 Kelompok 3">
                    <div class="card-simprak p-3 h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                                <div>
                                    <div class="fw-bold text-dark">SITI FATIMA</div>
                                    <small class="text-muted">261080200032 &bull; 16 Nov 2026</small>
                                </div>
                                <span class="badge bg-warning-subtle text-warning-emphasis">Menunggu</span>
                            </div>

                            <div class="p-2 px-3 rounded-3 bg-light small mb-2 d-flex align-items-center justify-content-between gap-2">
                                <div>
                                    <span class="text-muted d-block" style="font-size: 0.7rem;">Dari</span>
                                    <strong class="text-dark">Kelompok 1 (3/A2)</strong>
                                </div>
                                <i class="bi bi-arrow-right text-primary"></i>
                                <div class="text-end">
                                    <span class="text-muted d-block" style="font-size: 0.7rem;">Ke</span>
                                    <strong class="text-success">Kelompok 3 (3/B1)</strong>
                                </div>
                            </div>

                            <p class="small text-secondary mb-3">
                                <strong class="text-dark">Alasan Mhs:</strong> Mengikuti perubahan kelas KRS dari 3/A2 ke 3/B1.
                            </p>
                        </div>

                        <form action="#" method="POST" class="pt-2 border-top">
                            @csrf
                            <div class="mb-2">
                                <input type="text" name="catatan_laboran" class="form-control form-control-sm" placeholder="Catatan / alasan laboran (wajib jika ditolak)...">
                            </div>
                            <div class="d-flex gap-2">
                                <button type="submit" name="aksi" value="tolak" class="btn btn-outline-danger btn-sm flex-fill fw-semibold">
                                    <i class="bi bi-x-lg me-1"></i> Tolak
                                </button>
                                <button type="submit" name="aksi" value="setujui" class="btn btn-success btn-sm flex-fill fw-semibold">
                                    <i class="bi bi-check-lg me-1"></i> Setujui
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const filterMatkulPindah = document.getElementById('filterMatkulPindah');
        const filterKelompokPindah = document.getElementById('filterKelompokPindah');

        function filterPindah() {
            const m = filterMatkulPindah.value;
            const k = filterKelompokPindah.value;

            document.querySelectorAll('.pindah-matkul-group').forEach(group => {
                const matkulMatch = (m === 'all' || group.getAttribute('data-matkul') === m);
                if (!matkulMatch) {
                    group.style.display = 'none';
                    return;
                }

                let visible = 0;
                group.querySelectorAll('.pindah-item').forEach(card => {
                    const kelMatch = (k === 'all' || card.getAttribute('data-kelompok').includes(k));
                    card.style.display = kelMatch ? '' : 'none';
                    if (kelMatch) visible++;
                });

                group.style.display = visible > 0 ? '' : 'none';
            });
        }

        filterMatkulPindah.addEventListener('change', filterPindah);
        filterKelompokPindah.addEventListener('change', filterPindah);
    </script>
@endsection