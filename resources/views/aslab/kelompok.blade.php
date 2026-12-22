@extends('layouts.app')

@section('title', 'Kelompok Binaan Aslab - SIMPRAK')
@section('page-title', 'Kelompok Binaan')
@section('role-badge', 'Aslab')
@section('user-initial', 'AL')

@section('sidebar-menu')
    @include('aslab.partials.sidebar')
@endsection

@push('styles')
<style>
    .kelompok-stat {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 1rem 1.15rem;
    }

    .info-subcard {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 0.9rem 1rem;
        height: 100%;
    }

    .roster-table th {
        font-size: 0.78rem;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: #64748b;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
    }

    .roster-table td {
        font-size: 0.86rem;
        vertical-align: middle;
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
            <div class="fw-semibold mb-1">Periksa kembali input Anda:</div>
            <ul class="mb-0 small ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    @php
        $aslabUser = Auth::user();
        $kelompokBinaan = $kelompoks ?? ($aslabUser
            ? \App\Models\Kelompok::with(['praktikum.sesiPraktikums', 'anggota'])
                ->where('aslab_id', $aslabUser->id)
                ->orderBy('nama_kelompok')
                ->get()
            : collect());

        $getKelasKelompok = function ($kel): string {
            $sesiPertama = ($kel->praktikum?->sesiPraktikums ?? collect())->sortBy('nomor_sesi')->first();
            return (string) ($kel->kelas ?? $kel->praktikum->kelas ?? $sesiPertama?->kelas ?? '2/A1');
        };

        $daftarPraktikum = $kelompokBinaan
            ->map(fn ($k) => $k->praktikum)
            ->filter()
            ->unique('id')
            ->values();

        $praktikumFilter = request('praktikum_id');
        $kelompokFilter = request('kelompok_id');
        $kelasFilter = trim((string) request('kelas', ''));

        $opsiKelompok = $kelompokBinaan->filter(function ($kel) use ($praktikumFilter) {
            if ($praktikumFilter && (int) $kel->praktikum_id !== (int) $praktikumFilter) {
                return false;
            }
            return true;
        })->values();

        $daftarKelas = $opsiKelompok
            ->map(fn ($k) => $getKelasKelompok($k))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $formatTanggalImport = function ($value, string $pattern = 'l, d F Y', ?string $fallback = null): string {
            if (empty($value)) {
                return $fallback ?? '-';
            }
            try {
                if ($value instanceof \Carbon\CarbonInterface) {
                    return $value->locale('id')->translatedFormat($pattern);
                }
                return \Carbon\Carbon::parse((string) $value)->locale('id')->translatedFormat($pattern);
            } catch (\Throwable $e) {
                return (string) $value;
            }
        };

        $formatInputDatetime = function ($value): string {
            if (empty($value)) {
                return '';
            }
            try {
                if ($value instanceof \Carbon\CarbonInterface) {
                    return $value->format('Y-m-d\TH:i');
                }
                return \Carbon\Carbon::parse((string) $value)->format('Y-m-d\TH:i');
            } catch (\Throwable $e) {
                return '';
            }
        };

        $kelompokTampil = $kelompokBinaan->filter(function ($kel) use ($praktikumFilter, $kelompokFilter, $kelasFilter, $getKelasKelompok) {
            if ($praktikumFilter && (int) $kel->praktikum_id !== (int) $praktikumFilter) {
                return false;
            }
            if ($kelompokFilter && (int) $kel->id !== (int) $kelompokFilter) {
                return false;
            }
            if ($kelasFilter !== '' && $getKelasKelompok($kel) !== $kelasFilter) {
                return false;
            }
            return true;
        })->values();

        $totalKelompok = $kelompokBinaan->count();
        $totalMahasiswa = $kelompokBinaan->sum(fn ($k) => $k->anggota?->count() ?? 0);
        $totalPraktikum = $daftarPraktikum->count();
        $adaFilter = $praktikumFilter || $kelompokFilter || $kelasFilter !== '';
    @endphp

    <!-- Ringkasan -->
    <div class="row g-3 mb-4">
        <div class="col-4">
            <div class="kelompok-stat h-100">
                <div class="text-secondary small mb-1">Total Kelompok</div>
                <div class="fw-bold text-dark fs-4 lh-1">{{ $totalKelompok }}</div>
            </div>
        </div>
        <div class="col-4">
            <div class="kelompok-stat h-100">
                <div class="text-secondary small mb-1">Total Mata Praktikum</div>
                <div class="fw-bold text-primary fs-4 lh-1">{{ $totalPraktikum }}</div>
            </div>
        </div>
        <div class="col-4">
            <div class="kelompok-stat h-100">
                <div class="text-secondary small mb-1">Total Mahasiswa</div>
                <div class="fw-bold text-success fs-4 lh-1">{{ $totalMahasiswa }}</div>
            </div>
        </div>
    </div>

    <!-- Filter -->
    <form method="GET" action="{{ route('aslab.kelompok') }}" class="card-simprak p-3 p-md-4 mb-4">
        <div class="row g-2 g-md-3 align-items-end">
            <div class="col-12 col-md-4">
                <label class="form-label fw-semibold small text-dark mb-1">Mata Praktikum</label>
                <select name="praktikum_id" class="form-select form-select-sm" onchange="resetKelompokKelasAndSubmit(this.form)">
                    <option value="">Semua Praktikum</option>
                    @foreach ($daftarPraktikum as $p)
                        <option value="{{ $p->id }}" {{ (string) $praktikumFilter === (string) $p->id ? 'selected' : '' }}>
                            {{ $p->nama_praktikum }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label fw-semibold small text-dark mb-1">Kelompok</label>
                <select name="kelompok_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Semua Kelompok</option>
                    @foreach ($opsiKelompok as $kelOpt)
                        <option value="{{ $kelOpt->id }}" {{ (string) $kelompokFilter === (string) $kelOpt->id ? 'selected' : '' }}>
                            {{ $kelOpt->nama_kelompok }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label fw-semibold small text-dark mb-1">Kelas</label>
                <select name="kelas" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Semua Kelas</option>
                    @foreach ($daftarKelas as $kls)
                        <option value="{{ $kls }}" {{ $kelasFilter === $kls ? 'selected' : '' }}>
                            {{ $kls }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                @if ($adaFilter)
                    <a href="{{ route('aslab.kelompok') }}" class="btn btn-outline-secondary btn-sm fw-semibold w-100">Reset</a>
                @else
                    <button type="submit" class="btn btn-primary btn-sm fw-semibold w-100">Terapkan</button>
                @endif
            </div>
        </div>
    </form>

    <!-- Daftar Kelompok Binaan (1 Card Lengkap per Kelompok) -->
    <div class="d-flex flex-column gap-4">
        @forelse ($kelompokTampil as $kel)
            @php
                $praktikum = $kel->praktikum;
                $sesiList = ($praktikum?->sesiPraktikums ?? collect())->sortBy('nomor_sesi')->values();
                $sesi1 = $sesiList->firstWhere('nomor_sesi', 1) ?? $sesiList->get(0);
                $sesi2 = $sesiList->firstWhere('nomor_sesi', 2) ?? $sesiList->get(1);
                $sesiTarget = $sesi1 ?? $sesi2;

                // Data hasil import jadwal Laboran
                $kelasLabel = $getKelasKelompok($kel);

                $namaLab = $kel->nama_lab
                    ?? $kel->ruangan
                    ?? $praktikum->nama_lab
                    ?? $praktikum->ruangan
                    ?? $sesi1?->ruangan
                    ?? 'LAB Game dan Multimedia';

                $dosenPengampu = $kel->dosen_pengampu
                    ?? $praktikum->dosen_pengampu
                    ?? $praktikum->nama_dosen
                    ?? 'Irwan Alnarus Kautsar, S.Kom. M.Kom. Ph.D';

                $anggotaList = ($kel->anggota ?? collect())->values();
                $jumlahAnggota = $anggotaList->count();

                // Pertemuan 1 & 2 (tanggal + jam dari import Laboran, fallback aman)
                $p1Raw = $sesi1?->tanggal_mulai ?? $sesi1?->tanggal_praktikum ?? $sesi1?->tanggal ?? null;
                $p1Tanggal = $formatTanggalImport($p1Raw, 'l, d F Y', 'Senin, 02 November 2026');
                $p1Jam = ($sesi1?->jam_mulai && $sesi1?->jam_selesai)
                    ? (substr((string) $sesi1->jam_mulai, 0, 5) . '–' . substr((string) $sesi1->jam_selesai, 0, 5) . ' WIB')
                    : ($kel->jadwal ?: '07.50–11.10 WIB');

                $p2Raw = $sesi2?->tanggal_mulai ?? $sesi2?->tanggal_praktikum ?? $sesi2?->tanggal ?? null;
                $p2Tanggal = $formatTanggalImport($p2Raw, 'l, d F Y', 'Senin, 28 Desember 2026');
                $p2Jam = ($sesi2?->jam_mulai && $sesi2?->jam_selesai)
                    ? (substr((string) $sesi2->jam_mulai, 0, 5) . '–' . substr((string) $sesi2->jam_selesai, 0, 5) . ' WIB')
                    : '07.50–11.10 WIB';

                // Jadwal Laporan Sementara & Akhir dari import Laboran
                $lapSementaraRaw = $sesi1?->laporan_sementara_deadline
                    ?? $sesiTarget?->laporan_sementara_deadline
                    ?? $praktikum->laporan_sementara_deadline
                    ?? $kel->laporan_sementara_deadline
                    ?? null;

                $lapAkhirRaw = $sesi2?->laporan_akhir_deadline
                    ?? $sesiTarget?->laporan_akhir_deadline
                    ?? $praktikum->laporan_akhir_deadline
                    ?? $kel->laporan_akhir_deadline
                    ?? null;

                $lapSementaraText = $formatTanggalImport($lapSementaraRaw, 'd M Y • H:i', '16 Nov 2026 • 17:00');
                $lapAkhirText = $formatTanggalImport($lapAkhirRaw, 'd M Y • H:i', '11 Jan 2027 • 17:00');

                // Tahap ACC, Revisi, Final (diisi Aslab)
                $accDeadline = $sesiTarget?->acc_deadline;
                $revisiDeadline = $sesiTarget?->revisi_deadline;
                $finalDeadline = $sesiTarget?->final_deadline;

                $accOpen = (bool) ($sesiTarget?->acc_open ?? $sesiTarget?->is_open ?? true);
                $revisiOpen = (bool) ($sesiTarget?->revisi_open ?? $sesiTarget?->is_open ?? true);
                $finalOpen = (bool) ($sesiTarget?->final_open ?? $sesiTarget?->is_open ?? true);

                $sesiOptions = collect([1 => $sesi1, 2 => $sesi2])->filter();
                $sesiMapData = $sesiOptions->mapWithKeys(fn ($s, $no) => [
                    (string) $no => [
                        'id' => $s->id,
                        'nomor_sesi' => (int) ($s->nomor_sesi ?? $no),
                        'label' => 'Sesi ' . ($s->nomor_sesi ?? $no),
                        'acc' => $formatInputDatetime($s->acc_deadline),
                        'revisi' => $formatInputDatetime($s->revisi_deadline),
                        'final' => $formatInputDatetime($s->final_deadline),
                        'acc_open' => (bool) ($s->acc_open ?? $s->is_open ?? true),
                        'revisi_open' => (bool) ($s->revisi_open ?? $s->is_open ?? true),
                        'final_open' => (bool) ($s->final_open ?? $s->is_open ?? true),
                    ],
                ])->all();

                $defaultSesiKey = (string) ($sesiTarget?->nomor_sesi ?? 1);
                $deadlineFormId = 'formDeadlineKel' . $kel->id;
                $deadlineBoxId = 'deadlineBoxKel' . $kel->id;
                $searchInputId = 'cariRosterKel' . $kel->id;
                $tableBodyId = 'tbodyRosterKel' . $kel->id;
            @endphp

            <div class="card-simprak p-3 p-md-4">
                <!-- Header Card -->
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3 mb-3">
                    <div class="min-w-0">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <span class="badge bg-primary-subtle text-primary fw-semibold">Kelas: {{ $kelasLabel }}</span>
                            <span class="badge bg-warning-subtle text-warning-emphasis fw-semibold">{{ $kel->nama_kelompok }}</span>
                        </div>
                        <h5 class="fw-bold text-dark mb-1">{{ $praktikum->nama_praktikum ?? 'Praktikum' }}</h5>
                        <div class="text-secondary small">
                            <i class="bi bi-pc-display me-1"></i>{{ $namaLab }}
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                        <button type="button"
                                class="btn btn-outline-primary btn-sm fw-semibold px-3"
                                data-bs-toggle="collapse"
                                data-bs-target="#{{ $deadlineFormId }}"
                                aria-expanded="false"
                                aria-controls="{{ $deadlineFormId }}">
                            <i class="bi bi-calendar-event me-1"></i> Atur Deadline
                        </button>
                        <a href="{{ route('aslab.penilaian', [
                            'kelompok_id' => $kel->id,
                            'praktikum' => $praktikum->nama_praktikum ?? '',
                            'tahap' => 'ACC',
                        ]) }}"
                           class="btn btn-primary btn-sm fw-semibold px-3">
                            <i class="bi bi-clipboard-check me-1"></i> Buka Penilaian
                        </a>
                        <a href="{{ route('aslab.penilaian', [
                            'kelompok_id' => $kel->id,
                            'praktikum' => $praktikum->nama_praktikum ?? '',
                            'tab' => 'absensi',
                        ]) }}"
                           class="btn btn-outline-secondary btn-sm fw-semibold px-3">
                            <i class="bi bi-camera me-1"></i> Absensi
                        </a>
                    </div>
                </div>

                <!-- 2 Kolom Info (Dosen Pengampu + Tahap ACC/Revisi/Final di Kiri, Pertemuan 1 & 2 + Laporan di Kanan) -->
                <div class="row g-3 mb-3">
                    <div class="col-12 col-lg-6">
                        <div class="info-subcard d-flex flex-column justify-content-between gap-3">
                            <div>
                                <div class="text-secondary small mb-0.5">Dosen Pengampu</div>
                                <div class="fw-bold text-dark">{{ $dosenPengampu }}</div>
                            </div>

                            <div class="pt-2 border-top">
                                <div class="row g-2 small">
                                    <div class="col-12 col-sm-4">
                                        <div class="d-flex align-items-center justify-content-between gap-1">
                                            <span class="text-primary fw-semibold">Tahap ACC</span>
                                            <span class="badge {{ $accOpen ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}" style="font-size: 0.65rem;">
                                                {{ $accOpen ? 'Buka' : 'Tutup' }}
                                            </span>
                                        </div>
                                        <div class="fw-semibold {{ $accDeadline ? 'text-dark' : 'text-secondary fst-italic' }}">
                                            {{ $accDeadline ? $formatTanggalImport($accDeadline, 'd M Y • H:i') : 'Menunggu Aslab' }}
                                        </div>
                                    </div>
                                    <div class="col-12 col-sm-4">
                                        <div class="d-flex align-items-center justify-content-between gap-1">
                                            <span class="text-warning-emphasis fw-semibold">Tahap Revisi</span>
                                            <span class="badge {{ $revisiOpen ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}" style="font-size: 0.65rem;">
                                                {{ $revisiOpen ? 'Buka' : 'Tutup' }}
                                            </span>
                                        </div>
                                        <div class="fw-semibold {{ $revisiDeadline ? 'text-dark' : 'text-secondary fst-italic' }}">
                                            {{ $revisiDeadline ? $formatTanggalImport($revisiDeadline, 'd M Y • H:i') : 'Menunggu Aslab' }}
                                        </div>
                                    </div>
                                    <div class="col-12 col-sm-4">
                                        <div class="d-flex align-items-center justify-content-between gap-1">
                                            <span class="text-danger fw-semibold">Tahap Final</span>
                                            <span class="badge {{ $finalOpen ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}" style="font-size: 0.65rem;">
                                                {{ $finalOpen ? 'Buka' : 'Tutup' }}
                                            </span>
                                        </div>
                                        <div class="fw-semibold {{ $finalDeadline ? 'text-dark' : 'text-secondary fst-italic' }}">
                                            {{ $finalDeadline ? $formatTanggalImport($finalDeadline, 'd M Y • H:i') : 'Menunggu Aslab' }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-lg-6">
                        <div class="info-subcard d-flex flex-column justify-content-between gap-2">
                            <div class="row g-2 pb-2 border-bottom small">
                                <div class="col-12 col-sm-6">
                                    <div class="text-secondary">Pertemuan 1</div>
                                    <div class="fw-semibold text-dark">{{ $p1Tanggal }}</div>
                                    <div class="text-secondary" style="font-size: 0.75rem;">{{ $p1Jam }}</div>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <div class="text-secondary">Pertemuan 2</div>
                                    <div class="fw-semibold text-dark">{{ $p2Tanggal }}</div>
                                    <div class="text-secondary" style="font-size: 0.75rem;">{{ $p2Jam }}</div>
                                </div>
                            </div>

                            <div class="row g-2 small">
                                <div class="col-12 col-sm-6">
                                    <div class="text-warning-emphasis fw-semibold">Laporan Sementara</div>
                                    <div class="fw-bold text-dark">{{ $lapSementaraText }}</div>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <div class="text-danger fw-semibold">Laporan Akhir</div>
                                    <div class="fw-bold text-dark">{{ $lapAkhirText }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Form Atur Deadline & Buka/Tutup Akses per Sesi (Collapse) -->
                <div class="collapse mb-3 pt-3 border-top" id="{{ $deadlineFormId }}">
                    @if ($sesiTarget && \Illuminate\Support\Facades\Route::has('aslab.penilaian.deadline'))
                        <div id="{{ $deadlineBoxId }}"
                             data-sesi-map="{{ json_encode($sesiMapData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}">

                            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-2">
                                <div class="fw-semibold small text-dark">
                                    Atur Deadline &amp; Status Akses per Tahap — {{ $kel->nama_kelompok }} (Kelas {{ $kelasLabel }})
                                </div>

                                @if ($sesiOptions->count() > 1)
                                    <div class="btn-group btn-group-sm align-self-start align-self-sm-auto" role="group" aria-label="Pilih Sesi">
                                        @foreach ([1 => $sesi1, 2 => $sesi2] as $no => $sObj)
                                            @if ($sObj)
                                                <button type="button"
                                                        class="btn {{ $sObj->id === $sesiTarget->id ? 'btn-primary' : 'btn-outline-primary' }} fw-semibold js-sesi-tab"
                                                        data-sesi-key="{{ $no }}"
                                                        onclick="switchDeadlineSesi('{{ $deadlineBoxId }}', '{{ $no }}')">
                                                    Sesi {{ $no }}
                                                </button>
                                            @endif
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            <form method="POST" action="{{ route('aslab.penilaian.deadline') }}">
                                @csrf
                                <input type="hidden" name="sesi_praktikum_id" class="js-sesi-id" value="{{ $sesiTarget->id }}">
                                <input type="hidden" name="nomor_sesi" class="js-nomor-sesi" value="{{ $defaultSesiKey }}">
                                <input type="hidden" name="kelompok_id" value="{{ $kel->id }}">

                                <div class="row g-3">
                                    <!-- Tahap ACC -->
                                    <div class="col-12 col-md-4">
                                        <div class="p-2.5 rounded-3 border bg-light bg-opacity-50">
                                            <div class="d-flex justify-content-between align-items-center gap-2 mb-1.5">
                                                <label class="form-label small fw-semibold text-primary mb-0">Deadline ACC</label>
                                                @if (\Illuminate\Support\Facades\Route::has('aslab.penilaian.buka-akses'))
                                                    <button type="submit"
                                                            name="tahap"
                                                            value="acc"
                                                            formaction="{{ route('aslab.penilaian.buka-akses') }}"
                                                            formmethod="POST"
                                                            class="btn btn-sm py-0 px-2 js-toggle-acc {{ $accOpen ? 'btn-outline-secondary' : 'btn-outline-success' }}"
                                                            style="font-size: 0.72rem;">
                                                        {{ $accOpen ? 'Tutup ACC' : 'Buka ACC' }}
                                                    </button>
                                                @endif
                                            </div>
                                            <input type="datetime-local" name="acc_deadline" class="form-control form-control-sm js-acc-input"
                                                   value="{{ old('acc_deadline', $formatInputDatetime($accDeadline)) }}">
                                        </div>
                                    </div>

                                    <!-- Tahap Revisi -->
                                    <div class="col-12 col-md-4">
                                        <div class="p-2.5 rounded-3 border bg-light bg-opacity-50">
                                            <div class="d-flex justify-content-between align-items-center gap-2 mb-1.5">
                                                <label class="form-label small fw-semibold text-warning-emphasis mb-0">Deadline Revisi</label>
                                                @if (\Illuminate\Support\Facades\Route::has('aslab.penilaian.buka-akses'))
                                                    <button type="submit"
                                                            name="tahap"
                                                            value="revisi"
                                                            formaction="{{ route('aslab.penilaian.buka-akses') }}"
                                                            formmethod="POST"
                                                            class="btn btn-sm py-0 px-2 js-toggle-revisi {{ $revisiOpen ? 'btn-outline-secondary' : 'btn-outline-success' }}"
                                                            style="font-size: 0.72rem;">
                                                        {{ $revisiOpen ? 'Tutup Revisi' : 'Buka Revisi' }}
                                                    </button>
                                                @endif
                                            </div>
                                            <input type="datetime-local" name="revisi_deadline" class="form-control form-control-sm js-revisi-input"
                                                   value="{{ old('revisi_deadline', $formatInputDatetime($revisiDeadline)) }}">
                                        </div>
                                    </div>

                                    <!-- Tahap Final -->
                                    <div class="col-12 col-md-4">
                                        <div class="p-2.5 rounded-3 border bg-light bg-opacity-50">
                                            <div class="d-flex justify-content-between align-items-center gap-2 mb-1.5">
                                                <label class="form-label small fw-semibold text-danger mb-0">Deadline Final</label>
                                                @if (\Illuminate\Support\Facades\Route::has('aslab.penilaian.buka-akses'))
                                                    <button type="submit"
                                                            name="tahap"
                                                            value="final"
                                                            formaction="{{ route('aslab.penilaian.buka-akses') }}"
                                                            formmethod="POST"
                                                            class="btn btn-sm py-0 px-2 js-toggle-final {{ $finalOpen ? 'btn-outline-secondary' : 'btn-outline-success' }}"
                                                            style="font-size: 0.72rem;">
                                                        {{ $finalOpen ? 'Tutup Final' : 'Buka Final' }}
                                                    </button>
                                                @endif
                                            </div>
                                            <input type="datetime-local" name="final_deadline" class="form-control form-control-sm js-final-input"
                                                   value="{{ old('final_deadline', $formatInputDatetime($finalDeadline)) }}">
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mt-3">
                                    <span class="small text-secondary js-sesi-hint">
                                        Mengatur deadline untuk <strong>{{ 'Sesi ' . ($sesiTarget->nomor_sesi ?? 1) }}</strong> (kosong jika belum diatur).
                                    </span>
                                    <button type="submit" class="btn btn-primary btn-sm fw-semibold px-4 align-self-end align-self-sm-auto">
                                        <i class="bi bi-calendar-check me-1"></i> Simpan Deadline Tahap
                                    </button>
                                </div>
                            </form>
                        </div>
                    @else
                        <div class="text-secondary small">Sesi praktikum belum tersedia atau route deadline belum terdaftar.</div>
                    @endif
                </div>

                <!-- Daftar Praktikan Terdaftar (di dalam card yang sama) -->
                <div class="pt-3 border-top">
                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3">
                        <div>
                            <h6 class="fw-bold text-dark mb-0">Daftar Praktikan Terdaftar</h6>
                            <div class="text-secondary small">Total {{ $jumlahAnggota }} Mahasiswa aktif di kelompok ini</div>
                        </div>
                        <input type="text"
                               id="{{ $searchInputId }}"
                               class="form-control form-control-sm w-100"
                               style="max-width: 260px;"
                               placeholder="Cari NIM atau nama..."
                               onkeyup="filterRosterTable('{{ $searchInputId }}', '{{ $tableBodyId }}')">
                    </div>

                    <div class="table-responsive border rounded-3">
                        <table class="table table-hover roster-table mb-0">
                            <thead>
                                <tr>
                                    <th class="ps-3" style="width: 64px;">No</th>
                                    <th style="width: 190px;">NIM</th>
                                    <th>Nama Mahasiswa</th>
                                </tr>
                            </thead>
                            <tbody id="{{ $tableBodyId }}">
                                @forelse ($anggotaList as $idx => $mhs)
                                    <tr>
                                        <td class="ps-3 text-secondary">{{ $idx + 1 }}</td>
                                        <td class="fw-semibold text-primary">{{ $mhs->nim_nip ?? '-' }}</td>
                                        <td class="fw-semibold text-dark">{{ $mhs->name }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-secondary py-3">Belum ada mahasiswa terdaftar pada kelompok ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @empty
            <div class="card-simprak p-4 text-center text-secondary small">
                Tidak ada kelompok binaan yang sesuai dengan filter.
            </div>
        @endforelse
    </div>
@endsection

@push('scripts')
<script>
    function resetKelompokKelasAndSubmit(form) {
        const kelompokSelect = form.querySelector('select[name="kelompok_id"]');
        const kelasSelect = form.querySelector('select[name="kelas"]');
        if (kelompokSelect) kelompokSelect.value = '';
        if (kelasSelect) kelasSelect.value = '';
        form.submit();
    }

    function filterRosterTable(inputId, tbodyId) {
        const input = document.getElementById(inputId);
        const tbody = document.getElementById(tbodyId);
        if (!input || !tbody) return;

        const q = input.value.trim().toLowerCase();
        const rows = tbody.querySelectorAll('tr');

        rows.forEach((row) => {
            if (row.children.length < 3) return;
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(q) ? '' : 'none';
        });
    }

    function applyToggleStyle(btn, isOpen, labelTahap) {
        if (!btn) return;
        btn.classList.remove('btn-outline-secondary', 'btn-outline-success');
        if (isOpen) {
            btn.classList.add('btn-outline-secondary');
            btn.textContent = 'Tutup ' + labelTahap;
        } else {
            btn.classList.add('btn-outline-success');
            btn.textContent = 'Buka ' + labelTahap;
        }
    }

    function switchDeadlineSesi(boxId, sesiKey) {
        const box = document.getElementById(boxId);
        if (!box) return;

        const map = JSON.parse(box.getAttribute('data-sesi-map') || '{}');
        const data = map[String(sesiKey)];
        if (!data) return;

        box.querySelectorAll('.js-sesi-tab').forEach((btn) => {
            const active = btn.getAttribute('data-sesi-key') === String(sesiKey);
            btn.classList.toggle('btn-primary', active);
            btn.classList.toggle('btn-outline-primary', !active);
        });

        const sesiIdInput = box.querySelector('.js-sesi-id');
        const nomorSesiInput = box.querySelector('.js-nomor-sesi');
        const accInput = box.querySelector('.js-acc-input');
        const revInput = box.querySelector('.js-revisi-input');
        const finInput = box.querySelector('.js-final-input');
        const hint = box.querySelector('.js-sesi-hint');

        if (sesiIdInput) sesiIdInput.value = data.id ?? '';
        if (nomorSesiInput) nomorSesiInput.value = data.nomor_sesi ?? sesiKey;
        if (accInput) accInput.value = data.acc ?? '';
        if (revInput) revInput.value = data.revisi ?? '';
        if (finInput) finInput.value = data.final ?? '';
        if (hint) {
            hint.innerHTML = `Mengatur deadline untuk <strong>${data.label}</strong> (kosong jika belum diatur).`;
        }

        applyToggleStyle(box.querySelector('.js-toggle-acc'), !!data.acc_open, 'ACC');
        applyToggleStyle(box.querySelector('.js-toggle-revisi'), !!data.revisi_open, 'Revisi');
        applyToggleStyle(box.querySelector('.js-toggle-final'), !!data.final_open, 'Final');
    }
</script>
@endpush