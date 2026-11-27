@extends('layouts.app')

@section('title', 'Detail Jadwal - SIMPRAK')
@section('page-title', 'Detail Jadwal')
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
    <!-- Navigasi Atas -->
    <div class="mb-3">
        <a href="/laboran/jadwal" class="btn btn-light border btn-sm fw-semibold">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Jadwal
        </a>
    </div>

    <!-- 1. INFORMASI UTAMA SESI PRAKTIKUM -->
    <div class="card-simprak p-3 p-md-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 border-bottom pb-3 mb-3">
            <div>
                <div class="d-flex flex-wrap gap-2 mb-2">
                    <span class="badge bg-primary-subtle text-primary">Kelas 1/A1</span>
                    <span class="badge bg-warning-subtle text-dark fw-semibold">Kelompok 1</span>
                </div>
                <h5 class="fw-bold text-dark mb-1">Algoritma dan Pemrograman</h5>
                <div class="text-secondary small">
                    <i class="bi bi-pc-display text-primary me-1"></i> LAB Algoritma dan Pemrograman
                </div>
            </div>
            <a href="/laboran/kinerja-aslab" class="btn btn-light border btn-sm fw-semibold text-primary">
                <i class="bi bi-bar-chart-line me-1"></i> Cek Kinerja Aslab
            </a>
        </div>

        <div class="row g-3 small">
            <!-- Dosen & Aslab -->
            <div class="col-12 col-md-6">
                <div class="p-3 rounded-3 bg-light h-100">
                    <div class="text-muted mb-1" style="font-size: 0.75rem;">Dosen Pengampu</div>
                    <div class="fw-bold text-dark mb-3">Irwan Alnarus Kautsar, S.Kom. M.Kom. Ph.D</div>

                    <div class="text-muted mb-1" style="font-size: 0.75rem;">Asisten Laboratorium (Aslab)</div>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <span class="fw-bold text-dark">Aira Diandra Zanazubir Moedjamil</span>
                        <a href="https://wa.me/6285722960077" target="_blank" class="badge bg-success-subtle text-success text-decoration-none px-2 py-1">
                            <i class="bi bi-whatsapp me-1"></i> +62 857 2296-0077
                        </a>
                    </div>
                </div>
            </div>

            <!-- Jadwal Pertemuan & Deadline -->
            <div class="col-12 col-md-6">
                <div class="p-3 rounded-3 bg-light h-100">
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <div class="text-muted" style="font-size: 0.75rem;">Pertemuan 1</div>
                            <div class="fw-semibold text-dark">Senin, 02 Nov 2026</div>
                            <div class="text-secondary" style="font-size: 0.78rem;">07.50 - 11.10 WIB</div>
                        </div>
                        <div class="col-6">
                            <div class="text-muted" style="font-size: 0.75rem;">Pertemuan 2</div>
                            <div class="fw-semibold text-dark">Senin, 28 Des 2026</div>
                            <div class="text-secondary" style="font-size: 0.78rem;">07.50 - 11.10 WIB</div>
                        </div>
                    </div>

                    <div class="row g-2 pt-2 border-top">
                        <div class="col-6">
                            <div class="text-warning-emphasis fw-semibold" style="font-size: 0.75rem;">Laporan Sementara</div>
                            <div class="text-dark fw-semibold">16 Nov 2026 &bull; 17:00</div>
                        </div>
                        <div class="col-6">
                            <div class="text-danger fw-semibold" style="font-size: 0.75rem;">Laporan Akhir</div>
                            <div class="text-dark fw-semibold">11 Jan 2027 &bull; 17:00</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. DAFTAR ANGGOTA PRAKTIKAN -->
    <div class="card-simprak p-3 p-md-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h6 class="fw-bold text-dark mb-0">Daftar Praktikan Terdaftar</h6>
                <small class="text-secondary">Total 12 Mahasiswa aktif di kelompok ini</small>
            </div>
            <div class="d-flex gap-2" style="width: 100%; max-width: 260px;">
                <input type="text" id="cariPraktikan" class="form-control form-control-sm" placeholder="Cari NIM atau nama...">
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small" id="tabelPraktikan">
                <thead class="table-light text-secondary">
                    <tr>
                        <th style="width: 45px;">No</th>
                        <th>NIM</th>
                        <th>Nama Mahasiswa</th>
                        <th class="text-end" style="width: 70px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>1</td>
                        <td class="fw-semibold text-primary">261080200008</td>
                        <td class="fw-medium">ALANG SATRIO WICAKSONO</td>
                        <td class="text-end"><button class="btn btn-light btn-sm border text-danger" title="Keluarkan dari kelompok"><i class="bi bi-x-lg"></i></button></td>
                    </tr>
                    <tr>
                        <td>2</td>
                        <td class="fw-semibold text-primary">261080200011</td>
                        <td class="fw-medium">RISKY NENDRA ARDIAN SYAH</td>
                        <td class="text-end"><button class="btn btn-light btn-sm border text-danger" title="Keluarkan dari kelompok"><i class="bi bi-x-lg"></i></button></td>
                    </tr>
                    <tr>
                        <td>3</td>
                        <td class="fw-semibold text-primary">261080200019</td>
                        <td class="fw-medium">GALA PRIMA</td>
                        <td class="text-end"><button class="btn btn-light btn-sm border text-danger" title="Keluarkan dari kelompok"><i class="bi bi-x-lg"></i></button></td>
                    </tr>
                    <tr>
                        <td>4</td>
                        <td class="fw-semibold text-primary">261080200021</td>
                        <td class="fw-medium">JIHAN HABIBAH NAILAH HIDAYAH</td>
                        <td class="text-end"><button class="btn btn-light btn-sm border text-danger" title="Keluarkan dari kelompok"><i class="bi bi-x-lg"></i></button></td>
                    </tr>
                    <tr>
                        <td>5</td>
                        <td class="fw-semibold text-primary">261080200022</td>
                        <td class="fw-medium">INDY SALWA SYAHRANI ARIANTO</td>
                        <td class="text-end"><button class="btn btn-light btn-sm border text-danger" title="Keluarkan dari kelompok"><i class="bi bi-x-lg"></i></button></td>
                    </tr>
                    <tr>
                        <td>6</td>
                        <td class="fw-semibold text-primary">261080200031</td>
                        <td class="fw-medium">IBEL MAULANA ABI PRATAMA</td>
                        <td class="text-end"><button class="btn btn-light btn-sm border text-danger" title="Keluarkan dari kelompok"><i class="bi bi-x-lg"></i></button></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Script Pencarian Cepat NIM / Nama -->
    <script>
        document.getElementById('cariPraktikan').addEventListener('keyup', function () {
            const keyword = this.value.toLowerCase();
            document.querySelectorAll('#tabelPraktikan tbody tr').forEach(row => {
                row.style.display = row.innerText.toLowerCase().includes(keyword) ? '' : 'none';
            });
        });
    </script>
@endsection