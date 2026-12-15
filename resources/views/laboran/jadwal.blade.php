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
    @php
        $daftarPraktikum = $praktikums ?? \App\Models\Praktikum::with(['sesiPraktikums', 'kelompoks.aslab', 'kelompoks.anggota'])->latest()->get();
        $semuaKelompok = $daftarPraktikum->flatMap(fn ($p) => $p->kelompoks)->pluck('nama_kelompok')->unique()->values();
        $kelompokBelumTertaut = $daftarPraktikum->flatMap(fn ($p) => $p->kelompoks)->filter(fn ($k) => is_null($k->aslab_id));
    @endphp

    @if (session('success'))
        <div class="alert alert-success py-2 px-3 small rounded-3 d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-check-circle-fill flex-shrink-0"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if (session('warning'))
        <div class="alert alert-warning py-2 px-3 small rounded-3 d-flex align-items-start gap-2 mb-3">
            <i class="bi bi-exclamation-triangle-fill flex-shrink-0 mt-0.5"></i>
            <div>
                <div class="fw-bold">Perhatian Pencocokan Akun Aslab</div>
                <div>{{ session('warning') }}</div>
            </div>
        </div>
    @elseif ($kelompokBelumTertaut->isNotEmpty())
        <div class="alert alert-warning py-2 px-3 small rounded-3 d-flex align-items-start gap-2 mb-3">
            <i class="bi bi-exclamation-triangle-fill flex-shrink-0 mt-0.5"></i>
            <div>
                Terdapat <strong>{{ $kelompokBelumTertaut->count() }} kelompok</strong> yang jadwalnya sudah dibuat namun akun Aslab-nya belum tertaut/dalam pencocokan. Silakan buat akun Aslab di menu <a href="/laboran/akun" class="alert-link">Kelola Akun</a>.
            </div>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger py-2 px-3 small rounded-3 d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <!-- 1. BOX IMPORT EXCEL & TOMBOL TAMBAH MANUAL -->
    <div class="card-simprak p-3 p-md-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h6 class="fw-bold text-dark mb-0">Import Jadwal Resmi (Excel)</h6>
                <small class="text-secondary">Membuat jadwal & kelompok serta mencocokkan akun Aslab yang sudah terdaftar.</small>
            </div>
            <a href="/laboran/jadwal/tambah" class="btn btn-primary btn-sm fw-semibold px-3 flex-shrink-0">
                <i class="bi bi-plus-lg me-1"></i> Tambah Manual
            </a>
        </div>

        <form action="{{ route('laboran.jadwal.import') }}" method="POST" enctype="multipart/form-data" class="row g-2 align-items-center">
            @csrf
            <div class="col-12 col-md-8">
                <input type="file" name="file_jadwal" class="form-control" accept=".xlsx,.xls,.csv,.txt" required>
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
                    @foreach ($daftarPraktikum as $p)
                        <option value="{{ $p->nama_praktikum }}">{{ $p->nama_praktikum }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-6">
                <label for="filterKelompok" class="form-label small fw-semibold text-secondary mb-1">Kelompok</label>
                <select id="filterKelompok" class="form-select form-select-sm">
                    <option value="all">Semua Kelompok</option>
                    @foreach ($semuaKelompok as $namaKel)
                        <option value="{{ $namaKel }}">{{ $namaKel }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <!-- 3. DAFTAR JADWAL TERKELOMPOK PER MATA PRAKTIKUM -->
    <div id="daftarJadwalWrapper">
        @forelse ($daftarPraktikum as $p)
            <div class="matkul-group mb-4" data-matkul="{{ $p->nama_praktikum }}">
                <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                    <span class="bg-primary text-white rounded-2 px-2 py-1 small">
                        <i class="bi bi-journal-code"></i>
                    </span>
                    <h6 class="fw-bold text-dark mb-0">{{ $p->nama_praktikum }}</h6>
                </div>

                <div class="row g-3">
                    @forelse ($p->kelompoks as $kel)
                        <div class="col-12 col-md-6 kelompok-item" data-kelompok="{{ $kel->nama_kelompok }}">
                            <div class="card-simprak p-3 h-100 d-flex flex-column justify-content-between">
                                <div>
                                    <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                        <div class="d-flex align-items-center gap-1 flex-wrap">
                                            <span class="badge bg-warning-subtle text-dark fw-semibold px-2 py-1">{{ $kel->nama_kelompok }}</span>
                                            <span class="badge bg-primary-subtle text-primary">{{ $p->tahun_ajaran }}</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                            <a href="{{ route('laboran.jadwal.edit', $kel->id) }}" class="btn btn-light btn-sm border text-primary" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form action="{{ route('laboran.jadwal.hapus', $kel->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus jadwal {{ $kel->nama_kelompok }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-light border btn-sm py-0 px-2 text-danger" title="Hapus Jadwal">
                                                    <i class="bi bi-trash" style="font-size: 0.78rem;"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                    <div class="small text-secondary mb-3 d-flex flex-wrap align-items-center gap-1">
                                        <i class="bi bi-person-badge me-1 text-primary"></i>
                                        <span>Aslab:</span>
                                        @if ($kel->aslab)
                                            <strong class="text-dark">{{ $kel->aslab->name }}</strong>
                                        @else
                                            <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill">
                                                <i class="bi bi-hourglass-split me-1"></i> Dalam Pencocokan Akun Aslab
                                            </span>
                                        @endif
                                    </div>
                                </div>
                                <div class="pt-2 border-top d-flex justify-content-between align-items-center">
                                    <small class="text-muted"><i class="bi bi-people me-1"></i>{{ $kel->anggota->count() }} Praktikan</small>
                                    <a href="/laboran/jadwal/detail?kelompok_id={{ $kel->id }}" class="btn btn-outline-primary btn-sm fw-semibold px-3 flex-shrink-0">
                                        Detail <i class="bi bi-arrow-right ms-1"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-12">
                            <div class="card-simprak p-3 text-secondary small">Belum ada kelompok terdaftar pada mata praktikum ini.</div>
                        </div>
                    @endforelse
                </div>
            </div>
        @empty
            <div class="card-simprak p-4 text-center text-secondary small">
                Belum ada jadwal praktikum. Silakan upload file Excel/CSV atau klik <strong>Tambah Manual</strong>.
            </div>
        @endforelse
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