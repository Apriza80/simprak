@extends('layouts.app')

@section('title', 'Jadwal Praktikum - SIMPRAK')
@section('page-title', 'Jadwal Praktikum')
@section('role-badge', 'Mahasiswa')
@section('user-initial', 'MH')

@section('sidebar-menu')
    @include('mahasiswa.partials.sidebar')
@endsection

@push('styles')
<style>
    .stage-box {
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        background: #f8fafc;
        padding: 0.75rem 0.85rem;
        text-decoration: none;
        color: inherit;
        display: block;
        height: 100%;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .stage-box:hover {
        border-color: #2563eb;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.08);
    }

    .info-panel {
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        background: #ffffff;
        padding: 1rem 1.15rem;
        height: 100%;
    }
</style>
@endpush

@section('content')
    @php
        $mhsUser = Auth::user();
        $semuaKelompok = $kelompoks ?? ($mhsUser
            ? $mhsUser->kelompoks()->with(['praktikum.sesiPraktikums', 'aslab', 'anggota'])->get()
            : collect());

        $praktikumOptions = $semuaKelompok->pluck('praktikum')->filter()->unique('id')->values();

        $filterPraktikumId = request('praktikum_id');
        $filterKelompokId = request('kelompok_id');

        $daftarKelompok = $semuaKelompok
            ->when($filterPraktikumId, fn ($col) => $col->where('praktikum_id', (int) $filterPraktikumId))
            ->when($filterKelompokId, fn ($col) => $col->where('id', (int) $filterKelompokId))
            ->values();

        $kelompokOptions = $filterPraktikumId
            ? $semuaKelompok->where('praktikum_id', (int) $filterPraktikumId)->values()
            : $semuaKelompok;

        $laporanMhs = $mhsUser
            ? \App\Models\PengumpulanLaporan::where('mahasiswa_id', $mhsUser->id)
                ->orderByDesc('id')
                ->get()
            : collect();
    @endphp

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-4 mb-4" role="alert">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-check-circle-fill fs-5 flex-shrink-0"></i>
                <span class="fw-medium">{{ session('success') }}</span>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    <!-- Filter Bar (Mata Praktikum & Kelompok) -->
    <div class="card-simprak p-3 p-md-4 mb-4">
        <form method="GET" action="/mahasiswa/praktikum" class="row g-3 align-items-end">
            <div class="col-12 col-md-5">
                <label class="form-label small fw-semibold text-dark mb-1">Mata Praktikum</label>
                <select name="praktikum_id" class="form-select">
                    <option value="">Semua Praktikum</option>
                    @foreach ($praktikumOptions as $p)
                        <option value="{{ $p->id }}" {{ (string) $filterPraktikumId === (string) $p->id ? 'selected' : '' }}>
                            {{ $p->nama_praktikum }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-md-5">
                <label class="form-label small fw-semibold text-dark mb-1">Kelompok</label>
                <select name="kelompok_id" class="form-select">
                    <option value="">Semua Kelompok</option>
                    @foreach ($kelompokOptions as $k)
                        <option value="{{ $k->id }}" {{ (string) $filterKelompokId === (string) $k->id ? 'selected' : '' }}>
                            {{ $k->nama_kelompok }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary fw-semibold flex-grow-1">Terapkan</button>
                @if ($filterPraktikumId || $filterKelompokId)
                    <a href="/mahasiswa/praktikum" class="btn btn-light border fw-semibold" title="Reset">Reset</a>
                @endif
            </div>
        </form>
    </div>

    @forelse ($daftarKelompok as $kelIndex => $kel)
        @php
            $praktikum = $kel->praktikum;
            $anggotaKel = ($kel->anggota ?? collect())->values();
            $sesiList = ($praktikum?->sesiPraktikums ?? collect())->sortBy('nomor_sesi')->values();
            $sesi1 = $sesiList->firstWhere('nomor_sesi', 1) ?? $sesiList->first();
            $sesi2 = $sesiList->firstWhere('nomor_sesi', 2) ?? $sesiList->skip(1)->first();
            $sesiAktif = $sesi2 ?? $sesi1;

            // Dummy sementara untuk preview tampilan jika di DB belum diisi
            $dosenPengampu = $praktikum?->dosen_pengampu
                ?? $praktikum?->dosen
                ?? 'Dr. Irwan Alnarus Kautsar, S.Kom., M.Kom.';
            $aslabName = $kel->aslab->name ?? 'Belum ditugaskan';
            $aslabHp = $kel->aslab->no_hp ?? null;
            $labName = $praktikum?->lab_nama ?? $praktikum?->laboratorium ?? 'Lab Informatika';

            $waClean = preg_replace('/[^0-9]/', '', (string) ($aslabHp ?? ''));
            $waText = urlencode('Halo ' . $aslabName . ', saya ' . ($mhsUser->name ?? 'Mahasiswa') . ' (' . ($mhsUser->nim_nip ?? '-') . ') ' . $kel->nama_kelompok);

            $lapSesi = $sesiAktif ? $laporanMhs->where('sesi_praktikum_id', $sesiAktif->id) : collect();
            $terbuka = (bool) ($sesiAktif?->is_open ?? true);

            $tahapCards = [
                'acc' => [
                    'title' => 'Tahap ACC',
                    'color' => 'text-primary',
                    'deadline' => null,
                    'open' => (bool) ($sesiAktif?->is_acc_open ?? $sesiAktif?->acc_buka ?? $terbuka),
                    'submitted' => $lapSesi->where('tahap', 'acc')->isNotEmpty(),
                ],
                'revisi' => [
                    'title' => 'Tahap Revisi',
                    'color' => 'text-warning-emphasis',
                    'deadline' => null,
                    'open' => (bool) ($sesiAktif?->is_revisi_open ?? $sesiAktif?->revisi_buka ?? $terbuka),
                    'submitted' => $lapSesi->where('tahap', 'revisi')->isNotEmpty(),
                ],
                'final' => [
                    'title' => 'Tahap Final',
                    'color' => 'text-danger',
                    'deadline' => null,
                    'open' => (bool) ($sesiAktif?->is_final_open ?? $sesiAktif?->final_buka ?? $terbuka),
                    'submitted' => $lapSesi->where('tahap', 'final')->isNotEmpty(),
                ],
            ];

            $p1Tanggal = $sesi1?->tanggal_praktikum
                ? \Carbon\Carbon::parse($sesi1->tanggal_praktikum)->locale('id')->translatedFormat('l, d F Y')
                : 'Senin, 02 November 2026';
            $p2Tanggal = $sesi2?->tanggal_praktikum
                ? \Carbon\Carbon::parse($sesi2->tanggal_praktikum)->locale('id')->translatedFormat('l, d F Y')
                : 'Senin, 28 Desember 2026';

            $p1Jam = (!empty($sesi1?->jam_mulai) && !empty($sesi1?->jam_selesai))
                ? (substr((string) $sesi1->jam_mulai, 0, 5) . '–' . substr((string) $sesi1->jam_selesai, 0, 5) . ' WIB')
                : '07.50–11.10 WIB';
            $p2Jam = (!empty($sesi2?->jam_mulai) && !empty($sesi2?->jam_selesai))
                ? (substr((string) $sesi2->jam_mulai, 0, 5) . '–' . substr((string) $sesi2->jam_selesai, 0, 5) . ' WIB')
                : '07.50–11.10 WIB';

            $modulUrl = !empty($sesiAktif?->file_modul) ? asset('storage/' . $sesiAktif->file_modul) : null;
            $modulNama = !empty($sesiAktif?->file_modul) ? basename($sesiAktif->file_modul) : 'Modul';
            $collapseId = 'collapseAnggota_' . $kel->id;
            $tableId = 'tableAnggota_' . $kel->id;
            $searchId = 'searchAnggota_' . $kel->id;
        @endphp

        <div class="card-simprak p-3 p-md-4 mb-4">
            <!-- Header Card -->
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-start gap-3 mb-4">
                <div class="min-w-0">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <span class="badge bg-warning-subtle text-warning-emphasis fw-semibold">{{ $kel->nama_kelompok }}</span>
                    </div>
                    <h4 class="fw-bold text-dark mb-1">{{ $praktikum->nama_praktikum ?? 'Praktikum' }}</h4>
                    <div class="text-secondary small">
                        <i class="bi bi-pc-display me-1"></i> {{ $labName }}
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                    @if ($waClean !== '')
                        <a href="https://wa.me/{{ $waClean }}?text={{ $waText }}"
                           target="_blank" rel="noopener"
                           class="btn btn-outline-success btn-sm fw-semibold px-3">
                            <i class="bi bi-whatsapp me-1"></i> Chat Aslab
                        </a>
                    @endif
                    <a href="/mahasiswa/penilaian?praktikum_id={{ $praktikum?->id }}&kelompok_id={{ $kel->id }}&sesi_id={{ $sesiAktif?->id }}"
                       class="btn btn-primary btn-sm fw-semibold px-3">
                        <i class="bi bi-upload me-1"></i> Upload Laporan
                    </a>
                </div>
            </div>

            <!-- 2 Panel Info -->
            <div class="row g-3 mb-3">
                <div class="col-12 col-xl-7">
                    <div class="info-panel">
                        <div class="pb-3 mb-3 border-bottom">
                            <div class="small text-secondary">Dosen Pengampu</div>
                            <div class="fw-bold text-dark">{{ $dosenPengampu }}</div>
                            <div class="small text-secondary mt-2">Aslab</div>
                            <div class="fw-semibold text-dark">{{ $aslabName }}</div>
                        </div>

                        <div class="row g-2">
                            @foreach ($tahapCards as $tahapKey => $cfg)
                                @php
                                    $tahapUrl = '/mahasiswa/penilaian?praktikum_id=' . urlencode((string) ($praktikum?->id ?? ''))
                                        . '&kelompok_id=' . urlencode((string) $kel->id)
                                        . '&sesi_id=' . urlencode((string) ($sesiAktif?->id ?? ''))
                                        . '&tahap=' . $tahapKey;
                                @endphp
                                <div class="col-12 col-sm-4">
                                    <a href="{{ $tahapUrl }}" class="stage-box">
                                        <div class="d-flex justify-content-between align-items-center gap-1 mb-1">
                                            <span class="fw-bold small {{ $cfg['color'] }}">{{ $cfg['title'] }}</span>
                                            <span class="badge {{ $cfg['open'] ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                                {{ $cfg['open'] ? 'Buka' : 'Tutup' }}
                                            </span>
                                        </div>
                                        <div class="small text-secondary fw-medium">
                                            {{ $cfg['deadline'] ? \Carbon\Carbon::parse($cfg['deadline'])->format('d M Y · H:i') : 'Belum diatur' }}
                                        </div>
                                        <div class="small mt-1 {{ $cfg['submitted'] ? 'text-success fw-semibold' : 'text-secondary' }}">
                                            {{ $cfg['submitted'] ? 'Sudah Upload' : 'Menunggu Upload' }}
                                        </div>
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="col-12 col-xl-5">
                    <div class="info-panel d-flex flex-column justify-content-between gap-3">
                        <div class="row g-3">
                            <div class="col-12 col-sm-6">
                                <div class="small text-secondary mb-1">&bull; Pertemuan 1:</div>
                                <div class="fw-bold text-dark small">
                                    <i class="bi bi-calendar3 text-primary me-1"></i>{{ $p1Tanggal }}
                                </div>
                                <div class="small text-secondary mt-1">
                                    <i class="bi bi-clock text-danger me-1"></i>{{ $p1Jam }}
                                </div>
                            </div>

                            <div class="col-12 col-sm-6">
                                <div class="small text-secondary mb-1">&bull; Pertemuan 2:</div>
                                <div class="fw-bold text-dark small">
                                    <i class="bi bi-calendar3 text-primary me-1"></i>{{ $p2Tanggal }}
                                </div>
                                <div class="small text-secondary mt-1">
                                    <i class="bi bi-clock text-danger me-1"></i>{{ $p2Jam }}
                                </div>
                            </div>
                        </div>

                        <div class="row g-3 pt-3 border-top">
                            <div class="col-6">
                                <div class="small fw-semibold text-warning-emphasis mb-1">Laporan Sementara</div>
                                <div class="small fw-bold text-dark">
                                    {{ $sesiAktif?->revisi_deadline ? \Carbon\Carbon::parse($sesiAktif->revisi_deadline)->format('d M Y · H:i') : '16 Nov 2026 · 17:00' }}
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="small fw-semibold text-danger mb-1">Laporan Akhir</div>
                                <div class="small fw-bold text-dark">
                                    {{ $sesiAktif?->final_deadline ? \Carbon\Carbon::parse($sesiAktif->final_deadline)->format('d M Y · H:i') : '11 Jan 2027 · 17:00' }}
                                </div>
                            </div>
                        </div>

                        @if ($modulUrl)
                            <div class="d-flex flex-wrap gap-2 pt-2 border-top">
                                <a href="{{ $modulUrl }}" target="_blank" rel="noopener" class="btn btn-light border btn-sm fw-semibold text-primary">
                                    <i class="bi bi-eye me-1"></i> Modul
                                </a>
                                <a href="{{ $modulUrl }}" download="{{ $modulNama }}" class="btn btn-light border btn-sm fw-semibold text-secondary">
                                    <i class="bi bi-download me-1"></i> Unduh Modul
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Anggota Kelompok (Collapsible / Tersembunyi Secara Default) -->
            <div class="pt-2">
                <button class="btn btn-light border btn-sm fw-semibold text-dark d-inline-flex align-items-center gap-2"
                        type="button"
                        data-bs-toggle="collapse"
                        data-bs-target="#{{ $collapseId }}"
                        aria-expanded="false"
                        aria-controls="{{ $collapseId }}">
                    <i class="bi bi-people text-primary"></i>
                    <span>Anggota Kelompok ({{ $anggotaKel->count() }})</span>
                    <i class="bi bi-chevron-down small"></i>
                </button>

                <div class="collapse mt-3" id="{{ $collapseId }}">
                    <div class="border rounded-3 p-3 bg-white">
                        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3">
                            <div class="small text-secondary">
                                Total <strong class="text-dark">{{ $anggotaKel->count() }}</strong> Mahasiswa aktif di kelompok ini
                            </div>
                            <input type="text"
                                   id="{{ $searchId }}"
                                   class="form-control form-control-sm"
                                   style="max-width: 260px;"
                                   placeholder="Cari NIM atau nama..."
                                   oninput="filterAnggotaTable('{{ $tableId }}', this.value)">
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0" id="{{ $tableId }}">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 64px;">NO</th>
                                        <th style="width: 190px;">NIM</th>
                                        <th>NAMA MAHASISWA</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($anggotaKel as $idx => $agt)
                                        <tr>
                                            <td>{{ $idx + 1 }}</td>
                                            <td class="fw-semibold text-primary">{{ $agt->nim_nip ?? '-' }}</td>
                                            <td class="{{ (int) ($agt->id ?? 0) === (int) ($mhsUser?->id ?? 0) ? 'fw-semibold text-dark' : '' }}">
                                                {{ $agt->name ?? '-' }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="text-center text-secondary py-4">Belum ada anggota terdaftar.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="card-simprak p-4 text-center text-secondary small">
            Belum ada jadwal praktikum yang sesuai dengan filter.
        </div>
    @endforelse
@endsection

@push('scripts')
<script>
    function filterAnggotaTable(tableId, keyword) {
        const q = (keyword || '').toLowerCase().trim();
        document.querySelectorAll(`#${tableId} tbody tr`).forEach((tr) => {
            const text = tr.textContent.toLowerCase();
            tr.style.display = text.includes(q) ? '' : 'none';
        });
    }
</script>
@endpush