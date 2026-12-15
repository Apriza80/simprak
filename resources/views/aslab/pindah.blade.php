@extends('layouts.app')

@section('title', 'Pindah Kelompok Aslab - SIMPRAK')
@section('page-title', 'Pindah Kelompok')
@section('role-badge', 'Aslab')
@section('user-initial', 'AL')

@section('sidebar-menu')
    <a href="/aslab" class="nav-menu-link">
        <i class="bi bi-grid-1x2-fill"></i>
        <span>Dashboard</span>
    </a>
    <a href="/aslab/penilaian" class="nav-menu-link">
        <i class="bi bi-clipboard-check"></i>
        <span>Penilaian Laporan</span>
    </a>
    <a href="/aslab/pindah" class="nav-menu-link active">
        <i class="bi bi-arrow-left-right"></i>
        <span>Pindah Kelompok</span>
    </a>
    <a href="/aslab/masukan" class="nav-menu-link">
        <i class="bi bi-chat-square-text"></i>
        <span>Kritik & Saran</span>
    </a>
@endsection

@section('content')
    @php
        $aslabUser = Auth::user();
        $kelompokBinaan = $aslabUser
            ? \App\Models\Kelompok::where('aslab_id', $aslabUser->id)->get()
            : collect();
        $kelompokIds = $kelompokBinaan->pluck('id');
        $praktikumIds = $kelompokBinaan->pluck('praktikum_id')->filter()->unique();

        $daftarPengajuan = $pengajuans ?? \App\Models\PindahKelompok::with([
            'mahasiswa',
            'praktikum',
            'kelompokAsal',
            'kelompokTujuan',
        ])
            ->when($kelompokIds->isNotEmpty() || $praktikumIds->isNotEmpty(), function ($query) use ($kelompokIds, $praktikumIds) {
                $query->where(function ($sub) use ($kelompokIds, $praktikumIds) {
                    if ($kelompokIds->isNotEmpty()) {
                        $sub->whereIn('kelompok_asal_id', $kelompokIds)
                            ->orWhereIn('kelompok_tujuan_id', $kelompokIds);
                    }
                    if ($praktikumIds->isNotEmpty()) {
                        $sub->orWhereIn('praktikum_id', $praktikumIds);
                    }
                });
            })
            ->latest()
            ->get();
    @endphp

    <div class="card-simprak p-3 p-md-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-4 border-bottom">
            <div class="min-w-0">
                <h5 class="fw-bold text-dark mb-1">Ajuan Pindah Kelompok</h5>
                <div class="text-secondary small">Daftar pengajuan pindah kelompok mahasiswa pada praktikum yang kamu ampu.</div>
            </div>
            <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 flex-shrink-0">{{ $daftarPengajuan->count() }} Pengajuan</span>
        </div>

        <div class="d-flex flex-column gap-3 small">
            @forelse ($daftarPengajuan as $item)
                @php
                    $namaMhs = $item->mahasiswa->name ?? 'Mahasiswa';
                    $nimMhs = $item->mahasiswa->nim_nip ?? '-';
                    $namaPraktikum = $item->praktikum->nama_praktikum ?? 'Praktikum';
                    $asalNama = $item->kelompokAsal->nama_kelompok ?? 'Kelompok Asal';
                    $tujuanNama = $item->kelompokTujuan->nama_kelompok ?? 'Kelompok Tujuan';

                    $statusBadge = match ($item->status) {
                        'disetujui' => ['bg-success-subtle text-success', 'Disetujui'],
                        'ditolak' => ['bg-danger-subtle text-danger', 'Ditolak'],
                        default => ['bg-warning-subtle text-warning-emphasis', 'Menunggu Laboran'],
                    };

                    $tglAjukan = $item->created_at ? $item->created_at->format('d M Y') : '-';
                    $tglKonfirmasi = ($item->status !== 'menunggu' && $item->updated_at)
                        ? $item->updated_at->format('d M Y')
                        : null;
                @endphp
                <div class="p-3 rounded-3 border bg-light bg-opacity-50">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                        <div class="min-w-0">
                            <div class="fw-bold text-dark">{{ $namaMhs }} <span class="text-secondary fw-normal">({{ $nimMhs }})</span></div>
                            <div class="text-secondary">{{ $namaPraktikum }} &bull; <strong class="text-dark">{{ $asalNama }}</strong> &rarr; <strong class="text-dark">{{ $tujuanNama }}</strong></div>
                        </div>
                        <span class="badge {{ $statusBadge[0] }} rounded-pill flex-shrink-0">{{ $statusBadge[1] }}</span>
                    </div>
                    <div class="text-dark mb-2">Alasan: {{ $item->alasan }}</div>
                    <div class="text-secondary" style="font-size: 0.78rem;">
                        Diajukan: {{ $tglAjukan }}
                        @if ($tglKonfirmasi)
                            &bull; Dikonfirmasi: {{ $tglKonfirmasi }}
                        @endif
                        @if (!empty($item->catatan_laboran))
                            &bull; {{ $item->catatan_laboran }}
                        @endif
                    </div>
                </div>
            @empty
                <div class="p-3 rounded-3 border bg-light text-secondary text-center">
                    Belum ada pengajuan pindah kelompok pada praktikum yang kamu ampu.
                </div>
            @endforelse
        </div>
    </div>
@endsection