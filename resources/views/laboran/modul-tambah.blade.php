@extends('layouts.app')

@section('title', 'Upload Modul - SIMPRAK')
@section('page-title', 'Upload Modul')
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
    <a href="/laboran/modul" class="nav-menu-link active">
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
    <div class="mb-3">
        <a href="/laboran/modul" class="btn btn-light border btn-sm fw-semibold">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Modul Praktikum
        </a>
    </div>

    <div class="card-simprak p-3 p-md-4" style="max-width: 680px;">
        <div class="border-bottom pb-3 mb-4">
            <h6 class="fw-bold text-dark mb-1">Upload Modul Praktikum</h6>
            <p class="text-secondary small mb-0">Pilih mata praktikum dan sesi praktikum (Sesi 1: Modul 1–3 atau Sesi 2: Modul 4–6).</p>
        </div>

        <form action="/laboran/modul/simpan-demo" method="POST" enctype="multipart/form-data" class="small">
            @csrf
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label for="pilihMatkulModul" class="form-label fw-semibold text-dark">Mata Praktikum</label>
                    <select id="pilihMatkulModul" name="mata_praktikum" class="form-select" required>
                        <option value="Algoritma & Pemrograman">Algoritma & Pemrograman</option>
                        <option value="Basis Data">Basis Data</option>
                        <option value="Jaringan Komputer">Jaringan Komputer</option>
                    </select>
                </div>

                <div class="col-12 col-md-6">
                    <label for="pilihSesiModul" class="form-label fw-semibold text-dark">Sesi Praktikum</label>
                    <select id="pilihSesiModul" name="sesi" class="form-select" required>
                        <option value="1 - 3">Sesi 1 (Modul 1 - 3)</option>
                        <option value="4 - 6">Sesi 2 (Modul 4 - 6)</option>
                    </select>
                </div>

                <div class="col-12">
                    <label for="judulModulOtomatis" class="form-label fw-semibold text-dark">Judul Modul</label>
                    <input type="text" id="judulModulOtomatis" name="judul" class="form-control bg-light fw-medium" value="Modul Algoritma & Pemrograman 1 - 3" required>
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold text-dark">File Dokumen Modul (PDF / DOCX)</label>
                    <input type="file" name="file_modul" accept=".pdf,.doc,.docx" class="form-control" required>
                </div>

                <div class="col-12 pt-3 border-top d-flex flex-column-reverse flex-sm-row justify-content-end gap-2">
                    <a href="/laboran/modul" class="btn btn-light border px-4 fw-semibold">Batal</a>
                    <button type="submit" class="btn btn-primary px-4 fw-semibold">
                        <i class="bi bi-cloud-arrow-up me-1"></i> Unggah Modul
                    </button>
                </div>
            </div>
        </form>
    </div>

    <script>
        const matkulEl = document.getElementById('pilihMatkulModul');
        const sesiEl = document.getElementById('pilihSesiModul');
        const judulEl = document.getElementById('judulModulOtomatis');

        function updateJudulModul() {
            judulEl.value = `Modul ${matkulEl.value} ${sesiEl.value}`;
        }

        matkulEl.addEventListener('change', updateJudulModul);
        sesiEl.addEventListener('change', updateJudulModul);
    </script>
@endsection