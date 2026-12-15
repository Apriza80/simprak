@extends('layouts.app')

@php
    $praktikum = $kelompok->praktikum ?? null;
    $sesiUrut = $praktikum?->sesiPraktikums?->sortBy('nomor_sesi')->values() ?? collect();
    $sesiPertama = $sesiUrut->first();

    $pecahJadwal = array_values(array_filter(array_map('trim', explode('|', (string) ($kelompok->jadwal ?? '')))));

    $valPraktikum = old('nama_praktikum', $praktikum->nama_praktikum ?? '');
    $valKelas = old('kelas', $kelompok->kelas ?? '1/A1');
    $valKelompok = old('nama_kelompok', $kelompok->nama_kelompok ?? '');
    $valLab = old('nama_lab', $praktikum->nama_lab ?? '');
    $valDosen = old('dosen_pengampu', $praktikum->dosen_pengampu ?? ($kelompok->dosen_pengampu ?? ''));
    $valAslab = old('nama_aslab', $kelompok->aslab?->name ?? '');
    $valWa = old('no_wa_aslab', $kelompok->aslab?->no_hp ?? '');
    $valPert1 = old('pertemuan_1', $pecahJadwal[0] ?? '');
    $valPert2 = old('pertemuan_2', $pecahJadwal[1] ?? '');
    $valRevisi = old('revisi_deadline', $sesiPertama?->revisi_deadline ? $sesiPertama->revisi_deadline->format('Y-m-d\TH:i') : '');
    $valFinal = old('final_deadline', $sesiPertama?->final_deadline ? $sesiPertama->final_deadline->format('Y-m-d\TH:i') : '');

    $daftarMhsText = ($kelompok->anggota ?? collect())
        ->map(fn ($m) => "{$m->nim_nip} - {$m->name}")
        ->implode("\n");
    $valPraktikan = old('daftar_praktikan', $daftarMhsText);
@endphp

@section('title', 'Edit Jadwal - SIMPRAK')
@section('page-title', 'Edit Jadwal')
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
    @php
        $daftarAslab = $aslabs ?? \App\Models\User::where('role', 'aslab')->orderBy('name')->get();
    @endphp

    <div class="d-flex justify-content-between align-items-center mb-3 gap-2">
        <a href="/laboran/jadwal" class="btn btn-light border btn-sm fw-semibold">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
        <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill">Edit Jadwal</span>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-4 mb-3 small" role="alert">
            <div class="fw-medium">{{ $errors->first() }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    <div class="card-simprak p-3 p-md-4">
        <div class="border-bottom pb-3 mb-4">
            <h6 class="fw-bold text-dark mb-1">Edit Jadwal Praktikum</h6>
            <p class="text-secondary small mb-0">Perbarui detail kelas, pengajar, waktu pelaksanaan, dan daftar praktikan.</p>
        </div>

        <form action="{{ route('laboran.jadwal.update', $kelompok->id) }}" method="POST">
            @csrf
            @method('PUT')

            <!-- Bagian 1: Identitas Kelas -->
            <div class="mb-4">
                <div class="text-uppercase fw-bold text-primary mb-3" style="font-size: 0.75rem; letter-spacing: 0.05em;">
1. Identitas Kelas & Ruangan
                </div>
                <div class="row g-3 small">
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold text-dark">Mata Praktikum</label>
                        <input type="text" name="nama_praktikum" value="{{ $valPraktikum }}" class="form-control" placeholder="Algoritma dan Pemrograman" required>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label fw-semibold text-dark">Kelas</label>
                        <input type="text" name="kelas" value="{{ $valKelas }}" class="form-control" placeholder="1/A1" required>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label fw-semibold text-dark">Kelompok</label>
                        <input type="text" name="nama_kelompok" value="{{ $valKelompok }}" class="form-control" placeholder="Kelompok 1" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold text-dark">Laboratorium</label>
                        <input type="text" name="nama_lab" value="{{ $valLab }}" class="form-control" placeholder="LAB Algoritma & Pemrograman" required>
                    </div>
                </div>
            </div>

            <hr class="my-4 text-secondary opacity-25">

            <!-- Bagian 2: Dosen & Asisten -->
            <div class="mb-4">
                <div class="text-uppercase fw-bold text-primary mb-3" style="font-size: 0.75rem; letter-spacing: 0.05em;">
2. Dosen Pengampu & Asisten
                </div>
                <div class="row g-3 small">
                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold text-dark">Dosen Pengampu</label>
                        <input type="text" name="dosen_pengampu" value="{{ $valDosen }}" class="form-control" placeholder="Nama lengkap & gelar" required>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold text-dark">Asisten (Aslab)</label>
                        <input type="text" name="nama_aslab" list="listAslabTerdaftar" value="{{ $valAslab }}" class="form-control" placeholder="Nama lengkap Aslab" required>
                        <datalist id="listAslabTerdaftar">
                            @foreach ($daftarAslab as $aslab)
                                <option value="{{ $aslab->name }}">{{ $aslab->nim_nip }}</option>
                            @endforeach
                        </datalist>
                        <div class="form-text" style="font-size: 0.72rem;">Dicocokkan ke akun Aslab; jika belum ada, jadwal tetap dibuat.</div>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold text-dark">No. WhatsApp Aslab</label>
                        <input type="text" name="no_wa_aslab" value="{{ $valWa }}" class="form-control" placeholder="+62 857-xxxx-xxxx" required>
                    </div>
                </div>
            </div>

            <hr class="my-4 text-secondary opacity-25">

            <!-- Bagian 3: Jadwal & Deadline -->
            <div class="mb-4">
                <div class="text-uppercase fw-bold text-primary mb-3" style="font-size: 0.75rem; letter-spacing: 0.05em;">
3. Waktu Pertemuan & Batas Laporan
                </div>
                <div class="row g-3 small">
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold text-dark">Pertemuan 1</label>
                        <input type="text" name="pertemuan_1" value="{{ $valPert1 }}" class="form-control" placeholder="Senin, 02 Nov 2026 | 07.50-11.10" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold text-dark">Pertemuan 2</label>
                        <input type="text" name="pertemuan_2" value="{{ $valPert2 }}" class="form-control" placeholder="Senin, 28 Des 2026 | 07.50-11.10" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold text-dark">Deadline Laporan Sementara</label>
                        <input type="datetime-local" name="revisi_deadline" value="{{ $valRevisi }}" class="form-control" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold text-dark">Deadline Laporan Akhir</label>
                        <input type="datetime-local" name="final_deadline" value="{{ $valFinal }}" class="form-control" required>
                    </div>
                </div>
            </div>

            <hr class="my-4 text-secondary opacity-25">

            <!-- Bagian 4: Daftar Praktikan -->
            <div class="mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <div class="text-uppercase fw-bold text-primary" style="font-size: 0.75rem; letter-spacing: 0.05em;">
4. Daftar Praktikan
                    </div>
                    <span class="badge bg-light text-secondary border">Format: NIM - Nama</span>
                </div>
                <textarea name="daftar_praktikan" class="form-control small" rows="4" placeholder="261080200008 - ALANG SATRIO WICAKSONO&#10;261080200011 - RISKY NENDRA ARDIAN SYAH" required>{{ $valPraktikan }}</textarea>
            </div>

            <!-- Tombol Aksi -->
            <div class="pt-3 border-top d-flex flex-column-reverse flex-sm-row justify-content-end gap-2">
                <a href="/laboran/jadwal" class="btn btn-light border px-4 fw-semibold">Batal</a>
                <button type="submit" class="btn btn-primary px-4 fw-semibold">
                    <i class="bi bi-check-lg me-1"></i> Perbarui Jadwal
                </button>
            </div>
        </form>
    </div>
@endsection