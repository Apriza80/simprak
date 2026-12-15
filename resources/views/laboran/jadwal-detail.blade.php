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
    @php
        $kel = $kelompok ?? \App\Models\Kelompok::with(['praktikum.sesiPraktikums', 'aslab', 'anggota'])->first();
        $praktikum = $kel?->praktikum;
        $sesiUrut = $praktikum?->sesiPraktikums?->sortBy('nomor_sesi')->values() ?? collect();
        $sesiPertama = $sesiUrut->first();
        $sesiKedua = $sesiUrut->skip(1)->first();
        $anggotaList = $kel?->anggota ?? collect();
        $waClean = preg_replace('/[^0-9]/', '', (string) ($kel?->aslab?->no_hp ?? ''));

        $pecahJadwal = array_values(array_filter(array_map('trim', explode('|', (string) ($kel?->jadwal ?? '')))));
        $jadwalPertemuan1 = $pecahJadwal[0] ?? ($kel?->jadwal ?? '-');
        $jadwalPertemuan2 = $pecahJadwal[1] ?? ($kel?->jadwal ?? '-');
    @endphp

    @if (session('success'))
        <div class="alert alert-success py-2 px-3 small rounded-3 d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-check-circle-fill flex-shrink-0"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- Navigasi Atas -->
    <div class="mb-3">
        <a href="/laboran/jadwal" class="btn btn-light border btn-sm fw-semibold">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Jadwal
        </a>
    </div>

    <!-- 1. INFORMASI UTAMA SESI PRAKTIKUM -->
    <div class="card-simprak p-3 p-md-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 border-bottom pb-3 mb-3">
            <div class="min-w-0">
                <div class="d-flex flex-wrap gap-2 mb-2">
                    <span class="badge bg-primary-subtle text-primary">{{ $praktikum->tahun_ajaran ?? 'Semester Aktif' }}</span>
                    <span class="badge bg-warning-subtle text-dark fw-semibold">{{ $kel->nama_kelompok ?? 'Kelompok' }}</span>
                </div>
                <h5 class="fw-bold text-dark mb-1">{{ $praktikum->nama_praktikum ?? 'Praktikum' }}</h5>
                <div class="text-secondary small">
                    <i class="bi bi-pc-display text-primary me-1"></i> {{ $praktikum->nama_lab ?? 'Laboratorium' }}
                </div>
            </div>
            <a href="/laboran/kinerja-aslab" class="btn btn-light border btn-sm fw-semibold text-primary flex-shrink-0">
                <i class="bi bi-bar-chart-line me-1"></i> Cek Kinerja Aslab
            </a>
        </div>

        <div class="row g-3 small">
            <!-- Dosen & Aslab -->
            <div class="col-12 col-md-6">
                <div class="p-3 rounded-3 bg-light h-100">
                    <div class="text-muted mb-1" style="font-size: 0.75rem;">Dosen Pengampu</div>
                    <div class="fw-bold text-dark mb-3">{{ $praktikum->dosen_pengampu ?? $kel?->dosen_pengampu ?? '-' }}</div>

                    <div class="text-muted mb-1" style="font-size: 0.75rem;">Asisten Laboratorium (Aslab)</div>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        @if ($kel?->aslab)
                            <span class="fw-bold text-dark">{{ $kel->aslab->name }}</span>
                        @else
                            <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill">
                                <i class="bi bi-hourglass-split me-1"></i> Dalam Pencocokan Akun Aslab
                            </span>
                        @endif

                        @if ($waClean !== '')
                            <a href="https://wa.me/{{ $waClean }}" target="_blank" class="badge bg-success-subtle text-success text-decoration-none px-2 py-1">
                                <i class="bi bi-whatsapp me-1"></i> {{ $kel->aslab->no_hp }}
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Jadwal Pertemuan & Deadline -->
            <div class="col-12 col-md-6">
                <div class="p-3 rounded-3 bg-light h-100">
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <div class="text-muted" style="font-size: 0.75rem;">{{ $sesiPertama->judul_sesi ?? 'Pertemuan 1' }}</div>
                            <div class="fw-semibold text-dark">{{ $jadwalPertemuan1 }}</div>
                            <div class="text-secondary" style="font-size: 0.78rem;">{{ $sesiPertama?->acc_deadline?->format('d M Y • H:i') ?? '-' }}</div>
                        </div>
                        <div class="col-6">
                            <div class="text-muted" style="font-size: 0.75rem;">{{ $sesiKedua->judul_sesi ?? 'Pertemuan 2' }}</div>
                            <div class="fw-semibold text-dark">{{ $jadwalPertemuan2 }}</div>
                            <div class="text-secondary" style="font-size: 0.78rem;">{{ $sesiKedua?->acc_deadline?->format('d M Y • H:i') ?? '-' }}</div>
                        </div>
                    </div>

                    <div class="row g-2 pt-2 border-top">
                        <div class="col-6">
                            <div class="text-warning-emphasis fw-semibold" style="font-size: 0.75rem;">Laporan Sementara</div>
                            <div class="text-dark fw-semibold">
                                {{ $sesiPertama?->revisi_deadline?->format('d M Y • H:i') ?? '-' }}
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="text-danger fw-semibold" style="font-size: 0.75rem;">Laporan Akhir</div>
                            <div class="text-dark fw-semibold">
                                {{ $sesiPertama?->final_deadline?->format('d M Y • H:i') ?? '-' }}
                            </div>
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
                <small class="text-secondary">Total {{ $anggotaList->count() }} Mahasiswa aktif di kelompok ini</small>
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
                    @forelse ($anggotaList as $idx => $mhs)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td class="fw-semibold text-primary">{{ $mhs->nim_nip }}</td>
                            <td class="fw-medium">{{ $mhs->name }}</td>
                            <td class="text-end">
                                <button type="button" class="btn btn-light btn-sm border text-danger" title="Keluarkan dari kelompok" onclick="return confirm('Keluarkan {{ $mhs->name }} dari kelompok ini?')">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-secondary py-3">
                                Belum ada praktikan terdaftar pada kelompok ini.
                            </td>
                        </tr>
                    @endforelse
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