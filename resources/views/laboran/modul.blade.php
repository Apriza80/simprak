@extends('layouts.app')

@section('title', 'Modul Praktikum - SIMPRAK')
@section('page-title', 'Modul Praktikum')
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
    @php
        $daftarSesi = ($sesis ?? \App\Models\SesiPraktikum::with('praktikum')->orderByDesc('id')->get())
            ->filter(fn ($s) => !empty($s->file_modul))
            ->values();

        $matkulTersedia = $daftarSesi
            ->map(fn ($s) => $s->praktikum->nama_praktikum ?? null)
            ->filter()
            ->unique()
            ->values();
    @endphp

    @if (session('success'))
        <div class="alert alert-success py-2 px-3 small rounded-3 d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-check-circle-fill"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- Header & Tombol Upload Modul -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h6 class="fw-bold text-dark mb-0">Arsip Modul Praktikum</h6>
            <small class="text-secondary">Setiap praktikum terdiri dari Sesi 1 (Modul 1–3) dan Sesi 2 (Modul 4–6).</small>
        </div>
        <a href="/laboran/modul/tambah" class="btn btn-primary btn-sm fw-semibold px-3">
            <i class="bi bi-cloud-arrow-up me-1"></i> Upload Modul
        </a>
    </div>

    <!-- Container Daftar Modul -->
    <div class="card-simprak overflow-hidden">
        <!-- Toolbar Filter Mata Praktikum & Pencarian -->
        <div class="p-3 bg-light border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div style="width: 100%; max-width: 280px;">
                <select id="filterMatkulModul" class="form-select form-select-sm">
                    <option value="all">Semua Mata Praktikum</option>
                    @foreach ($matkulTersedia as $matkul)
                        <option value="{{ $matkul }}">{{ $matkul }}</option>
                    @endforeach
                </select>
            </div>

            <div style="width: 100%; max-width: 260px;">
                <input type="text" id="cariModul" class="form-control form-control-sm" placeholder="Cari judul modul...">
            </div>
        </div>

        <!-- Baris Daftar File Modul -->
        <div class="list-group list-group-flush" id="daftarModulList">
            @forelse ($daftarSesi as $sesi)
                @php
                    $namaMatkul = $sesi->praktikum->nama_praktikum ?? 'Praktikum';
                    $ext = strtoupper(pathinfo($sesi->file_modul, PATHINFO_EXTENSION) ?: 'PDF');
                    $fullPath = storage_path('app/public/' . $sesi->file_modul);
                    $ukuranMb = file_exists($fullPath) ? number_format(filesize($fullPath) / 1048576, 1) . ' MB' : 'File Tersimpan';
                    $urlFile = asset('storage/' . $sesi->file_modul);
                    $badgeSesiClass = ($sesi->nomor_sesi ?? 1) == 2
                        ? 'bg-info-subtle text-info-emphasis'
                        : 'bg-primary-subtle text-primary';
                @endphp
                <div class="list-group-item p-3 d-flex flex-wrap justify-content-between align-items-center gap-3 modul-row" data-matkul="{{ $namaMatkul }}">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 bg-danger-subtle text-danger d-flex align-items-center justify-content-center flex-shrink-0" style="width: 42px; height: 42px;">
                            <i class="bi bi-file-earmark-pdf-fill fs-5"></i>
                        </div>
                        <div>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="fw-bold text-dark small">{{ $sesi->judul_sesi }}</span>
                                <span class="badge {{ $badgeSesiClass }}" style="font-size: 0.7rem;">Sesi {{ $sesi->nomor_sesi ?? 1 }}</span>
                            </div>
                            <div class="text-muted" style="font-size: 0.78rem;">
                                {{ $namaMatkul }} &bull; {{ $ext }} &bull; {{ $ukuranMb }} &bull; Diperbarui {{ $sesi->updated_at ? $sesi->updated_at->format('d M Y') : '-' }}
                            </div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-2 ms-auto">
                        <a href="{{ $urlFile }}" target="_blank" class="btn btn-outline-primary btn-sm fw-medium">
                            <i class="bi bi-eye me-1"></i> Lihat
                        </a>
                        <a href="{{ $urlFile }}" download class="btn btn-light border btn-sm text-secondary fw-medium">
                            <i class="bi bi-download me-1"></i> Unduh
                        </a>
                        <form action="{{ route('laboran.modul.hapus', $sesi->id) }}" method="POST" class="m-0">
                            @csrf
                            <button type="submit" class="btn btn-light border btn-sm text-danger" title="Hapus Modul" onclick="return confirm('Hapus file modul ini?')">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="list-group-item p-4 text-center text-secondary small">
                    Belum ada file modul yang diunggah. Klik <strong>Upload Modul</strong> untuk menambahkan.
                </div>
            @endforelse
        </div>
    </div>

    <script>
        const filterMatkul = document.getElementById('filterMatkulModul');
        const cariModul = document.getElementById('cariModul');

        function filterDaftarModul() {
            const m = filterMatkul.value;
            const q = cariModul.value.toLowerCase();

            document.querySelectorAll('.modul-row').forEach(row => {
                const matchMatkul = (m === 'all' || row.getAttribute('data-matkul') === m);
                const matchText = row.innerText.toLowerCase().includes(q);

                if (matchMatkul && matchText) {
                    row.classList.remove('d-none');
                } else {
                    row.classList.add('d-none');
                }
            });
        }

        filterMatkul.addEventListener('change', filterDaftarModul);
        cariModul.addEventListener('keyup', filterDaftarModul);
    </script>
@endsection