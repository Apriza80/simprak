@extends('layouts.app')

@section('title', 'Penilaian Laporan Aslab - SIMPRAK')
@section('page-title', 'Penilaian Laporan')
@section('role-badge', 'Aslab')
@section('user-initial', 'AL')

@section('sidebar-menu')
    <a href="/aslab" class="nav-menu-link {{ request()->is('aslab') ? 'active' : '' }}">
        <i class="bi bi-grid-1x2-fill"></i>
        <span>Dashboard</span>
    </a>
    <a href="/aslab/penilaian" class="nav-menu-link {{ request()->is('aslab/penilaian*') ? 'active' : '' }}">
        <i class="bi bi-clipboard-check"></i>
        <span>Penilaian Laporan</span>
    </a>
    <a href="/aslab/pindah" class="nav-menu-link {{ request()->is('aslab/pindah*') ? 'active' : '' }}">
        <i class="bi bi-arrow-left-right"></i>
        <span>Pindah Kelompok</span>
    </a>
    <a href="/aslab/masukan" class="nav-menu-link {{ request()->is('aslab/masukan*') ? 'active' : '' }}">
        <i class="bi bi-chat-square-text"></i>
        <span>Kritik & Saran</span>
    </a>
@endsection

@section('content')
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-4 mb-4" role="alert">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-check-circle-fill fs-5 flex-shrink-0"></i>
                <span class="fw-medium">{{ session('success') }}</span>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    @php
        $aslabUser = Auth::user();
        $kelompokBinaan = $kelompoks ?? ($aslabUser
            ? \App\Models\Kelompok::with(['praktikum.sesiPraktikums', 'anggota'])
                ->where('aslab_id', $aslabUser->id)
                ->get()
            : collect());

        $daftarPraktikum = $praktikums ?? $kelompokBinaan
            ->map(fn ($k) => $k->praktikum)
            ->filter()
            ->unique('id')
            ->values();

        $praktikumDipilih = request('praktikum', $daftarPraktikum->first()?->nama_praktikum ?? 'Algoritma & Pemrograman');

        $kelompokTerfilter = $kelompokBinaan->filter(function ($kel) use ($praktikumDipilih) {
            return ($kel->praktikum->nama_praktikum ?? '') === $praktikumDipilih;
        })->values();

        if ($kelompokTerfilter->isEmpty()) {
            $kelompokTerfilter = $kelompokBinaan->values();
        }

        $sesiTersedia = $sesis ?? $kelompokTerfilter
            ->flatMap(fn ($k) => $k->praktikum?->sesiPraktikums ?? collect())
            ->unique('judul_sesi')
            ->sortBy('nomor_sesi')
            ->values();

        $sesiDipilih = request('sesi', $sesiTersedia->first()?->judul_sesi ?? 'Sesi 2 (Modul 4–6)');
        $tahapDipilih = request('tahap', 'ACC');

        $tahapDbKey = match (strtolower((string) $tahapDipilih)) {
            'revisi' => 'revisi',
            'final' => 'final',
            default => 'acc',
        };

        $sesiObjDipilih = $sesiTersedia->firstWhere('judul_sesi', $sesiDipilih);

        $kelompokIds = $kelompokTerfilter->pluck('id');
        $laporansTerkait = $laporans ?? \App\Models\PengumpulanLaporan::whereIn('kelompok_id', $kelompokIds)
            ->when($sesiObjDipilih, fn ($q) => $q->where('sesi_praktikum_id', $sesiObjDipilih->id))
            ->where('tahap', $tahapDbKey)
            ->orderByDesc('id')
            ->get();
    @endphp

    <!-- 1. Filter Mata Praktikum, Sesi, dan Tahap -->
    <form method="GET" action="/aslab/penilaian" class="card-simprak p-3 p-md-4 mb-4">
        <div class="row g-3 align-items-end">
            <div class="col-12 col-md-4">
                <label class="form-label fw-semibold small text-dark">Mata Praktikum</label>
                <select name="praktikum" class="form-select form-select-sm" onchange="this.form.submit()">
                    @if ($daftarPraktikum->isNotEmpty())
                        @foreach ($daftarPraktikum as $p)
                            <option value="{{ $p->nama_praktikum }}" {{ $praktikumDipilih === $p->nama_praktikum ? 'selected' : '' }}>
                                {{ $p->nama_praktikum }}
                            </option>
                        @endforeach
                    @else
                        <option value="{{ $praktikumDipilih }}" selected>{{ $praktikumDipilih }}</option>
                    @endif
                </select>
            </div>
            <div class="col-6 col-md-4">
                <label class="form-label fw-semibold small text-dark">Sesi Praktikum</label>
                <select name="sesi" class="form-select form-select-sm" onchange="this.form.submit()">
                    @if ($sesiTersedia->isNotEmpty())
                        @foreach ($sesiTersedia as $s)
                            <option value="{{ $s->judul_sesi }}" {{ $sesiDipilih === $s->judul_sesi ? 'selected' : '' }}>
                                {{ $s->judul_sesi }}
                            </option>
                        @endforeach
                    @else
                        <option value="{{ $sesiDipilih }}" selected>{{ $sesiDipilih }}</option>
                    @endif
                </select>
            </div>
            <div class="col-6 col-md-4">
                <label class="form-label fw-semibold small text-dark">Tahap</label>
                <select name="tahap" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="ACC" {{ $tahapDipilih === 'ACC' ? 'selected' : '' }}>ACC</option>
                    <option value="Revisi" {{ $tahapDipilih === 'Revisi' ? 'selected' : '' }}>Revisi</option>
                    <option value="Final" {{ $tahapDipilih === 'Final' ? 'selected' : '' }}>Final</option>
                </select>
            </div>
        </div>
    </form>

    <!-- 2. Daftar Kelompok Binaan (Bisa Dibuka / Ditutup) -->
    <div class="d-flex flex-column gap-3">
        @forelse ($kelompokTerfilter as $index => $kel)
            @php
                $anggotaKel = $kel->anggota ?? collect();
                $totalAnggota = $anggotaKel->count();
                $lapKelompok = $laporansTerkait->where('kelompok_id', $kel->id);
                $jumlahSudah = $anggotaKel->filter(function ($mhs) use ($lapKelompok) {
                    return $lapKelompok->where('mahasiswa_id', $mhs->id)->isNotEmpty();
                })->count();
                $matkulKel = $kel->praktikum->nama_praktikum ?? $praktikumDipilih;
            @endphp

            <div class="card-simprak p-3 p-md-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="min-w-0">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <h6 class="fw-bold text-dark mb-0">{{ $kel->nama_kelompok }}</h6>
                            @if ($kel->jadwal)
                                <span class="badge bg-light text-secondary border rounded-pill">{{ $kel->jadwal }}</span>
                            @endif
                            <span class="badge bg-primary-subtle text-primary rounded-pill">
                                {{ $tahapDipilih }}: {{ $jumlahSudah }}/{{ $totalAnggota }}
                            </span>
                        </div>
                        <div class="text-secondary small">{{ $matkulKel }} &bull; {{ $sesiDipilih }}</div>
                    </div>

                    <button type="button"
                            class="btn btn-light border btn-sm fw-semibold text-dark d-inline-flex align-items-center gap-2 flex-shrink-0"
                            data-bs-toggle="collapse"
                            data-bs-target="#collapseKel{{ $kel->id }}"
                            aria-expanded="{{ $index === 0 ? 'true' : 'false' }}"
                            aria-controls="collapseKel{{ $kel->id }}">
                        <span>Anggota ({{ $totalAnggota }})</span>
                        <i class="bi bi-chevron-down"></i>
                    </button>
                </div>

                <div class="collapse {{ $index === 0 ? 'show' : '' }} mt-3 pt-3 border-top" id="collapseKel{{ $kel->id }}">
                    <div class="d-flex flex-column gap-2">
                        @forelse ($anggotaKel as $mhs)
                            @php
                                $lapMhs = $lapKelompok->where('mahasiswa_id', $mhs->id)->first();
                                $sudah = (bool) $lapMhs;
                                $detailUrl = '/aslab/penilaian/detail?mahasiswa_id=' . $mhs->id
                                    . '&tahap=' . urlencode($tahapDipilih)
                                    . '&sesi=' . urlencode($sesiDipilih)
                                    . ($sesiObjDipilih ? '&sesi_id=' . $sesiObjDipilih->id : '')
                                    . ($lapMhs ? '&laporan_id=' . $lapMhs->id : '');
                            @endphp
                            <div class="p-3 rounded-3 border bg-light bg-opacity-50 d-flex justify-content-between align-items-center gap-2">
                                <div class="d-flex align-items-center gap-3 min-w-0">
                                    @if ($sudah)
                                        <i class="bi bi-check-circle-fill text-success fs-6 flex-shrink-0" title="Sudah"></i>
                                    @else
                                        <i class="bi bi-x-circle-fill text-danger fs-6 flex-shrink-0" title="Belum"></i>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="fw-semibold text-dark small text-truncate">{{ $mhs->name }}</div>
                                        <div class="text-secondary" style="font-size: 0.76rem;">{{ $mhs->nim_nip ?? '-' }}</div>
                                    </div>
                                </div>

                                <a href="{{ $detailUrl }}"
                                    class="btn btn-outline-primary btn-sm fw-semibold flex-shrink-0">
                                    Detail
                                </a>
                            </div>
                        @empty
                            <div class="p-3 rounded-3 border bg-light text-secondary small text-center">
                                Belum ada anggota pada kelompok ini.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        @empty
            <div class="card-simprak p-4 text-center text-secondary small">
                Belum ada kelompok binaan yang terdaftar untuk akun Aslab Anda.
            </div>
        @endforelse
    </div>
@endsection