@extends('layouts.app')

@section('title', 'Penilaian Laporan Aslab - SIMPRAK')
@section('page-title', 'Penilaian Laporan')
@section('role-badge', 'Aslab')
@section('user-initial', 'AL')

@section('sidebar-menu')
    @include('aslab.partials.sidebar')
@endsection

@push('styles')
<style>
    .deadline-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 0.85rem 1rem;
    }

    .member-row {
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        border-radius: 12px;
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

        $semuaPraktikumDb = \Illuminate\Support\Facades\Schema::hasTable('praktikums')
            ? \App\Models\Praktikum::with('sesiPraktikums')->orderBy('nama_praktikum')->get()
            : collect();

        $daftarPraktikum = ($praktikums ?? collect())
            ->merge($semuaPraktikumDb)
            ->merge($kelompokBinaan->map(fn ($k) => $k->praktikum)->filter())
            ->unique(fn ($p) => $p->id ?? $p->nama_praktikum)
            ->sortBy('nama_praktikum')
            ->values();

        $kelompokIdFilter = request('kelompok_id');
        $statusFilter = request('status');
        $activeTab = request('tab', 'laporan');

        $kelompokDariFilter = $kelompokIdFilter
            ? $kelompokBinaan->firstWhere('id', (int) $kelompokIdFilter)
            : null;

        // Jika datang dari Kelompok Binaan via "Buka Penilaian", sinkronkan Mata Praktikum dengan kelompok tersebut
        $praktikumParam = request('praktikum');
        if ($praktikumParam !== null) {
            $praktikumDipilih = (string) $praktikumParam;
        } elseif ($kelompokDariFilter) {
            $praktikumDipilih = (string) ($kelompokDariFilter->praktikum->nama_praktikum ?? '');
        } else {
            $praktikumDipilih = '';
        }

        $praktikumObjDipilih = $praktikumDipilih !== ''
            ? $daftarPraktikum->firstWhere('nama_praktikum', $praktikumDipilih)
            : null;

        // Opsi dropdown Kelompok (disaring sesuai mata praktikum jika dipilih)
        $opsiKelompok = $kelompokBinaan->filter(function ($kel) use ($praktikumDipilih) {
            if ($praktikumDipilih === '') {
                return true;
            }
            return ($kel->praktikum->nama_praktikum ?? '') === $praktikumDipilih;
        })->values();

        if ($kelompokIdFilter && !$opsiKelompok->contains('id', (int) $kelompokIdFilter) && $kelompokDariFilter) {
            $opsiKelompok = $opsiKelompok->prepend($kelompokDariFilter)->values();
        }

        // Kelompok yang tampil di antrean
        $kelompokTerfilter = $kelompokBinaan->filter(function ($kel) use ($praktikumDipilih, $kelompokIdFilter) {
            if ($kelompokIdFilter) {
                return (int) $kel->id === (int) $kelompokIdFilter;
            }
            if ($praktikumDipilih === '') {
                return true;
            }
            return ($kel->praktikum->nama_praktikum ?? '') === $praktikumDipilih;
        })->values();

        // Dropdown Sesi Praktikum: hanya Sesi 1 dan Sesi 2 (tanpa kata Modul)
        $sesiSumber = $praktikumObjDipilih
            ? ($praktikumObjDipilih->sesiPraktikums ?? collect())
            : $kelompokTerfilter->flatMap(fn ($k) => $k->praktikum?->sesiPraktikums ?? collect())->unique('id');

        $sesiDbPraktikum = $sesiSumber->sortBy('nomor_sesi')->values();
        $sesi1Obj = $sesiDbPraktikum->firstWhere('nomor_sesi', 1) ?? $sesiDbPraktikum->get(0);
        $sesi2Obj = $sesiDbPraktikum->firstWhere('nomor_sesi', 2) ?? $sesiDbPraktikum->get(1);

        $opsiSesi = [
            '1' => ['label' => 'Sesi 1', 'model' => $sesi1Obj],
            '2' => ['label' => 'Sesi 2', 'model' => $sesi2Obj],
        ];

        $sesiIdParam = request('sesi_id');
        $sesiKeyDefault = ($sesiIdParam && $sesi2Obj && (int) $sesiIdParam === (int) $sesi2Obj->id) ? '2' : '1';
        $sesiKeyDipilih = (string) request('sesi_nomor', $sesiKeyDefault);
        if (!array_key_exists($sesiKeyDipilih, $opsiSesi)) {
            $sesiKeyDipilih = '1';
        }
        $sesiNomorDipilih = (int) $sesiKeyDipilih;

        $sesiObjDipilih = $opsiSesi[$sesiKeyDipilih]['model'] ?? null;
        $sesiLabel = $opsiSesi[$sesiKeyDipilih]['label'];

        // Default tahap selalu ACC
        $tahapDipilih = request('tahap', 'ACC');
        $tahapDbKey = match (strtolower((string) $tahapDipilih)) {
            'revisi' => 'revisi',
            'final' => 'final',
            default => 'acc',
        };
        $tahapLabel = match ($tahapDbKey) {
            'revisi' => 'Revisi',
            'final' => 'Final',
            default => 'ACC',
        };
        $kolomDeadlineTahap = match ($tahapDbKey) {
            'revisi' => 'revisi_deadline',
            'final' => 'final_deadline',
            default => 'acc_deadline',
        };
        $badgeDeadlineClass = match ($tahapDbKey) {
            'revisi' => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
            'final' => 'bg-danger-subtle text-danger border-danger-subtle',
            default => 'bg-info-subtle text-info-emphasis border-info-subtle',
        };

        $kelompokIds = $kelompokTerfilter->pluck('id');
        $laporansTerkait = $laporans ?? \App\Models\PengumpulanLaporan::whereIn('kelompok_id', $kelompokIds)
            ->when($sesiObjDipilih, fn ($q) => $q->where('sesi_praktikum_id', $sesiObjDipilih->id))
            ->when($tahapDipilih, fn ($q) => $q->where('tahap', $tahapDbKey))
            ->when($statusFilter === 'belum_dicek', fn ($q) => $q->whereNull('seen_by_aslab_at'))
            ->orderByDesc('id')
            ->get();

        $adaFilterAktif = $kelompokIdFilter || $statusFilter || $praktikumDipilih !== '' || $sesiKeyDipilih !== '1' || $tahapDbKey !== 'acc';
    @endphp

    <!-- 1. Filter Mata Praktikum, Kelompok, Sesi, dan Tahap -->
    <form method="GET" action="/aslab/penilaian" class="card-simprak p-3 p-md-4 mb-4">
        @if ($activeTab !== 'laporan')
            <input type="hidden" name="tab" value="{{ $activeTab }}">
        @endif
        <div class="row g-3 align-items-end">
            <div class="col-12 col-md-3">
                <label class="form-label fw-semibold small text-dark">Mata Praktikum</label>
                <select name="praktikum" class="form-select form-select-sm" onchange="resetKelompokAndSubmit(this.form)">
                    <option value="" {{ $praktikumDipilih === '' ? 'selected' : '' }}>Semua Mata Praktikum</option>
                    @foreach ($daftarPraktikum as $p)
                        <option value="{{ $p->nama_praktikum }}" {{ $praktikumDipilih === $p->nama_praktikum ? 'selected' : '' }}>
                            {{ $p->nama_praktikum }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label fw-semibold small text-dark">Kelompok</label>
                <select name="kelompok_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="" {{ !$kelompokIdFilter ? 'selected' : '' }}>Semua Kelompok</option>
                    @foreach ($opsiKelompok as $kelOpt)
                        <option value="{{ $kelOpt->id }}" {{ (string) $kelompokIdFilter === (string) $kelOpt->id ? 'selected' : '' }}>
                            {{ $kelOpt->nama_kelompok }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label fw-semibold small text-dark">Sesi Praktikum</label>
                <select name="sesi_nomor" class="form-select form-select-sm" onchange="this.form.submit()">
                    @foreach ($opsiSesi as $key => $opt)
                        <option value="{{ $key }}" {{ $sesiKeyDipilih === $key ? 'selected' : '' }}>
                            {{ $opt['label'] }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label fw-semibold small text-dark">Tahap</label>
                <select name="tahap" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="ACC" {{ $tahapDbKey === 'acc' ? 'selected' : '' }}>ACC</option>
                    <option value="Revisi" {{ $tahapDbKey === 'revisi' ? 'selected' : '' }}>Revisi</option>
                    <option value="Final" {{ $tahapDbKey === 'final' ? 'selected' : '' }}>Final</option>
                </select>
            </div>
            <div class="col-12 col-md-2">
                @if ($adaFilterAktif)
                    <a href="/aslab/penilaian{{ $activeTab !== 'laporan' ? ('?tab=' . urlencode($activeTab)) : '' }}"
                       class="btn btn-outline-secondary btn-sm w-100 fw-semibold">
                        Reset
                    </a>
                @else
                    <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">Terapkan</button>
                @endif
            </div>
        </div>
    </form>

    <!-- 2. Panel Konten Sesuai Tab Sidebar -->
    @if ($activeTab === 'modul')
        <div class="card-simprak p-3 p-md-4 mb-4">
            <h6 class="fw-bold text-dark mb-1">Modul Praktikum &amp; Aturan Penulisan</h6>
            <div class="text-secondary small mb-3">Unggahan modul dan pedoman format laporan untuk sesi yang dipilih (endpoint backend menyusul).</div>
            <div class="deadline-box small text-secondary">
                Modul aktif {{ $sesiLabel }}: <strong>{{ $sesiObjDipilih?->file_modul ?: 'Belum diunggah' }}</strong>
            </div>
        </div>
    @elseif ($activeTab === 'absensi')
        <div class="card-simprak p-3 p-md-4 mb-4">
            <h6 class="fw-bold text-dark mb-1">Absensi &amp; Dokumentasi Kegiatan</h6>
            <div class="text-secondary small mb-3">Unggah berkas/foto absensi langsung dan dokumentasi praktikum per kelompok binaan (endpoint backend menyusul).</div>
            <div class="deadline-box small text-secondary">
                Pilih kelompok di bawah untuk menyiapkan berkas absensi &amp; dokumentasi ({{ $sesiLabel }}).
            </div>
        </div>
    @elseif ($activeTab === 'nilai')
        <div class="card-simprak p-3 p-md-4 mb-4">
            <h6 class="fw-bold text-dark mb-1">Input Nilai Praktikum (Template Excel Laboran)</h6>
            <div class="text-secondary small mb-3">Unduh template nilai dari Laboran, lengkapi nilai anggota kelompok binaan, lalu unggah kembali (endpoint backend menyusul).</div>
            <div class="deadline-box small text-secondary">
                Pastikan kolom NIM/NIP dan nilai sesuai format template Laboran sebelum impor.
            </div>
        </div>
    @endif

    <!-- 3. Antrean Laporan per Kelompok -->
    @if ($activeTab === 'laporan' || $statusFilter)
        <div class="d-flex flex-column gap-3">
            @forelse ($kelompokTerfilter as $index => $kel)
                @php
                    $anggotaKel = $kel->anggota ?? collect();
                    $totalAnggota = $anggotaKel->count();
                    $lapKelompok = $laporansTerkait->where('kelompok_id', $kel->id);
                    $jumlahSudah = $anggotaKel->filter(function ($mhs) use ($lapKelompok) {
                        return $lapKelompok->where('mahasiswa_id', $mhs->id)->isNotEmpty();
                    })->count();
                    $matkulKel = $kel->praktikum->nama_praktikum ?? ($praktikumDipilih ?: 'Praktikum');

                    $sesiKelList = ($kel->praktikum?->sesiPraktikums ?? collect())->sortBy('nomor_sesi')->values();
                    $sesiKelDipilih = $sesiKelList->firstWhere('nomor_sesi', $sesiNomorDipilih)
                        ?? $sesiKelList->get($sesiNomorDipilih - 1)
                        ?? $sesiKelList->first();
                    $deadlineTahap = $sesiKelDipilih?->{$kolomDeadlineTahap}
                        ?? $sesiKelList->first(fn ($s) => !empty($s->{$kolomDeadlineTahap}))?->{$kolomDeadlineTahap};
                    $deadlineTahapText = $deadlineTahap
                        ? \Carbon\Carbon::parse($deadlineTahap)->translatedFormat('d M Y • H:i')
                        : 'Belum diatur';

                    $bukaAntrean = ($kelompokIdFilter && (int) $kel->id === (int) $kelompokIdFilter)
                        || (!$kelompokIdFilter && $index === 0);
                @endphp

                <div class="card-simprak p-3 p-md-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="min-w-0">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <h6 class="fw-bold text-dark mb-0">{{ $kel->nama_kelompok }}</h6>
                                <span class="badge bg-primary-subtle text-primary rounded-pill">
                                    {{ $tahapLabel }}: {{ $jumlahSudah }}/{{ $totalAnggota }}
                                </span>
                                <span class="badge border rounded-pill {{ $badgeDeadlineClass }}">
                                    <i class="bi bi-clock me-1"></i>Deadline {{ $tahapLabel }}: {{ $deadlineTahapText }}
                                </span>
                            </div>
                            <div class="text-secondary small">{{ $matkulKel }} &bull; {{ $sesiLabel }}</div>
                        </div>

                        <button type="button"
                                class="btn btn-light border btn-sm fw-semibold text-dark d-inline-flex align-items-center gap-2 flex-shrink-0"
                                data-bs-toggle="collapse"
                                data-bs-target="#collapseKel{{ $kel->id }}"
                                aria-expanded="{{ $bukaAntrean ? 'true' : 'false' }}"
                                aria-controls="collapseKel{{ $kel->id }}">
                            <span>Antrean ({{ $totalAnggota }})</span>
                            <i class="bi bi-chevron-down"></i>
                        </button>
                    </div>

                    <div class="collapse {{ $bukaAntrean ? 'show' : '' }} mt-3 pt-3 border-top" id="collapseKel{{ $kel->id }}">
                        <div class="d-flex flex-column gap-2">
                            @forelse ($anggotaKel as $mhs)
                                @php
                                    $lapMhs = $lapKelompok->where('mahasiswa_id', $mhs->id)->first();
                                    $sudah = (bool) $lapMhs;
                                    $belumDilihat = $lapMhs && is_null($lapMhs->seen_by_aslab_at);
                                    $detailUrl = '/aslab/penilaian/detail?mahasiswa_id=' . $mhs->id
                                        . '&tahap=' . urlencode($tahapDbKey)
                                        . '&sesi=' . urlencode($sesiLabel)
                                        . ($sesiKelDipilih ? '&sesi_id=' . $sesiKelDipilih->id : '')
                                        . ($lapMhs ? '&laporan_id=' . $lapMhs->id : '');
                                @endphp
                                <div class="member-row p-3 d-flex justify-content-between align-items-center gap-2">
                                    <div class="d-flex align-items-center gap-3 min-w-0">
                                        @if ($sudah)
                                            <i class="bi bi-check-circle-fill text-success fs-6 flex-shrink-0" title="Sudah"></i>
                                        @else
                                            <i class="bi bi-x-circle-fill text-danger fs-6 flex-shrink-0" title="Belum"></i>
                                        @endif
                                        <div class="min-w-0">
                                            <div class="d-flex flex-wrap align-items-center gap-1.5">
                                                <span class="fw-semibold text-dark small text-truncate">{{ $mhs->name }}</span>
                                                @if ($belumDilihat)
                                                    <span class="badge bg-info-subtle text-info-emphasis rounded-pill">Baru</span>
                                                @endif
                                            </div>
                                            <div class="text-secondary" style="font-size: 0.76rem;">{{ $mhs->nim_nip ?? '-' }}</div>
                                        </div>
                                    </div>

                                    <a href="{{ $detailUrl }}"
                                        class="btn btn-outline-primary btn-sm fw-semibold flex-shrink-0">
                                        Periksa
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
                    Belum ada kelompok binaan yang sesuai dengan filter.
                </div>
            @endforelse
        </div>
    @endif
@endsection

@push('scripts')
<script>
    function resetKelompokAndSubmit(form) {
        const kelompokSelect = form.querySelector('select[name="kelompok_id"]');
        if (kelompokSelect) {
            kelompokSelect.value = '';
        }
        form.submit();
    }
</script>
@endpush