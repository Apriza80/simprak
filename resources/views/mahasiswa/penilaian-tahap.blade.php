@extends('layouts.app')

@php
    $tahapLabel = match ($tahap) {
        'revisi' => 'Tahap Revisi',
        'final' => 'Tahap Final',
        default => 'Tahap ACC',
    };
    $deadline = match ($tahap) {
        'revisi' => $sesi?->revisi_deadline,
        'final' => $sesi?->final_deadline,
        default => $sesi?->acc_deadline,
    };
    $latestLaporan = $laporans->sortByDesc('id')->first();
    $rawPath = $latestLaporan->file_path ?? $latestLaporan->path_file ?? null;
    $fileUrl = !empty($rawPath) ? asset('storage/' . ltrim($rawPath, '/')) : null;
    $fileName = $latestLaporan->file_name_original ?? ($rawPath ? basename($rawPath) : null);
@endphp

@section('title', $tahapLabel . ' - SIMPRAK')
@section('page-title', $tahapLabel)
@section('role-badge', 'Mahasiswa')
@section('user-initial', 'MH')

@section('sidebar-menu')
    @include('mahasiswa.partials.sidebar')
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

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-4 mb-4" role="alert">
            <div class="fw-medium small">{{ $errors->first() }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h5 class="fw-bold text-dark mb-1">{{ $praktikum?->nama_praktikum ?? 'Praktikum' }} &bull; {{ $tahapLabel }}</h5>
            <div class="text-secondary small">
                {{ $kelompok?->nama_kelompok ?? 'Kelompok' }} &bull;
                {{ $sesi?->judul_sesi ?? $sesi?->nama_sesi ?? ('Sesi ' . ($sesi?->nomor_sesi ?? 1)) }}
            </div>
        </div>
        <a href="{{ route('mahasiswa.penilaian', ['praktikum_id' => $praktikum?->id, 'kelompok_id' => $kelompok?->id, 'sesi_id' => $sesi?->id]) }}"
           class="btn btn-light border btn-sm fw-semibold px-3">
            &larr; Kembali ke Laporan & Penilaian
        </a>
    </div>

    <div class="card-simprak p-3 p-md-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-3 border-bottom">
            <div>
                <h6 class="fw-bold text-dark mb-1">Upload {{ $tahapLabel }}</h6>
                <div class="small text-secondary">
                    Deadline: <strong class="text-dark">{{ $deadline ? \Carbon\Carbon::parse($deadline)->format('d M Y · H:i') : 'Belum diatur' }}</strong>
                </div>
            </div>
            <span class="badge {{ $fileUrl ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                {{ $fileUrl ? 'Sudah Upload' : 'Belum Upload' }}
            </span>
        </div>

        @if ($fileUrl)
            <div class="p-3 rounded-3 border bg-light mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2 small">
                <div class="text-break">
                    File aktif: <code class="fw-semibold text-dark">{{ $fileName }}</code>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ $fileUrl }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm fw-semibold">Lihat</a>
                    <a href="{{ $fileUrl }}" download="{{ $fileName }}" class="btn btn-light border btn-sm fw-semibold">Unduh</a>
                </div>
            </div>
        @endif

        @if ($sesi && $kelompok)
            <form action="{{ route('mahasiswa.praktikum.upload') }}" method="POST" enctype="multipart/form-data" class="row g-2 align-items-center">
                @csrf
                <input type="hidden" name="sesi_praktikum_id" value="{{ $sesi->id }}">
                <input type="hidden" name="kelompok_id" value="{{ $kelompok->id }}">
                <input type="hidden" name="tahap" value="{{ $tahap }}">

                <div class="col-12 col-md-9">
                    <input type="file" name="file_laporan" class="form-control" accept=".pdf,.doc,.docx" required>
                </div>
                <div class="col-12 col-md-3">
                    <button type="submit" class="btn btn-primary fw-semibold w-100">
                        <i class="bi bi-upload me-1"></i> {{ $fileUrl ? 'Upload Ulang' : 'Upload' }}
                    </button>
                </div>
            </form>
        @endif
    </div>

    @php
        $komentars = $latestLaporan?->komentars ?? collect();
    @endphp
    <div class="card-simprak p-3 p-md-4">
        <h6 class="fw-bold text-dark mb-3">Komentar & Penilaian Aslab</h6>
        @if ($komentars->isNotEmpty())
            <div class="d-flex flex-column gap-2 small">
                @foreach ($komentars as $k)
                    <div class="p-3 rounded-3 border bg-light bg-opacity-50">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="fw-semibold text-dark">{{ $k->bagian_dokumen ?? ('Halaman ' . ($k->halaman ?? 1)) }}</span>
                            <span class="badge {{ ($k->is_resolved ?? false) ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' }}">
                                {{ ($k->is_resolved ?? false) ? 'Sudah Dibetulkan' : 'Terbuka' }}
                            </span>
                        </div>
                        <div class="text-dark">{{ $k->isi_komentar ?? '' }}</div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="text-secondary small">Belum ada komentar Aslab pada tahap ini.</div>
        @endif
    </div>
@endsection