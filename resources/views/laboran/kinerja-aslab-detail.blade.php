@extends('layouts.app')

@section('title', 'Detail Kinerja Aslab - SIMPRAK')
@section('page-title', 'Detail Kinerja Aslab')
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
        $aslabData = $aslab ?? \App\Models\User::where('role', 'aslab')->with(['kelompokAslab.praktikum', 'kelompokAslab.anggota'])->first();
        $kelompokList = $aslabData?->kelompokAslab ?? collect();
        $kelompokIds = $kelompokList->pluck('id');
        $semuaLaporan = $laporans ?? \App\Models\PengumpulanLaporan::with(['komentars'])
            ->whereIn('kelompok_id', $kelompokIds)
            ->latest('uploaded_at')
            ->get();

        $jumlahMatkul = $kelompokList->pluck('praktikum_id')->filter()->unique()->count();
        $waClean = preg_replace('/[^0-9]/', '', (string) ($aslabData?->no_hp ?? ''));

        // Samakan daftar baris dengan slot anggota pada tiap kelompok ampuan
        $semuaAnggota = $kelompokList->flatMap(fn ($k) => $k->anggota->map(function ($m) use ($k) {
            $m->_kelompok_id = $k->id;
            return $m;
        }))->unique(fn ($item) => $item->_kelompok_id . '-' . $item->id)->values();

        $countFinal = 0;
        $countRevisi = 0;
        $countMenungguCek = 0;
        $countBelumKumpul = 0;

        foreach ($semuaAnggota as $mhsItem) {
            $lapItem = $semuaLaporan
                ->where('mahasiswa_id', $mhsItem->id)
                ->where('kelompok_id', $mhsItem->_kelompok_id)
                ->first();

            if (!$lapItem) {
                $countBelumKumpul++;
            } elseif (is_null($lapItem->seen_by_aslab_at)) {
                $countMenungguCek++;
            } elseif ($lapItem->tahap === 'final') {
                $countFinal++;
            } else {
                $countRevisi++;
            }
        }
    @endphp

    <div class="mb-3">
        <a href="/laboran/kinerja-aslab" class="btn btn-light border btn-sm fw-semibold">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Aslab
        </a>
    </div>

    <!-- 1. PROFIL ASLAB & PILIHAN KELOMPOK YANG DIAMPU -->
    <div class="card-simprak p-3 p-md-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 pb-3 mb-3 border-bottom">
            <div class="min-w-0">
                <h5 class="fw-bold text-dark mb-1">{{ $aslabData->name ?? 'Asisten Laboratorium' }}</h5>
                <small class="text-secondary">
                    NIM: {{ $aslabData->nim_nip ?? '-' }} &bull; Mengampu {{ $kelompokList->count() }} Kelompok ({{ $jumlahMatkul }} Mata Praktikum)
                </small>
            </div>
            @if ($waClean !== '')
                <a href="https://wa.me/{{ $waClean }}" target="_blank" class="btn btn-success btn-sm fw-semibold">
                    <i class="bi bi-whatsapp me-1"></i> Hubungi Aslab
                </a>
            @endif
        </div>

        <!-- Dropdown Pilih Kelompok Ampuan Aslab -->
        <div class="mb-3">
            <label for="pilihKelompokAmpu" class="form-label small fw-semibold text-secondary mb-1">
                Pilih Kelompok Praktikum yang Diampu
            </label>
            <select id="pilihKelompokAmpu" class="form-select fw-medium">
                <option value="all">Semua Kelompok Ampuan ({{ $kelompokList->count() }} Kelompok)</option>
                @foreach ($kelompokList as $kel)
                    <option value="{{ $kel->id }}">
                        {{ $kel->praktikum->nama_praktikum ?? 'Praktikum' }} — {{ $kel->praktikum->tahun_ajaran ?? '' }} — {{ $kel->nama_kelompok }} ({{ $kel->anggota->count() }} Mahasiswa)
                    </option>
                @endforeach
            </select>
        </div>

        <!-- Ringkasan 4 Tahap Progres (2 kolom di HP, 4 kolom di Laptop) -->
        <div class="row g-2 text-center">
            <div class="col-6 col-md-3">
                <div class="p-2 p-md-3 rounded-3 bg-success-subtle h-100">
                    <div class="fw-bold fs-5 text-success" id="statFinal">{{ $countFinal }}</div>
                    <div class="fw-semibold text-success-emphasis" style="font-size: 0.78rem;">Final</div>
                    <small class="text-muted d-block" style="font-size: 0.68rem;">Tuntas disahkan</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-2 p-md-3 rounded-3 bg-danger-subtle h-100">
                    <div class="fw-bold fs-5 text-danger" id="statRevisi">{{ $countRevisi }}</div>
                    <div class="fw-semibold text-danger-emphasis" style="font-size: 0.78rem;">Revisi</div>
                    <small class="text-muted d-block" style="font-size: 0.68rem;">Sudah dicek Aslab</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-2 p-md-3 rounded-3 bg-warning-subtle h-100">
                    <div class="fw-bold fs-5 text-warning-emphasis" id="statMenungguCek">{{ $countMenungguCek }}</div>
                    <div class="fw-semibold text-warning-emphasis" style="font-size: 0.78rem;">Sudah ACC</div>
                    <small class="text-muted d-block" style="font-size: 0.68rem;">Menunggu cek Aslab</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-2 p-md-3 rounded-3 bg-light border h-100">
                    <div class="fw-bold fs-5 text-secondary" id="statBelumKumpul">{{ $countBelumKumpul }}</div>
                    <div class="fw-semibold text-secondary" style="font-size: 0.78rem;">Belum Kumpul</div>
                    <small class="text-muted d-block" style="font-size: 0.68rem;">Belum upload ACC</small>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. DAFTAR PROGRES PER MAHASISWA -->
    <div class="card-simprak p-3 p-md-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h6 class="fw-bold text-dark mb-0">Rincian Progres Mahasiswa</h6>
                <small class="text-secondary">Alur: Belum Kumpul &rarr; Sudah ACC &rarr; Revisi &rarr; Final</small>
            </div>
            <div style="width: 100%; max-width: 260px;">
                <select id="filterStatusMhs" class="form-select form-select-sm">
                    <option value="all">Tampilkan Semua Status</option>
                    <option value="Sudah ACC">Sudah ACC (Menunggu Cek Aslab)</option>
                    <option value="Revisi">Revisi (Sudah Dicek Aslab)</option>
                    <option value="Final">Final (Tuntas)</option>
                    <option value="Belum Kumpul">Belum Mengumpulkan</option>
                </select>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small" id="tabelProgresMhs" style="min-width: 540px;">
                <thead class="table-light text-secondary">
                    <tr>
                        <th>Mahasiswa</th>
                        <th>Tahap 1: Laporan ACC</th>
                        <th>Tahap 2: Pemeriksaan Aslab</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($semuaAnggota as $mhs)
                        @php
                            $lapMhs = $semuaLaporan
                                ->where('mahasiswa_id', $mhs->id)
                                ->where('kelompok_id', $mhs->_kelompok_id)
                                ->first();
                            $sudahDiperiksa = $lapMhs && !is_null($lapMhs->seen_by_aslab_at);
                            $statusKategori = !$lapMhs
                                ? 'Belum Kumpul'
                                : (!$sudahDiperiksa
                                    ? 'Sudah ACC'
                                    : ($lapMhs->tahap === 'final' ? 'Final' : 'Revisi'));
                        @endphp
                        <tr data-kelompok="{{ $mhs->_kelompok_id }}" data-status="{{ $statusKategori }}">
                            <td>
                                <div class="fw-semibold text-dark">{{ $mhs->name }}</div>
                                <div class="text-muted" style="font-size: 0.75rem;">{{ $mhs->nim_nip }}</div>
                            </td>
                            <td>
                                @if ($lapMhs)
                                    <span class="badge bg-primary-subtle text-primary">
                                        <i class="bi bi-check2 me-1"></i>Sudah ACC ({{ strtoupper($lapMhs->tahap) }})
                                    </span>
                                    <div class="text-muted mt-1" style="font-size: 0.7rem;">
                                        Upload: {{ $lapMhs->uploaded_at ? $lapMhs->uploaded_at->format('d M Y') : '-' }}
                                    </div>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary">
                                        Belum Kumpul
                                    </span>
                                    <div class="text-muted mt-1" style="font-size: 0.7rem;">Belum ada unggahan</div>
                                @endif
                            </td>
                            <td>
                                @if (!$lapMhs)
                                    <span class="text-muted" style="font-size: 0.78rem;">Menunggu Tahap 1</span>
                                @elseif (!$sudahDiperiksa)
                                    <span class="badge bg-warning-subtle text-warning-emphasis">
                                        <i class="bi bi-hourglass-split me-1"></i>Menunggu Cek Aslab
                                    </span>
                                    <div class="text-muted mt-1" style="font-size: 0.7rem;">Belum diperiksa Aslab</div>
                                @elseif ($lapMhs->tahap === 'final')
                                    <span class="badge bg-success">
                                        <i class="bi bi-patch-check-fill me-1"></i>Final
                                    </span>
                                    <div class="text-muted mt-1" style="font-size: 0.7rem;">
                                        Dicek: {{ $lapMhs->seen_by_aslab_at?->format('d M Y') }}
                                    </div>
                                @else
                                    <span class="badge bg-danger-subtle text-danger">
                                        <i class="bi bi-pencil-square me-1"></i>Revisi
                                    </span>
                                    <div class="text-muted mt-1" style="font-size: 0.7rem;">
                                        Dicek: {{ $lapMhs->seen_by_aslab_at?->format('d M Y') }}
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="text-center text-secondary py-3">
                                Belum ada data praktikan pada kelompok binaan Aslab ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <script>
        const pilihKelompokAmpu = document.getElementById('pilihKelompokAmpu');
        const filterStatusMhs = document.getElementById('filterStatusMhs');

        function updateRingkasanKelompok() {
            const kelVal = pilihKelompokAmpu.value;
            let finalCount = 0;
            let revisiCount = 0;
            let accCount = 0;
            let belumCount = 0;

            document.querySelectorAll('#tabelProgresMhs tbody tr[data-kelompok]').forEach(row => {
                const rowKel = row.getAttribute('data-kelompok');
                if (kelVal !== 'all' && rowKel !== kelVal) return;

                const status = row.getAttribute('data-status');
                if (status === 'Final') finalCount++;
                else if (status === 'Revisi') revisiCount++;
                else if (status === 'Sudah ACC') accCount++;
                else if (status === 'Belum Kumpul') belumCount++;
            });

            document.getElementById('statFinal').textContent = finalCount;
            document.getElementById('statRevisi').textContent = revisiCount;
            document.getElementById('statMenungguCek').textContent = accCount;
            document.getElementById('statBelumKumpul').textContent = belumCount;
        }

        function filterTabelKinerja() {
            const kelVal = pilihKelompokAmpu.value;
            const statusVal = filterStatusMhs.value;

            document.querySelectorAll('#tabelProgresMhs tbody tr[data-kelompok]').forEach(row => {
                const rowKel = row.getAttribute('data-kelompok');
                const rowStatus = row.getAttribute('data-status');

                const kelMatch = (kelVal === 'all' || rowKel === kelVal);
                const statusMatch = (statusVal === 'all' || rowStatus === statusVal);

                row.style.display = (kelMatch && statusMatch) ? '' : 'none';
            });
        }

        pilihKelompokAmpu.addEventListener('change', function () {
            updateRingkasanKelompok();
            filterTabelKinerja();
        });

        filterStatusMhs.addEventListener('change', filterTabelKinerja);
    </script>
@endsection