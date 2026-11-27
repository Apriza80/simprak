@extends('layouts.app')

@section('title', 'Detail Kinerja Aslab - SIMPRAK')
@section('page-title', 'Detail Kinerja Aslab')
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
    <div class="mb-3">
        <a href="/laboran/kinerja-aslab" class="btn btn-light border btn-sm fw-semibold">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Aslab
        </a>
    </div>

    <!-- 1. PROFIL ASLAB & PILIHAN KELOMPOK YANG DIAMPU -->
    <div class="card-simprak p-3 p-md-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 pb-3 mb-3 border-bottom">
            <div>
                <h5 class="fw-bold text-dark mb-1">Aira Diandra Zanazubir Moedjamil</h5>
                <small class="text-secondary">NIM: 231080200014 &bull; Mengampu 3 Kelompok (2 Mata Praktikum)</small>
            </div>
            <a href="https://wa.me/6285722960077" target="_blank" class="btn btn-success btn-sm fw-semibold">
                <i class="bi bi-whatsapp me-1"></i> Hubungi Aslab
            </a>
        </div>

        <!-- Dropdown Pilih Kelompok Ampuan Aslab -->
        <div class="mb-3">
            <label for="pilihKelompokAmpu" class="form-label small fw-semibold text-secondary mb-1">
                Pilih Kelompok Praktikum yang Diampu
            </label>
            <select id="pilihKelompokAmpu" class="form-select fw-medium">
                <option value="kel1">Algoritma & Pemrograman — Kelas 1/A1 — Kelompok 1 (12 Mahasiswa)</option>
                <option value="kel2">Algoritma & Pemrograman — Kelas 1/B1 — Kelompok 3 (12 Mahasiswa)</option>
                <option value="kel3">Basis Data — Kelas 3/A2 — Kelompok 2 (12 Mahasiswa)</option>
            </select>
        </div>

        <!-- Ringkasan 4 Tahap Progres (2 kolom di HP, 4 kolom di Laptop) -->
        <div class="row g-2 text-center">
            <div class="col-6 col-md-3">
                <div class="p-2 p-md-3 rounded-3 bg-success-subtle h-100">
                    <div class="fw-bold fs-5 text-success">8</div>
                    <div class="fw-semibold text-success-emphasis" style="font-size: 0.78rem;">Final</div>
                    <small class="text-muted d-block" style="font-size: 0.68rem;">Tuntas disahkan</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-2 p-md-3 rounded-3 bg-danger-subtle h-100">
                    <div class="fw-bold fs-5 text-danger">2</div>
                    <div class="fw-semibold text-danger-emphasis" style="font-size: 0.78rem;">Revisi</div>
                    <small class="text-muted d-block" style="font-size: 0.68rem;">Sudah dicek Aslab</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-2 p-md-3 rounded-3 bg-warning-subtle h-100">
                    <div class="fw-bold fs-5 text-warning-emphasis">1</div>
                    <div class="fw-semibold text-warning-emphasis" style="font-size: 0.78rem;">Sudah ACC</div>
                    <small class="text-muted d-block" style="font-size: 0.68rem;">Menunggu cek Aslab</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-2 p-md-3 rounded-3 bg-light border h-100">
                    <div class="fw-bold fs-5 text-secondary">1</div>
                    <div class="fw-semibold text-secondary" style="font-size: 0.78rem;">Belum Kumpul</div>
                    <small class="text-muted d-block" style="font-size: 0.68rem;">Belum upload ACC</small>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. DAFTAR PROGRES PER MAHASISWA -->
    <div class="card-simprak p-3 p-md-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h6 class="fw-bold text-dark mb-0">Rincian Progres Mahasiswa</h6>
                <small class="text-secondary">Alur: Belum Kumpul &rarr; Sudah ACC &rarr; Revisi &rarr; Final</small>
            </div>
            <div style="width: 100%; max-width: 260px;">
                <select id="filterStatusMhs" class="form-select form-select-sm">
                    <option value="all">Tampilkan Semua Status</option>
                    <option value="Sudah ACC">Sudah ACC (Menunggu Cek Aslab)</option>
                    <option value="Revisi">Revisi (Sudah Dicek Aslab)</option>
                    <option value="Final">Final (Tuntas)</option>
                    <option value="Belum Kumpul">Belum Mengumpulkan</option>
                </select>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small" id="tabelProgresMhs" style="min-width: 540px;">
                <thead class="table-light text-secondary">
                    <tr>
                        <th>Mahasiswa</th>
                        <th>Tahap 1: Laporan ACC</th>
                        <th>Tahap 2: Pemeriksaan Aslab</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Contoh 1: Sudah Final -->
                    <tr>
                        <td>
                            <div class="fw-semibold text-dark">ALANG SATRIO WICAKSONO</div>
                            <div class="text-muted" style="font-size: 0.75rem;">261080200008</div>
                        </td>
                        <td>
                            <span class="badge bg-primary-subtle text-primary">
                                <i class="bi bi-check2 me-1"></i>Sudah ACC
                            </span>
                            <div class="text-muted mt-1" style="font-size: 0.7rem;">Upload: 15 Nov 2026</div>
                        </td>
                        <td>
                            <span class="badge bg-success">
                                <i class="bi bi-patch-check-fill me-1"></i>Final
                            </span>
                            <div class="text-muted mt-1" style="font-size: 0.7rem;">Disahkan: 10 Jan 2027</div>
                        </td>
                    </tr>

                    <!-- Contoh 2: Sudah ACC, Menunggu Cek Aslab -->
                    <tr>
                        <td>
                            <div class="fw-semibold text-dark">RISKY NENDRA ARDIAN SYAH</div>
                            <div class="text-muted" style="font-size: 0.75rem;">261080200011</div>
                        </td>
                        <td>
                            <span class="badge bg-primary-subtle text-primary">
                                <i class="bi bi-check2 me-1"></i>Sudah ACC
                            </span>
                            <div class="text-muted mt-1" style="font-size: 0.7rem;">Upload: 16 Nov 2026</div>
                        </td>
                        <td>
                            <span class="badge bg-warning-subtle text-warning-emphasis">
                                <i class="bi bi-hourglass-split me-1"></i>Menunggu Cek Aslab
                            </span>
                            <div class="text-muted mt-1" style="font-size: 0.7rem;">Belum diperiksa Aslab</div>
                        </td>
                    </tr>

                    <!-- Contoh 3: Sudah Dicek Aslab -> Revisi -->
                    <tr>
                        <td>
                            <div class="fw-semibold text-dark">GALA PRIMA</div>
                            <div class="text-muted" style="font-size: 0.75rem;">261080200019</div>
                        </td>
                        <td>
                            <span class="badge bg-primary-subtle text-primary">
                                <i class="bi bi-check2 me-1"></i>Sudah ACC
                            </span>
                            <div class="text-muted mt-1" style="font-size: 0.7rem;">Upload: 15 Nov 2026</div>
                        </td>
                        <td>
                            <span class="badge bg-danger-subtle text-danger">
                                <i class="bi bi-pencil-square me-1"></i>Revisi
                            </span>
                            <div class="text-muted mt-1" style="font-size: 0.7rem;">Dicek Aslab: 09 Jan 2027</div>
                        </td>
                    </tr>

                    <!-- Contoh 4: Belum Mengumpulkan sama sekali -->
                    <tr>
                        <td>
                            <div class="fw-semibold text-dark">JIHAN HABIBAH NAILAH H.</div>
                            <div class="text-muted" style="font-size: 0.75rem;">261080200021</div>
                        </td>
                        <td>
                            <span class="badge bg-secondary-subtle text-secondary">
                                Belum Kumpul
                            </span>
                            <div class="text-muted mt-1" style="font-size: 0.7rem;">Belum ada unggahan</div>
                        </td>
                        <td>
                            <span class="text-muted" style="font-size: 0.78rem;">Menunggu Tahap 1</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        document.getElementById('filterStatusMhs').addEventListener('change', function () {
            const val = this.value;
            document.querySelectorAll('#tabelProgresMhs tbody tr').forEach(row => {
                if (val === 'all') {
                    row.style.display = '';
                } else if (val === 'Sudah ACC') {
                    row.style.display = row.innerText.includes('Menunggu Cek Aslab') ? '' : 'none';
                } else {
                    row.style.display = row.innerText.includes(val) ? '' : 'none';
                }
            });
        });
    </script>
@endsection