@extends('layouts.app')

@section('title', 'Laporan & Penilaian - SIMPRAK')
@section('page-title', 'Laporan & Penilaian')
@section('role-badge', 'Mahasiswa')
@section('user-initial', 'MH')

@section('sidebar-menu')
    @include('mahasiswa.partials.sidebar')
@endsection

@push('styles')
<style>
    .tahap-row {
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        background: #f8fafc;
        padding: 0.9rem 1rem;
    }

    .tahap-accent-acc {
        border-left: 4px solid #2563eb;
    }

    .tahap-accent-revisi {
        border-left: 4px solid #d97706;
    }

    .tahap-accent-final {
        border-left: 4px solid #16a34a;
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

    @php
        $praktikumOptions = $kelompoks->pluck('praktikum')->filter()->unique('id')->values();
        $kelompokListFilter = $kelompokOptions ?? ($selectedPraktikum
            ? $kelompoks->where('praktikum_id', $selectedPraktikum->id)->values()
            : $kelompoks->values());

        $sesiListFilter = $sesiOptions ?? ($selectedPraktikum
            ? ($selectedPraktikum->sesiPraktikums ?? collect())->sortBy('nomor_sesi')->values()
            : $kelompoks->flatMap(fn ($k) => $k->praktikum?->sesiPraktikums ?? collect())
                ->sortBy('nomor_sesi')
                ->unique('nomor_sesi')
                ->values());

        $cards = collect();
        $activeKelompoks = $targetKelompoks ?? $kelompoks;

        foreach ($activeKelompoks as $kel) {
            $praktikum = $kel->praktikum;
            $sesiPraktikums = ($praktikum?->sesiPraktikums ?? collect())->sortBy('nomor_sesi')->values();

            if ($selectedSesi) {
                $sesiPraktikums = $sesiPraktikums->where('nomor_sesi', (int) $selectedSesi->nomor_sesi)->values();
            }

            foreach ($sesiPraktikums as $sesi) {
                $cards->push([
                    'kelompok' => $kel,
                    'praktikum' => $praktikum,
                    'sesi' => $sesi,
                ]);
            }
        }
    @endphp

    <!-- Filter: Mata Praktikum, Kelompok, Sesi -->
    <div class="card-simprak p-3 p-md-4 mb-4">
        <form method="GET" action="{{ route('mahasiswa.penilaian') }}" id="filterPenilaianForm" class="row g-3 align-items-end">
            <div class="col-12 col-md-4">
                <label class="form-label small fw-semibold text-dark mb-1">Mata Praktikum</label>
                <select name="praktikum_id" class="form-select" onchange="onPraktikumChange(this.form)">
                    <option value="" {{ empty($selectedPraktikum?->id) ? 'selected' : '' }}>Semua Mata Praktikum</option>
                    @foreach ($praktikumOptions as $p)
                        <option value="{{ $p->id }}" {{ (int) ($selectedPraktikum?->id) === (int) $p->id ? 'selected' : '' }}>
                            {{ $p->nama_praktikum }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-md-4">
                <label class="form-label small fw-semibold text-dark mb-1">Kelompok</label>
                <select name="kelompok_id" class="form-select" onchange="this.form.submit()">
                    <option value="" {{ empty($selectedKelompok?->id) ? 'selected' : '' }}>Semua Kelompok</option>
                    @foreach ($kelompokListFilter as $k)
                        <option value="{{ $k->id }}" {{ (int) ($selectedKelompok?->id) === (int) $k->id ? 'selected' : '' }}>
                            {{ $k->nama_kelompok }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-md-4">
                <label class="form-label small fw-semibold text-dark mb-1">Sesi</label>
                <select name="sesi_id" class="form-select" onchange="this.form.submit()">
                    <option value="" {{ empty($selectedSesi?->id) ? 'selected' : '' }}>Semua Sesi</option>
                    @foreach ($sesiListFilter as $s)
                        <option value="{{ $s->id }}" {{ (int) ($selectedSesi?->id) === (int) $s->id ? 'selected' : '' }}>
                            Sesi {{ $s->nomor_sesi ?? 1 }}
                        </option>
                    @endforeach
                </select>
            </div>
        </form>
    </div>

    <!-- Satu Card Berisi Tahap ACC, Revisi, Final -->
    @forelse ($cards as $item)
        @php
            $kel = $item['kelompok'];
            $praktikum = $item['praktikum'];
            $sesi = $item['sesi'];
            $sesiLabel = 'Sesi ' . ($sesi->nomor_sesi ?? 1);
            $judulCard = ($praktikum?->nama_praktikum ?? 'Praktikum')
                . ' · '
                . ($kel->nama_kelompok ?? 'Kelompok')
                . ' · '
                . $sesiLabel;

            $mapLaporan = ($laporansBySesi ?? collect())->get($sesi->id) ?? collect();

            $tahapList = [
                'acc' => [
                    'label' => 'Tahap ACC',
                    'desc' => 'Laporan awal untuk pengecekan dan persetujuan Aslab.',
                    'deadline' => $sesi->acc_deadline,
                    'accent' => 'tahap-accent-acc',
                    'badge_empty' => 'bg-secondary-subtle text-secondary',
                ],
                'revisi' => [
                    'label' => 'Tahap Revisi',
                    'desc' => 'Unggah perbaikan sesuai catatan atau anotasi Aslab.',
                    'deadline' => $sesi->revisi_deadline,
                    'accent' => 'tahap-accent-revisi',
                    'badge_empty' => 'bg-warning-subtle text-warning-emphasis',
                ],
                'final' => [
                    'label' => 'Tahap Final',
                    'desc' => 'Dokumen akhir yang sudah disahkan untuk penilaian sesi.',
                    'deadline' => $sesi->final_deadline,
                    'accent' => 'tahap-accent-final',
                    'badge_empty' => 'bg-secondary-subtle text-secondary',
                ],
            ];
        @endphp

        <div class="card-simprak p-3 p-md-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-3 border-bottom">
                <h5 class="fw-bold text-dark mb-0">{{ $judulCard }}</h5>
                <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2">{{ $sesiLabel }}</span>
            </div>

            <div class="d-flex flex-column gap-3">
                @foreach ($tahapList as $tahapKey => $meta)
                    @php
                        $laporan = $mapLaporan->get($tahapKey);
                        $rawPath = $laporan->file_path ?? $laporan->path_file ?? null;
                        $hasFile = !empty($rawPath);
                        $jumlahKomentar = $laporan?->komentars?->count() ?? 0;

                        $bukaUrl = route('mahasiswa.penilaian.tahap', [
                            'tahap' => $tahapKey,
                            'praktikum_id' => $praktikum?->id,
                            'kelompok_id' => $kel->id,
                            'sesi_id' => $sesi->id,
                        ]);

                        $uploadUrl = route('mahasiswa.penilaian.tahap', [
                            'tahap' => $tahapKey,
                            'praktikum_id' => $praktikum?->id,
                            'kelompok_id' => $kel->id,
                            'sesi_id' => $sesi->id,
                            'mode' => 'upload',
                        ]) . '#form-upload';
                    @endphp
                    <div class="tahap-row {{ $meta['accent'] }}">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                            <div class="min-w-0">
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <h6 class="fw-bold text-dark mb-0">{{ $meta['label'] }}</h6>
                                    <span class="badge rounded-pill {{ $hasFile ? 'bg-success-subtle text-success' : $meta['badge_empty'] }}">
                                        {{ $hasFile ? 'Sudah Upload' : 'Belum Upload' }}
                                    </span>
                                    @if ($jumlahKomentar > 0)
                                        <span class="badge rounded-pill bg-primary-subtle text-primary">
                                            <i class="bi bi-chat-left-text me-1"></i>{{ $jumlahKomentar }} Komentar
                                        </span>
                                    @endif
                                </div>

                                <div class="small text-secondary mb-1">
                                    Deadline:
                                    <strong class="text-dark">
                                        {{ $meta['deadline'] ? \Carbon\Carbon::parse($meta['deadline'])->format('d M Y · H:i') : 'Belum diatur' }}
                                    </strong>
                                </div>
                                <div class="small text-secondary">{{ $meta['desc'] }}</div>
                            </div>

                            <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                                <a href="{{ $bukaUrl }}" class="btn btn-outline-primary btn-sm fw-semibold px-3 py-2">
                                    <i class="bi bi-folder2-open me-1"></i> Buka
                                </a>
                                <a href="{{ $uploadUrl }}" class="btn btn-primary btn-sm fw-semibold px-3 py-2">
                                    <i class="bi bi-upload me-1"></i> {{ $hasFile ? 'Upload Ulang' : 'Upload' }}
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @empty
        <div class="card-simprak p-4 text-center text-secondary small">
            Belum ada sesi praktikum yang tersedia.
        </div>
    @endforelse
@endsection

@push('scripts')
<script>
    function onPraktikumChange(form) {
        const kelompokSelect = form.querySelector('select[name="kelompok_id"]');
        const sesiSelect = form.querySelector('select[name="sesi_id"]');
        if (kelompokSelect) kelompokSelect.value = '';
        if (sesiSelect) sesiSelect.value = '';
        form.submit();
    }
</script>
@endpush