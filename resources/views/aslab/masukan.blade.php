@extends('layouts.app')

@section('title', 'Kritik & Saran Aslab - SIMPRAK')
@section('page-title', 'Kritik & Saran')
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
    <a href="/aslab/pindah" class="nav-menu-link">
        <i class="bi bi-arrow-left-right"></i>
        <span>Pindah Kelompok</span>
    </a>
    <a href="/aslab/masukan" class="nav-menu-link active">
        <i class="bi bi-chat-square-text"></i>
        <span>Kritik & Saran</span>
    </a>
@endsection

@section('content')
    @php
        $aslabUser = Auth::user();
        $praktikumIds = $aslabUser
            ? \App\Models\Kelompok::where('aslab_id', $aslabUser->id)
                ->pluck('praktikum_id')
                ->filter()
                ->unique()
            : collect();

        $daftarMasukan = $masukanList ?? \App\Models\KritikSaran::with(['mahasiswa', 'praktikum'])
            ->where('kategori', 'aslab')
            ->when($praktikumIds->isNotEmpty(), fn ($q) => $q->whereIn('praktikum_id', $praktikumIds))
            ->latest()
            ->get();
    @endphp

    <div class="card-simprak p-3 p-md-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-4 border-bottom">
            <div class="min-w-0">
                <h5 class="fw-bold text-dark mb-1">Kritik & Saran Mahasiswa</h5>
                <div class="text-secondary small">Evaluasi pendampingan Aslab dan pelaksanaan praktikum yang kamu ampu.</div>
            </div>
            <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 flex-shrink-0">{{ $daftarMasukan->count() }} Masukan</span>
        </div>

        <div class="d-flex flex-column gap-3 small">
            @forelse ($daftarMasukan as $m)
                @php
                    $namaPraktikum = $m->praktikum->nama_praktikum ?? 'Praktikum';
                    $pengirimLabel = $m->is_anonim
                        ? 'Anonim'
                        : (($m->mahasiswa->name ?? 'Mahasiswa') . (!empty($m->mahasiswa->nim_nip) ? ' (' . $m->mahasiswa->nim_nip . ')' : ''));
                @endphp
                <div class="p-3 rounded-3 border bg-light bg-opacity-50">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                        <div class="min-w-0">
                            <span class="badge bg-primary-subtle text-primary rounded-pill mb-1">Pendampingan Aslab</span>
                            <div class="fw-bold text-dark">{{ $namaPraktikum }} &bull; {{ $pengirimLabel }}</div>
                        </div>
                        @if (!empty($m->rating))
                            <span class="badge bg-light text-dark border rounded-pill flex-shrink-0">
                                <i class="bi bi-star-fill text-warning me-1"></i> {{ $m->rating }}/5
                            </span>
                        @endif
                    </div>
                    <p class="text-dark mb-2">{{ $m->pesan }}</p>
                    <div class="text-secondary" style="font-size: 0.78rem;">
                        Diterima: {{ $m->created_at ? $m->created_at->format('d M Y') : '-' }}
                    </div>
                </div>
            @empty
                <div class="p-3 rounded-3 border bg-light text-secondary text-center">
                    Belum ada kritik & saran pendampingan Aslab yang masuk.
                </div>
            @endforelse
        </div>
    </div>
@endsection