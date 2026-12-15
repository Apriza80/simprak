@extends('layouts.app')

@section('title', 'Pindah Kelompok - SIMPRAK')
@section('page-title', 'Pindah Kelompok')
@section('role-badge', 'Mahasiswa')
@section('user-initial', 'MH')

@section('sidebar-menu')
    <a href="/mahasiswa" class="nav-menu-link">
        <i class="bi bi-grid-1x2-fill"></i>
        <span>Dashboard</span>
    </a>
    <a href="/mahasiswa/praktikum" class="nav-menu-link">
        <i class="bi bi-journal-code"></i>
        <span>Praktikum Saya</span>
    </a>
    <a href="/mahasiswa/pindah" class="nav-menu-link active">
        <i class="bi bi-arrow-left-right"></i>
        <span>Pindah Kelompok</span>
    </a>
    <a href="/mahasiswa/masukan" class="nav-menu-link">
        <i class="bi bi-chat-square-text"></i>
        <span>Kritik & Saran</span>
    </a>
@endsection

@section('content')
    @php
        $mhsUser = Auth::user();
        $daftarKelompok = $kelompoks ?? ($mhsUser
            ? $mhsUser->kelompoks()->with(['praktikum.kelompoks.anggota'])->get()
            : collect());
        $daftarRiwayat = $riwayatPindah ?? ($mhsUser
            ? \App\Models\PindahKelompok::with(['praktikum', 'kelompokAsal', 'kelompokTujuan'])
                ->where('mahasiswa_id', $mhsUser->id)
                ->latest()
                ->get()
            : collect());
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

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-4 mb-4" role="alert">
            <div class="fw-medium small">{{ $errors->first() }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    <div class="row g-4">
        <!-- Form Pengajuan Pindah Kelompok -->
        <div class="col-12 col-lg-7">
            <div class="card-simprak p-3 p-md-4">
                <div class="pb-3 mb-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h5 class="fw-bold text-dark mb-1">Ajukan Pindah Kelompok</h5>
                        <div class="text-secondary small">Perubahan kelompok memerlukan persetujuan Laboran sebelum berlaku.</div>
                    </div>
                    <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2">Periode Dibuka</span>
                </div>

                <form action="{{ route('mahasiswa.pindah.ajukan') }}" method="POST">
                    @csrf
                    <input type="hidden" name="kelompok_asal_id" id="inputKelompokAsalId" value="{{ $daftarKelompok->first()?->id }}">

                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-dark">Mata Praktikum</label>
                        <select name="praktikum_id" id="selectPraktikum" class="form-select" required onchange="updateKelompokAsal()">
                            @forelse ($daftarKelompok as $kel)
                                @php
                                    $labelAsal = $kel->nama_kelompok . ($kel->jadwal ? ' (' . $kel->jadwal . ')' : '');
                                @endphp
                                <option value="{{ $kel->praktikum_id }}"
                                    data-asal-id="{{ $kel->id }}"
                                    data-asal="{{ $labelAsal }}"
                                    {{ (string) old('praktikum_id') === (string) $kel->praktikum_id ? 'selected' : '' }}>
                                    {{ $kel->praktikum->nama_praktikum ?? 'Praktikum' }}
                                </option>
                            @empty
                                <option value="" disabled selected>Belum ada praktikum terdaftar</option>
                            @endforelse
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-dark">Kelompok Saat Ini</label>
                        <input type="text" id="inputKelompokAsal" class="form-control bg-light text-secondary" value="" readonly>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-dark">Kelompok Tujuan</label>
                        <select name="kelompok_tujuan_id" id="selectKelompokTujuan" class="form-select" required>
                            <option value="" selected disabled>Pilih kelompok tujuan...</option>
                            @foreach ($daftarKelompok as $kelAsal)
                                @foreach (($kelAsal->praktikum?->kelompoks ?? collect()) as $kelTujuan)
                                    @if ($kelTujuan->id !== $kelAsal->id)
                                        @php
                                            $sisaKuota = max(0, ($kelTujuan->kuota ?? 15) - ($kelTujuan->anggota?->count() ?? 0));
                                        @endphp
                                        <option value="{{ $kelTujuan->id }}" data-praktikum="{{ $kelAsal->praktikum_id }}">
                                            {{ $kelTujuan->nama_kelompok }}@if($kelTujuan->jadwal) &bull; {{ $kelTujuan->jadwal }}@endif (Kuota tersisa: {{ $sisaKuota }})
                                        </option>
                                    @endif
                                @endforeach
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold small text-dark">Alasan Pindah</label>
                        <textarea name="alasan" rows="3" class="form-control" placeholder="Tuliskan alasan singkat (misal: bentrok jadwal kuliah pengganti atau kegiatan akademik)..." required>{{ old('alasan') }}</textarea>
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary fw-semibold px-4" {{ $daftarKelompok->isEmpty() ? 'disabled' : '' }}>
                            Kirim Pengajuan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Riwayat Pengajuan -->
        <div class="col-12 col-lg-5">
            <div class="card-simprak p-3 p-md-4">
                <div class="pb-3 mb-3 border-bottom">
                    <h6 class="fw-bold text-dark mb-1">Status Pengajuan</h6>
                    <div class="text-secondary small">Riwayat permohonan pindah kelompok kamu.</div>
                </div>

                <div class="d-flex flex-column gap-3 small">
                    @forelse ($daftarRiwayat as $item)
                        @php
                            $badgeStatus = match ($item->status) {
                                'disetujui' => ['bg-success-subtle text-success', 'Disetujui'],
                                'ditolak' => ['bg-danger-subtle text-danger', 'Ditolak'],
                                default => ['bg-warning-subtle text-warning-emphasis', 'Menunggu'],
                            };
                        @endphp
                        <div class="p-3 rounded-3 border bg-light bg-opacity-50">
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                <span class="fw-bold text-dark">{{ $item->praktikum->nama_praktikum ?? 'Praktikum' }}</span>
                                <span class="badge {{ $badgeStatus[0] }} rounded-pill flex-shrink-0">{{ $badgeStatus[1] }}</span>
                            </div>
                            <div class="text-secondary mb-1">
                                <strong class="text-dark">{{ $item->kelompokAsal->nama_kelompok ?? '-' }}</strong>
                                &rarr;
                                <strong class="text-dark">{{ $item->kelompokTujuan->nama_kelompok ?? '-' }}</strong>
                            </div>
                            @if (!empty($item->catatan_laboran))
                                <div class="text-secondary mb-1" style="font-size: 0.78rem;">
                                    Catatan Laboran: {{ $item->catatan_laboran }}
                                </div>
                            @endif
                            <div class="text-secondary">
                                {{ $item->status === 'menunggu' ? 'Diajukan' : 'Diperbarui' }}:
                                {{ $item->updated_at ? $item->updated_at->format('d M Y') : '-' }}
                            </div>
                        </div>
                    @empty
                        <div class="p-3 rounded-3 border bg-light text-secondary text-center">
                            Belum ada riwayat permohonan pindah kelompok.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <script>
        function updateKelompokAsal() {
            const select = document.getElementById('selectPraktikum');
            const selectedOption = select.options[select.selectedIndex];
            if (!selectedOption || !selectedOption.value) {
                document.getElementById('inputKelompokAsal').value = '-';
                return;
            }

            const praktikumId = selectedOption.value;
            document.getElementById('inputKelompokAsalId').value = selectedOption.getAttribute('data-asal-id') || '';
            document.getElementById('inputKelompokAsal').value = selectedOption.getAttribute('data-asal') || '-';

            const tujuanSelect = document.getElementById('selectKelompokTujuan');
            tujuanSelect.value = '';
            Array.from(tujuanSelect.options).forEach(opt => {
                if (!opt.value) return;
                const match = opt.getAttribute('data-praktikum') === praktikumId;
                opt.hidden = !match;
                opt.disabled = !match;
            });
        }

        updateKelompokAsal();
    </script>
@endsection