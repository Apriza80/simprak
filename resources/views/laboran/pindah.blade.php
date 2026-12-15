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
    @php
        $daftarPengajuan = $pengajuans ?? \App\Models\PindahKelompok::with([
            'mahasiswa',
            'praktikum',
            'kelompokAsal',
            'kelompokTujuan',
        ])->latest()->get();

        $jumlahMenunggu = $daftarPengajuan->where('status', 'menunggu')->count();
        $grupPraktikum = $daftarPengajuan->groupBy(fn ($item) => $item->praktikum->nama_praktikum ?? 'Praktikum');
        $semuaNamaKelompok = $daftarPengajuan->flatMap(fn ($item) => [
            $item->kelompokAsal->nama_kelompok ?? null,
            $item->kelompokTujuan->nama_kelompok ?? null,
        ])->filter()->unique()->values();
    @endphp

    @if (session('success'))
        <div class="alert alert-success py-2 px-3 small rounded-3 d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-check-circle-fill"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger py-2 px-3 small rounded-3 d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <!-- Header Ringkas -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h6 class="fw-bold text-dark mb-0">Permohonan Pindah Kelompok</h6>
        <span class="badge bg-warning-subtle text-warning-emphasis px-3 py-2 rounded-pill">{{ $jumlahMenunggu }} Menunggu</span>
    </div>

    <!-- Filter Dropdown Mata Praktikum & Kelompok -->
    <div class="card-simprak p-3 mb-4">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-md-6">
                <label for="filterMatkulPindah" class="form-label small fw-semibold text-secondary mb-1">Mata Praktikum</label>
                <select id="filterMatkulPindah" class="form-select form-select-sm">
                    <option value="all">Semua Mata Praktikum</option>
                    @foreach ($grupPraktikum->keys() as $namaMatkul)
                        <option value="{{ $namaMatkul }}">{{ $namaMatkul }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-6">
                <label for="filterKelompokPindah" class="form-label small fw-semibold text-secondary mb-1">Kelompok</label>
                <select id="filterKelompokPindah" class="form-select form-select-sm">
                    <option value="all">Semua Kelompok</option>
                    @foreach ($semuaNamaKelompok as $namaKel)
                        <option value="{{ $namaKel }}">{{ $namaKel }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <!-- Daftar Permohonan Terkelompok per Mata Praktikum -->
    <div id="daftarPindahWrapper">
        @forelse ($grupPraktikum as $namaMatkul => $items)
            <div class="pindah-matkul-group mb-4" data-matkul="{{ $namaMatkul }}">
                <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                    <span class="bg-primary text-white rounded-2 px-2 py-1 small">
                        <i class="bi bi-journal-code"></i>
                    </span>
                    <h6 class="fw-bold text-dark mb-0">{{ $namaMatkul }}</h6>
                </div>

                <div class="row g-3">
                    @foreach ($items as $item)
                        @php
                            $asalNama = $item->kelompokAsal->nama_kelompok ?? 'Kelompok Asal';
                            $tujuanNama = $item->kelompokTujuan->nama_kelompok ?? 'Kelompok Tujuan';
                            $ta = $item->praktikum->tahun_ajaran ?? '';
                            $statusBadge = match ($item->status) {
                                'disetujui' => ['bg-success-subtle text-success', 'Disetujui'],
                                'ditolak' => ['bg-danger-subtle text-danger', 'Ditolak'],
                                default => ['bg-warning-subtle text-warning-emphasis', 'Menunggu'],
                            };
                        @endphp
                        <div class="col-12 col-lg-6 pindah-item" data-kelompok="{{ $asalNama }} {{ $tujuanNama }}">
                            <div class="card-simprak p-3 h-100 d-flex flex-column justify-content-between">
                                <div>
                                    <!-- Identitas Mahasiswa -->
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                                        <div>
                                            <div class="fw-bold text-dark">{{ $item->mahasiswa->name ?? 'Mahasiswa' }}</div>
                                            <small class="text-muted">
                                                {{ $item->mahasiswa->nim_nip ?? '-' }} &bull; {{ $item->created_at ? $item->created_at->format('d M Y') : '-' }}
                                            </small>
                                        </div>
                                        <span class="badge {{ $statusBadge[0] }}">{{ $statusBadge[1] }}</span>
                                    </div>

                                    <!-- Alur Perpindahan -->
                                    <div class="p-2 px-3 rounded-3 bg-light small mb-2 d-flex align-items-center justify-content-between gap-2">
                                        <div>
                                            <span class="text-muted d-block" style="font-size: 0.7rem;">Dari</span>
                                            <strong class="text-dark">{{ $asalNama }} @if($ta) ({{ $ta }}) @endif</strong>
                                        </div>
                                        <i class="bi bi-arrow-right text-primary"></i>
                                        <div class="text-end">
                                            <span class="text-muted d-block" style="font-size: 0.7rem;">Ke</span>
                                            <strong class="text-success">{{ $tujuanNama }} @if($ta) ({{ $ta }}) @endif</strong>
                                        </div>
                                    </div>

                                    <!-- Alasan Mahasiswa -->
                                    <p class="small text-secondary mb-3">
                                        <strong class="text-dark">Alasan Mhs:</strong> {{ $item->alasan }}
                                    </p>

                                    @if ($item->catatan_laboran && $item->status !== 'menunggu')
                                        <div class="p-2 px-3 rounded-3 bg-light border small mb-3">
                                            <strong class="text-dark">Catatan Laboran:</strong> {{ $item->catatan_laboran }}
                                        </div>
                                    @endif
                                </div>

                                @if ($item->status === 'menunggu')
                                    <!-- Form Keputusan & Catatan Laboran -->
                                    <form action="{{ route('laboran.pindah.proses', $item->id) }}" method="POST" class="pt-2 border-top">
                                        @csrf
                                        <div class="mb-2">
                                            <input type="text" name="catatan_laboran" class="form-control form-control-sm" placeholder="Catatan / alasan laboran (wajib jika ditolak)...">
                                        </div>
                                        <div class="d-flex gap-2">
                                            <button type="submit" name="aksi" value="ditolak" class="btn btn-outline-danger btn-sm flex-fill fw-semibold">
                                                <i class="bi bi-x-lg me-1"></i> Tolak
                                            </button>
                                            <button type="submit" name="aksi" value="disetujui" class="btn btn-success btn-sm flex-fill fw-semibold">
                                                <i class="bi bi-check-lg me-1"></i> Setujui
                                            </button>
                                        </div>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="card-simprak p-4 text-center text-secondary small">
                Belum ada permohonan pindah kelompok.
            </div>
        @endforelse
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