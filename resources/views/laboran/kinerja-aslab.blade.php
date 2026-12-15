@extends('layouts.app')

@section('title', 'Kinerja Aslab - SIMPRAK')
@section('page-title', 'Kinerja Aslab')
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
    @php
        $daftarAslab = ($aslabs ?? \App\Models\User::where('role', 'aslab')
            ->withCount('kelompokAslab')
            ->with(['kelompokAslab.praktikum', 'kelompokAslab.anggota'])
            ->get())->loadMissing(['kelompokAslab.praktikum', 'kelompokAslab.anggota']);

        $semuaKelompokIds = $daftarAslab->flatMap(fn ($a) => $a->kelompokAslab->pluck('id'))->unique();
        $semuaLaporanAslab = \App\Models\PengumpulanLaporan::whereIn('kelompok_id', $semuaKelompokIds)->get();
    @endphp

    <!-- Pencarian Ringkas -->
    <div class="card-simprak p-3 mb-4">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-md-8">
                <input type="text" id="cariAslab" class="form-control form-control-sm" placeholder="Cari nama atau NIM Aslab...">
            </div>
            <div class="col-12 col-md-4 text-md-end">
                <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill">{{ $daftarAslab->count() }} Aslab Aktif</span>
            </div>
        </div>
    </div>

    <!-- Daftar Aslab (1 Kartu = 1 Aslab, Ringkas & Bersih) -->
    <div class="row g-3" id="daftarAslabWrapper">
        @forelse ($daftarAslab as $aslab)
            @php
                $kelompokAmpu = $aslab->kelompokAslab ?? collect();
                $jumlahKelompok = $kelompokAmpu->count();
                $jumlahMatkul = $kelompokAmpu->pluck('praktikum_id')->filter()->unique()->count();

                // Samakan satuan hitungan per entri anggota pada tiap kelompok yang diampu
                $semuaSlotAnggota = $kelompokAmpu->flatMap(fn ($k) => $k->anggota->map(function ($m) use ($k) {
                    return [
                        'kelompok_id' => $k->id,
                        'mahasiswa_id' => $m->id,
                    ];
                }));

                $totalTarget = $semuaSlotAnggota->count();
                $kelIds = $kelompokAmpu->pluck('id');
                $lapKel = $semuaLaporanAslab->whereIn('kelompok_id', $kelIds);

                $sudahDicek = $semuaSlotAnggota->filter(function ($slot) use ($lapKel) {
                    $lap = $lapKel
                        ->where('kelompok_id', $slot['kelompok_id'])
                        ->where('mahasiswa_id', $slot['mahasiswa_id'])
                        ->first();
                    return $lap && !is_null($lap->seen_by_aslab_at);
                })->count();

                $persen = $totalTarget > 0 ? min(100, (int) round(($sudahDicek / $totalTarget) * 100)) : 0;
                $sisaBelumDicek = max(0, $totalTarget - $sudahDicek);

                $badgePersenClass = $persen >= 75 ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis';
                $barClass = $persen >= 75 ? 'bg-success' : 'bg-warning';
            @endphp
            <div class="col-12 col-md-6 col-lg-4 aslab-card">
                <div class="card-simprak p-3 h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <h6 class="fw-bold text-dark mb-0">{{ $aslab->name }}</h6>
                            <span class="badge {{ $badgePersenClass }}">{{ $persen }}%</span>
                        </div>
                        <div class="text-muted small mb-3">{{ $aslab->nim_nip }}</div>

                        <div class="d-flex flex-wrap gap-1 mb-3">
                            <span class="badge bg-light text-dark border fw-medium">{{ $jumlahMatkul }} Mata Praktikum</span>
                            <span class="badge bg-primary-subtle text-primary fw-medium">{{ $jumlahKelompok }} Kelompok</span>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-secondary">Total Diperiksa</span>
                                <span class="fw-semibold text-dark">{{ $sudahDicek }} / {{ $totalTarget }} Mhs</span>
                            </div>
                            <div class="progress" style="height: 6px;">
                                <div class="progress-bar {{ $barClass }}" style="width: {{ $persen }}%"></div>
                            </div>
                        </div>
                    </div>

                    <div class="pt-2 border-top d-flex justify-content-between align-items-center gap-2">
                        @if ($sisaBelumDicek === 0 && $totalTarget > 0)
                            <small class="text-success fw-medium">Semua selesai</small>
                        @elseif ($sisaBelumDicek > 6)
                            <small class="text-danger fw-medium">{{ $sisaBelumDicek }} belum dicek</small>
                        @else
                            <small class="text-warning-emphasis fw-medium">{{ $sisaBelumDicek }} belum dicek</small>
                        @endif
                        <a href="/laboran/kinerja-aslab/detail?aslab_id={{ $aslab->id }}" class="btn btn-outline-primary btn-sm fw-semibold px-3">
                            Detail <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card-simprak p-4 text-center text-secondary small">
                    Belum ada data Aslab terdaftar.
                </div>
            </div>
        @endforelse
    </div>

    <script>
        document.getElementById('cariAslab').addEventListener('keyup', function () {
            const keyword = this.value.toLowerCase();
            document.querySelectorAll('.aslab-card').forEach(card => {
                card.style.display = card.innerText.toLowerCase().includes(keyword) ? '' : 'none';
            });
        });
    </script>
@endsection