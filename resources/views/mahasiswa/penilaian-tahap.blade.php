@extends('layouts.app')

@php
    $tahapBadge = match ($tahap) {
        'revisi' => ['label' => 'Revisi', 'class' => 'bg-warning-subtle text-warning-emphasis'],
        'final' => ['label' => 'Final', 'class' => 'bg-success-subtle text-success'],
        default => ['label' => 'ACC', 'class' => 'bg-primary-subtle text-primary'],
    };

    $latestLaporan = $laporans->sortByDesc('id')->first();
    $rawPath = $latestLaporan->file_path ?? $latestLaporan->path_file ?? null;
    $fileUrl = !empty($rawPath) ? asset('storage/' . ltrim($rawPath, '/')) : null;
    $fileName = $latestLaporan->file_name_original ?? ($rawPath ? basename($rawPath) : null);

    $uploadMhsRaw = $latestLaporan->uploaded_at ?? $latestLaporan->created_at ?? null;
    $uploadMhsWaktu = null;
    if (!empty($uploadMhsRaw)) {
        try {
            $uploadMhsWaktu = \Carbon\Carbon::parse($uploadMhsRaw)->locale('id')->translatedFormat('d M Y · H:i');
        } catch (\Throwable $e) {
            $uploadMhsWaktu = (string) $uploadMhsRaw;
        }
    }

    $koreksiRaw = $latestLaporan->file_koreksi_path
        ?? $latestLaporan->file_annotated_path
        ?? $latestLaporan->file_revisi_aslab
        ?? $latestLaporan->corrected_file_path
        ?? null;
    $koreksiUrl = !empty($koreksiRaw) ? asset('storage/' . ltrim($koreksiRaw, '/')) : null;
    $koreksiName = $koreksiRaw ? basename($koreksiRaw) : null;

    $uploadAslabRaw = $latestLaporan->koreksi_uploaded_at
        ?? $latestLaporan->annotated_at
        ?? $latestLaporan->reviewed_at
        ?? $latestLaporan->seen_by_aslab_at
        ?? null;
    $uploadAslabWaktu = null;
    if (!empty($koreksiUrl) && !empty($uploadAslabRaw)) {
        try {
            $uploadAslabWaktu = \Carbon\Carbon::parse($uploadAslabRaw)->locale('id')->translatedFormat('d M Y · H:i');
        } catch (\Throwable $e) {
            $uploadAslabWaktu = (string) $uploadAslabRaw;
        }
    }

    $komentars = $latestLaporan?->komentars ?? collect();
    $adaKoreksi = !empty($koreksiUrl) || $komentars->isNotEmpty();
@endphp

@section('title', ($praktikum?->nama_praktikum ?? 'Praktikum') . ' · ' . $tahapBadge['label'] . ' - SIMPRAK')
@section('page-title', $tahapBadge['label'])
@section('role-badge', 'Mahasiswa')
@section('user-initial', 'MH')

@section('sidebar-menu')
    @include('mahasiswa.partials.sidebar')
@endsection

@push('styles')
<style>
    .tahap-shell {
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        background: linear-gradient(180deg, #ffffff 0%, #fcfdff 100%);
        box-shadow: 0 10px 28px rgba(15, 23, 42, 0.04);
    }

    .drive-file-card {
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        background: #ffffff;
        overflow: hidden;
        transition: transform 0.16s ease, border-color 0.16s ease, box-shadow 0.16s ease;
    }

    .drive-file-card:hover {
        transform: translateY(-2px);
        border-color: #93c5fd;
        box-shadow: 0 10px 24px rgba(37, 99, 235, 0.07);
    }

    .drive-thumb {
        height: 176px;
        background: radial-gradient(circle at top, #f8fafc 0%, #eef2f6 100%);
        border-bottom: 1px solid #e2e8f0;
        position: relative;
        overflow: hidden;
    }

    .drive-thumb iframe {
        width: 100%;
        height: 100%;
        border: 0;
        pointer-events: none;
    }

    .drive-dropzone {
        border: 1.5px dashed #93c5fd;
        border-radius: 16px;
        background: linear-gradient(135deg, #f8fafc 0%, #eff6ff 100%);
        padding: 1.25rem;
        transition: border-color 0.16s ease, background-color 0.16s ease, box-shadow 0.16s ease;
    }

    .drive-dropzone.is-dragover {
        border-color: #2563eb;
        background: #dbeafe;
        box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.12);
    }

    .catatan-item {
        border: 1px solid #e2e8f0;
        border-left: 3px solid #f59e0b;
        border-radius: 12px;
        background: #f8fafc;
        padding: 0.85rem 1rem;
    }

    @media (max-width: 575.98px) {
        .drive-thumb {
            height: 144px;
        }
    }
</style>
@endpush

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

    <div id="pdfClientAlert" class="alert alert-danger d-none border-0 shadow-sm rounded-4 mb-4 small fw-medium"></div>

    <!-- Satu Card Utama -->
    <div class="tahap-shell p-3 p-sm-4 p-md-5">
        <!-- Header Card -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 pb-4 mb-4 border-bottom">
            <div class="min-w-0">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1.5">
                    <h4 class="fw-bold text-dark mb-0">{{ $praktikum?->nama_praktikum ?? 'Praktikum' }}</h4>
                    <span class="badge rounded-pill px-3 py-1.5 fw-semibold {{ $tahapBadge['class'] }}">
                        {{ $tahapBadge['label'] }}
                    </span>
                    <span class="badge rounded-pill px-3 py-1.5 fw-medium {{ $adaKoreksi ? 'bg-warning-subtle text-warning-emphasis' : ($fileUrl ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary') }}">
                        @if ($adaKoreksi)
                            Diperiksa
                        @elseif ($fileUrl)
                            Sudah Upload
                        @else
                            Kosong
                        @endif
                    </span>
                </div>
                <div class="text-secondary small">
                    {{ $kelompok?->nama_kelompok ?? 'Kelompok' }} &bull; Sesi {{ $sesi?->nomor_sesi ?? 1 }}
                </div>
            </div>

            <a href="{{ route('mahasiswa.penilaian', ['praktikum_id' => $praktikum?->id, 'kelompok_id' => $kelompok?->id, 'sesi_id' => $sesi?->id]) }}"
               class="btn btn-light border btn-sm fw-semibold px-3 py-2 align-self-start align-self-md-auto flex-shrink-0">
                &larr; Kembali
            </a>
        </div>

        <!-- Grid File Ala Google Drive -->
        <div class="row g-3 g-md-4 mb-4">
            <!-- File Mahasiswa -->
            <div class="col-12 col-md-6">
                <div class="drive-file-card h-100 d-flex flex-column">
                    <div class="drive-thumb d-flex align-items-center justify-content-center">
                        @if ($fileUrl)
                            <iframe src="{{ $fileUrl }}#toolbar=0&navpanes=0&scrollbar=0" title="Preview File Mahasiswa"></iframe>
                        @else
                            <div class="text-center text-secondary p-3">
                                <i class="bi bi-file-earmark-pdf fs-1 text-danger opacity-50 d-block mb-1"></i>
                                <div class="small">Belum ada file</div>
                            </div>
                        @endif
                    </div>
                    <div class="p-3 d-flex flex-column justify-content-between flex-grow-1 gap-3">
                        <div>
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1.5">
                                <span class="badge bg-danger-subtle text-danger fw-semibold">PDF · File Anda</span>
                                @if ($uploadMhsWaktu)
                                    <span class="small text-secondary">{{ $uploadMhsWaktu }}</span>
                                @endif
                            </div>
                            <div class="fw-semibold text-dark small text-break">
                                {{ $fileName ?? '' }}
                            </div>
                        </div>
                        @if ($fileUrl)
                            <div class="d-flex gap-2">
                                <a href="{{ $fileUrl }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm fw-semibold flex-grow-1">
                                    <i class="bi bi-eye me-1"></i> Lihat
                                </a>
                                <a href="{{ $fileUrl }}" download="{{ $fileName }}" class="btn btn-light border btn-sm fw-semibold" title="Unduh">
                                    <i class="bi bi-download"></i>
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- File Koreksi Aslab -->
            <div class="col-12 col-md-6">
                <div class="drive-file-card h-100 d-flex flex-column">
                    <div class="drive-thumb d-flex align-items-center justify-content-center">
                        @if ($koreksiUrl)
                            <iframe src="{{ $koreksiUrl }}#toolbar=0&navpanes=0&scrollbar=0" title="Preview Koreksi Aslab"></iframe>
                        @else
                            <div class="text-center text-secondary p-3">
                                <i class="bi bi-file-earmark-check fs-1 text-secondary opacity-50 d-block mb-1"></i>
                                <div class="small">Menunggu Aslab</div>
                            </div>
                        @endif
                    </div>
                    <div class="p-3 d-flex flex-column justify-content-between flex-grow-1 gap-3">
                        <div>
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1.5">
                                <span class="badge bg-warning-subtle text-warning-emphasis fw-semibold">Koreksi Aslab</span>
                                @if ($uploadAslabWaktu)
                                    <span class="small text-secondary">{{ $uploadAslabWaktu }}</span>
                                @endif
                            </div>
                            <div class="fw-semibold text-dark small text-break">
                                {{ $koreksiName ?? '' }}
                            </div>
                        </div>
                        @if ($koreksiUrl)
                            <div class="d-flex gap-2">
                                <a href="{{ $koreksiUrl }}" target="_blank" rel="noopener" class="btn btn-outline-warning btn-sm fw-semibold text-dark flex-grow-1">
                                    <i class="bi bi-eye me-1"></i> Lihat Koreksi
                                </a>
                                <a href="{{ $koreksiUrl }}" download="{{ $koreksiName }}" class="btn btn-light border btn-sm fw-semibold" title="Unduh">
                                    <i class="bi bi-download"></i>
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Dropzone Upload PDF -->
        @if ($sesi && $kelompok)
            <form id="form-upload"
                  action="{{ route('mahasiswa.praktikum.upload') }}"
                  method="POST"
                  enctype="multipart/form-data"
                  onsubmit="return validatePdfUpload(this)">
                @csrf
                <input type="hidden" name="sesi_praktikum_id" value="{{ $sesi->id }}">
                <input type="hidden" name="kelompok_id" value="{{ $kelompok->id }}">
                <input type="hidden" name="tahap" value="{{ $tahap }}">

                <div class="drive-dropzone" id="pdfDropzone">
                    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                        <div class="min-w-0 flex-grow-1">
                            <label for="fileLaporanPdf" class="form-label fw-bold text-dark mb-1 d-block">
                                <i class="bi bi-cloud-arrow-up text-primary me-1"></i>
                                {{ $fileUrl ? 'Upload Ulang PDF' : 'Upload PDF' }}
                            </label>
                            <div class="small text-secondary mb-2">Hanya format <strong>.pdf</strong></div>
                            <input type="file"
                                   id="fileLaporanPdf"
                                   name="file_laporan"
                                   class="form-control form-control-sm bg-white"
                                   accept=".pdf,application/pdf"
                                   required>
                        </div>

                        <button type="submit" class="btn btn-primary fw-semibold px-4 py-2.5 flex-shrink-0">
                            <i class="bi bi-upload me-1"></i> {{ $fileUrl ? 'Upload Ulang' : 'Upload' }}
                        </button>
                    </div>
                </div>
            </form>
        @endif

        <!-- Catatan Aslab di Dalam Card yang Sama -->
        @if ($komentars->isNotEmpty())
            <div class="pt-4 mt-4 border-top">
                <h6 class="fw-bold text-dark mb-3">Catatan Aslab</h6>
                <div class="d-flex flex-column gap-2 small">
                    @foreach ($komentars as $k)
                        <div class="catatan-item">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                                <span class="fw-semibold text-dark">{{ $k->bagian_dokumen ?? ('Halaman ' . ($k->halaman ?? 1)) }}</span>
                                <span class="badge rounded-pill {{ ($k->is_resolved ?? false) ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' }}">
                                    {{ ($k->is_resolved ?? false) ? 'Selesai' : 'Revisi' }}
                                </span>
                            </div>
                            <div class="text-dark">{{ $k->isi_komentar ?? '' }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
<script>
    function validatePdfUpload(form) {
        const input = form.querySelector('input[type="file"][name="file_laporan"]');
        const alertBox = document.getElementById('pdfClientAlert');
        if (!input || !input.files || !input.files.length) return true;

        const file = input.files[0];
        const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');

        if (!isPdf) {
            input.value = '';
            if (alertBox) {
                alertBox.textContent = 'File harus berformat PDF (.pdf).';
                alertBox.classList.remove('d-none');
                alertBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            return false;
        }

        if (alertBox) alertBox.classList.add('d-none');
        return true;
    }

    document.addEventListener('DOMContentLoaded', () => {
        const zone = document.getElementById('pdfDropzone');
        const input = document.getElementById('fileLaporanPdf');
        if (!zone || !input) return;

        ['dragenter', 'dragover'].forEach((evt) => {
            zone.addEventListener(evt, (e) => {
                e.preventDefault();
                zone.classList.add('is-dragover');
            });
        });

        ['dragleave', 'drop'].forEach((evt) => {
            zone.addEventListener(evt, (e) => {
                e.preventDefault();
                zone.classList.remove('is-dragover');
            });
        });

        zone.addEventListener('drop', (e) => {
            if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length) {
                input.files = e.dataTransfer.files;
                validatePdfUpload(document.getElementById('form-upload'));
            }
        });
    });
</script>
@endpush