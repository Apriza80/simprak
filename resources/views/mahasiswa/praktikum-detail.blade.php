@extends('layouts.app')

@php
    $mhsUser = Auth::user();
    $kelompokList = $kelompoks ?? ($mhsUser
        ? $mhsUser->kelompoks()->with(['praktikum.sesiPraktikums', 'aslab'])->get()
        : collect());

    $sesiAktif = $sesi ?? \App\Models\SesiPraktikum::with('praktikum')->orderBy('nomor_sesi')->first();
    $kelompokAktif = $kelompok ?? ($sesiAktif
        ? $kelompokList->firstWhere('praktikum_id', $sesiAktif->praktikum_id)
        : $kelompokList->first());

    $daftarLaporan = $laporans ?? (($mhsUser && $sesiAktif)
        ? \App\Models\PengumpulanLaporan::with('komentars.aslab')
            ->where('mahasiswa_id', $mhsUser->id)
            ->where('sesi_praktikum_id', $sesiAktif->id)
            ->orderBy('id')
            ->get()
        : collect());

    $judulSesi = ($sesiAktif?->praktikum?->nama_praktikum ?? 'Praktikum')
        . ' • '
        . ($sesiAktif?->judul_sesi ?? ('Sesi ' . ($sesiAktif?->nomor_sesi ?? 1)));

    $metaSesi = ($kelompokAktif?->nama_kelompok ?? 'Kelompok')
        . ' • Aslab: '
        . ($kelompokAktif?->aslab?->name ?? 'Belum ditugaskan');

    $accLap = $daftarLaporan->where('tahap', 'acc')->sortByDesc('id')->first()
        ?? $daftarLaporan->sortBy('id')->first();
    $revisiList = $daftarLaporan->where('tahap', 'revisi')->values();
    $finalLap = $daftarLaporan->where('tahap', 'final')->sortByDesc('id')->first();

    $accDeadlineText = $sesiAktif?->acc_deadline ? $sesiAktif->acc_deadline->format('d M Y, H.i') . ' WIB' : '-';
    $revDeadlineText = $sesiAktif?->revisi_deadline ? $sesiAktif->revisi_deadline->format('d M Y, H.i') . ' WIB' : '-';
    $finalDeadlineText = $sesiAktif?->final_deadline ? $sesiAktif->final_deadline->format('d M Y, H.i') . ' WIB' : '-';

    $accBadge = $accLap ? 'ACC Tercatat' : 'Belum ACC';
    $accBadgeClass = $accLap ? 'bg-primary-subtle text-primary' : 'bg-secondary-subtle text-secondary';

    $revBadge = $finalLap
        ? 'Selesai'
        : ($revisiList->isNotEmpty() ? 'Sedang Direvisi' : 'Belum Ada Revisi');
    $revBadgeClass = $finalLap
        ? 'bg-success-subtle text-success'
        : ($revisiList->isNotEmpty() ? 'bg-warning-subtle text-warning-emphasis' : 'bg-secondary-subtle text-secondary');

    $revDeadlineLewat = $sesiAktif?->revisi_deadline ? now()->greaterThan($sesiAktif->revisi_deadline) : false;
    $revLocked = (bool) ($finalLap || !($sesiAktif?->is_open ?? true) || $revDeadlineLewat);

    $finalBadge = $finalLap ? 'Final' : 'Belum Final';
    $finalBadgeClass = $finalLap ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary';
@endphp

@section('title', 'Detail Tahap & Riwayat Praktikum - SIMPRAK')
@section('page-title', 'Detail ACC, Revisi & Final')
@section('role-badge', 'Mahasiswa')
@section('user-initial', 'MH')

@section('sidebar-menu')
    <a href="/mahasiswa" class="nav-menu-link">
        <i class="bi bi-grid-1x2-fill"></i>
        <span>Dashboard</span>
    </a>
    <a href="/mahasiswa/praktikum" class="nav-menu-link active">
        <i class="bi bi-journal-code"></i>
        <span>Praktikum Saya</span>
    </a>
    <a href="/mahasiswa/pindah" class="nav-menu-link">
        <i class="bi bi-arrow-left-right"></i>
        <span>Pindah Kelompok</span>
    </a>
    <a href="/mahasiswa/masukan" class="nav-menu-link">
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

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-4 mb-4" role="alert">
            <div class="fw-medium small">{{ $errors->first() }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div class="min-w-0">
            <h5 class="fw-bold text-dark mb-1">{{ $judulSesi }}</h5>
            <div class="text-secondary small">{{ $metaSesi }}</div>
        </div>
        <a href="/mahasiswa/praktikum" class="btn btn-light border btn-sm fw-semibold px-3 flex-shrink-0">
            &larr; Kembali ke Praktikum Saya
        </a>
    </div>

    <!-- 1. BAGIAN ACC -->
    <div class="card-simprak p-3 p-md-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-3 border-bottom">
            <div>
                <h6 class="fw-bold text-dark mb-1">Tahap ACC</h6>
                <div class="text-secondary small">Deadline ACC: <strong>{{ $accDeadlineText }}</strong></div>
            </div>
            <span class="badge {{ $accBadgeClass }} rounded-pill px-3 py-2">{{ $accBadge }}</span>
        </div>

        @if ($accLap)
            @php
                $accUrl = asset('storage/' . $accLap->file_path);
                $accNamaFile = $accLap->file_name_original ?: basename($accLap->file_path);
            @endphp
            <div class="p-3 rounded-3 border bg-light bg-opacity-50 small">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <span class="fw-bold text-dark text-break"><code>{{ $accNamaFile }}</code> (Patokan)</span>
                    <div class="d-flex gap-2 flex-shrink-0">
                        <a href="{{ $accUrl }}" target="_blank" class="text-decoration-none fw-semibold">Lihat</a>
                        <a href="{{ $accUrl }}" download="{{ $accNamaFile }}" class="text-decoration-none fw-semibold text-secondary">Unduh</a>
                    </div>
                </div>
                <div class="text-secondary">
                    Diupload: <strong>{{ $accLap->uploaded_at ? $accLap->uploaded_at->format('d M Y, H.i') . ' WIB' : '-' }}</strong>
                    &bull;
                    Dilihat Aslab: <strong>{{ $accLap->seen_by_aslab_at ? $accLap->seen_by_aslab_at->format('d M Y, H.i') . ' WIB' : 'Belum dilihat' }}</strong>
                </div>
            </div>
        @else
            <div class="p-3 rounded-3 border bg-light bg-opacity-50 small text-secondary">
                Belum ada file ACC tercatat pada sesi ini.
            </div>
        @endif
    </div>

    <!-- 2. BAGIAN REVISI -->
    <div class="card-simprak p-3 p-md-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-3 border-bottom">
            <div>
                <h6 class="fw-bold text-dark mb-1">Tahap Revisi</h6>
                <div class="text-secondary small">Deadline Revisi: <strong>{{ $revDeadlineText }}</strong></div>
            </div>
            <span class="badge {{ $revBadgeClass }} rounded-pill px-3 py-2">{{ $revBadge }}</span>
        </div>

        @if ($revisiList->isNotEmpty())
            <div class="d-flex flex-column gap-3 small mb-4">
                @foreach ($revisiList as $idx => $rev)
                    @php
                        $revUrl = asset('storage/' . $rev->file_path);
                        $revNamaFile = $rev->file_name_original ?: basename($rev->file_path);
                        $labelRev = 'Revisi ke-' . ($idx + 1);
                    @endphp
                    <div class="p-3 rounded-3 border bg-light bg-opacity-50">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                            <span class="fw-bold text-dark text-break">{{ $labelRev }} &bull; <code>{{ $revNamaFile }}</code></span>
                            <div class="d-flex gap-2 flex-shrink-0">
                                <a href="{{ $revUrl }}" target="_blank" class="text-decoration-none fw-semibold">Lihat</a>
                                <a href="{{ $revUrl }}" download="{{ $revNamaFile }}" class="text-decoration-none fw-semibold text-secondary">Unduh</a>
                            </div>
                        </div>
                        <div class="text-secondary">
                            Diupload: <strong>{{ $rev->uploaded_at ? $rev->uploaded_at->format('d M Y, H.i') . ' WIB' : '-' }}</strong>
                            &bull;
                            Dilihat Aslab: <strong>{{ $rev->seen_by_aslab_at ? $rev->seen_by_aslab_at->format('d M Y, H.i') . ' WIB' : 'Belum dilihat' }}</strong>
                        </div>
                        @if ($rev->komentars && $rev->komentars->isNotEmpty())
                            <div class="p-2 px-3 rounded bg-white border mt-2">
                                <div class="fw-semibold text-dark mb-1">Komentar Aslab:</div>
                                <ul class="mb-0 ps-3 text-secondary">
                                    @foreach ($rev->komentars as $komen)
                                        <li>
                                            @if ($komen->bagian_dokumen)
                                                <strong class="text-dark">[{{ $komen->bagian_dokumen }}]</strong>
                                            @endif
                                            {{ $komen->isi_komentar }}
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <div class="p-3 rounded-3 border bg-light bg-opacity-50 small text-secondary mb-4">
                Belum ada riwayat revisi pada sesi ini.
            </div>
        @endif

        @if ($revLocked)
            <div class="p-3 rounded-3 border bg-danger-subtle bg-opacity-25 small">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                    <span class="fw-bold text-danger"><i class="bi bi-lock-fill me-1"></i> Upload Revisi Ditutup</span>
                    <span class="badge bg-danger-subtle text-danger rounded-pill">Terkunci</span>
                </div>
                <div class="text-secondary">
                    Akses upload ditutup/berakhir. Pembukaan kembali hanya dapat dilakukan oleh <strong>Aslab</strong>.
                </div>
            </div>
        @elseif ($sesiAktif && $kelompokAktif)
            <form action="{{ route('mahasiswa.praktikum.upload') }}" method="POST" enctype="multipart/form-data" class="p-3 rounded-3 border bg-light bg-opacity-50 small">
                @csrf
                <input type="hidden" name="sesi_praktikum_id" value="{{ $sesiAktif->id }}">
                <input type="hidden" name="kelompok_id" value="{{ $kelompokAktif->id }}">
                <input type="hidden" name="tahap" value="revisi">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mb-2">
                    <span class="fw-semibold text-dark">Upload Revisi Baru</span>
                    <span class="text-secondary">Sebelum {{ $revDeadlineText }}</span>
                </div>
                <div class="input-group input-group-sm">
                    <input type="file" name="file_laporan" class="form-control" accept=".pdf,.doc,.docx" required>
                    <button type="submit" class="btn btn-primary fw-semibold px-3">Upload</button>
                </div>
            </form>
        @endif
    </div>

    <!-- 3. BAGIAN FINAL -->
    <div class="card-simprak p-3 p-md-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-3 border-bottom">
            <div>
                <h6 class="fw-bold text-dark mb-1">Tahap Final</h6>
                <div class="text-secondary small">Deadline Final: <strong>{{ $finalDeadlineText }}</strong></div>
            </div>
            <span class="badge {{ $finalBadgeClass }} rounded-pill px-3 py-2">{{ $finalBadge }}</span>
        </div>

        @if ($finalLap)
            @php
                $finalUrl = asset('storage/' . $finalLap->file_path);
                $finalNamaFile = $finalLap->file_name_original ?: basename($finalLap->file_path);
            @endphp
            <div class="p-3 rounded-3 border bg-light bg-opacity-50 small">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <span class="fw-bold text-success text-break"><code>{{ $finalNamaFile }}</code></span>
                    <div class="d-flex gap-2 flex-shrink-0">
                        <a href="{{ $finalUrl }}" target="_blank" class="text-decoration-none fw-semibold">Lihat</a>
                        <a href="{{ $finalUrl }}" download="{{ $finalNamaFile }}" class="text-decoration-none fw-semibold text-secondary">Unduh</a>
                    </div>
                </div>
                <div class="text-secondary">
                    Diupload: <strong>{{ $finalLap->uploaded_at ? $finalLap->uploaded_at->format('d M Y, H.i') . ' WIB' : '-' }}</strong>
                    &bull;
                    Disahkan Aslab: <strong>{{ $finalLap->seen_by_aslab_at ? $finalLap->seen_by_aslab_at->format('d M Y, H.i') . ' WIB' : 'Menunggu pemeriksaan' }}</strong>
                </div>
            </div>
        @else
            <div class="p-3 rounded-3 border bg-light bg-opacity-50 small text-secondary">
                Dokumen final belum tersedia pada sesi ini.
            </div>
        @endif
    </div>
@endsection