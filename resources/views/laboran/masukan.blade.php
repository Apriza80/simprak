@extends('layouts.app')

@section('title', 'Kritik & Saran - SIMPRAK')
@section('page-title', 'Kritik & Saran')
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
    <a href="/laboran/kinerja-aslab" class="nav-menu-link">
        <i class="bi bi-bar-chart-line"></i>
        <span>Kinerja Aslab</span>
    </a>
    <a href="/laboran/pindah" class="nav-menu-link">
        <i class="bi bi-arrow-left-right"></i>
        <span>Pindah Kelompok</span>
    </a>
    <a href="/laboran/masukan" class="nav-menu-link active">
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
        $daftarMasukan = $masukanList ?? \App\Models\KritikSaran::with(['mahasiswa', 'praktikum'])->latest()->get();
        $belumDitindaklanjuti = $daftarMasukan->where('status', '!=', 'selesai')->count();
    @endphp

    @if (session('success'))
        <div class="alert alert-success py-2 px-3 small rounded-3 d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-check-circle-fill"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- Header Ringkas -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h6 class="fw-bold text-dark mb-0">Kritik & Saran Praktikan</h6>
        <span class="badge bg-info-subtle text-info-emphasis px-3 py-2 rounded-pill">{{ $belumDitindaklanjuti }} Belum Ditindaklanjuti</span>
    </div>

    <!-- Filter Kategori & Status -->
    <div class="card-simprak p-3 mb-4">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-md-6">
                <label for="filterKategoriMasukan" class="form-label small fw-semibold text-secondary mb-1">Filter Kategori</label>
                <select id="filterKategoriMasukan" class="form-select form-select-sm">
                    <option value="all">Semua Kategori</option>
                    <option value="Fasilitas Lab">Fasilitas Lab</option>
                    <option value="Asistensi">Asistensi & Aslab</option>
                    <option value="Jadwal & Sistem">Jadwal & Sistem</option>
                </select>
            </div>
            <div class="col-12 col-md-6">
                <label for="filterStatusMasukan" class="form-label small fw-semibold text-secondary mb-1">Status Tindak Lanjut</label>
                <select id="filterStatusMasukan" class="form-select form-select-sm">
                    <option value="all">Semua Status</option>
                    <option value="Baru">Belum Ditindaklanjuti</option>
                    <option value="Selesai">Sudah Ditindaklanjuti</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Daftar Kartu Kritik & Saran -->
    <div class="row g-3" id="daftarMasukanWrapper">
        @forelse ($daftarMasukan as $m)
            @php
                $kategoriLabel = match ($m->kategori) {
                    'lab' => 'Fasilitas Lab',
                    'aslab' => 'Asistensi',
                    'sistem' => 'Jadwal & Sistem',
                    default => ucfirst($m->kategori ?? 'Fasilitas Lab'),
                };
                $badgeKatClass = match ($m->kategori) {
                    'lab' => 'bg-primary-subtle text-primary',
                    'aslab' => 'bg-warning-subtle text-warning-emphasis',
                    default => 'bg-info-subtle text-info-emphasis',
                };
                $isSelesai = ($m->status === 'selesai');
                $statusFilterVal = $isSelesai ? 'Selesai' : 'Baru';
                $pengirim = $m->is_anonim ? 'Anonim' : ($m->mahasiswa->name ?? 'Mahasiswa');
                $konteks = $m->nama_lab ?: ($m->praktikum->nama_praktikum ?? ($m->topik_lainnya ?: 'Umum'));
            @endphp
            <div class="col-12 col-lg-6 masukan-item" data-kategori="{{ $kategoriLabel }}" data-status="{{ $statusFilterVal }}">
                <div class="card-simprak p-3 h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                            <span class="badge {{ $badgeKatClass }}">{{ $kategoriLabel }}</span>
                            <small class="text-muted">{{ $m->created_at ? $m->created_at->format('d M Y') : '-' }}</small>
                        </div>

                        <p class="small text-dark mt-2 mb-3">
                            "{{ $m->pesan }}"
                        </p>

                        @if ($m->foto_bukti)
                            <div class="mb-3">
                                <button type="button" class="btn btn-light border btn-sm text-primary fw-semibold"
                                    data-bs-toggle="modal" data-bs-target="#modalFotoBukti"
                                    data-foto="{{ asset('storage/' . $m->foto_bukti) }}"
                                    data-caption="Lampiran foto dari pelapor ({{ $m->created_at ? $m->created_at->format('d M Y') : '' }})">
                                    <i class="bi bi-image me-1"></i> Foto Pelapor
                                </button>
                            </div>
                        @endif

                        @if ($isSelesai || !empty($m->catatan_laboran))
                            <div class="p-2 px-3 rounded-3 bg-success-subtle small mb-3">
                                <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                    <span class="fw-semibold text-success-emphasis" style="font-size: 0.72rem;">
                                        <i class="bi bi-reply-fill me-1"></i>Tindak Lanjut Laboran:
                                    </span>
                                    @if (!empty($m->foto_laboran))
                                        <button type="button" class="btn btn-success btn-sm py-0 px-2" style="font-size: 0.72rem;"
                                            data-bs-toggle="modal" data-bs-target="#modalFotoBukti"
                                            data-foto="{{ asset('storage/' . $m->foto_laboran) }}"
                                            data-caption="Foto bukti tindak lanjut dari Laboran">
                                            <i class="bi bi-image me-1"></i> Foto Bukti
                                        </button>
                                    @endif
                                </div>
                                <div class="text-dark">{{ $m->catatan_laboran ?: 'Masukan telah ditindaklanjuti oleh Laboran.' }}</div>
                            </div>
                        @endif
                    </div>

                    <div class="pt-2 border-top">
                        <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                            <small class="text-muted">
                                <i class="bi {{ $m->is_anonim ? 'bi-incognito' : 'bi-person' }} me-1"></i>{{ $pengirim }} &bull; {{ $konteks }}
                            </small>
                            @if ($isSelesai)
                                <span class="badge bg-success-subtle text-success py-1 px-2">
                                    <i class="bi bi-check2-all me-1"></i> Selesai
                                </span>
                            @else
                                <span class="badge bg-warning-subtle text-warning-emphasis">Baru</span>
                            @endif
                        </div>

                        @unless ($isSelesai)
                            <form action="{{ route('laboran.masukan.status', $m->id) }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <input type="hidden" name="status" value="selesai">
                                <div class="input-group input-group-sm">
                                    <input type="text" name="catatan_laboran" class="form-control" placeholder="Tulis catatan tindak lanjut..." required>
                                    <label class="btn btn-light border text-secondary mb-0" title="Upload Foto Bukti (Opsional)">
                                        <i class="bi bi-camera"></i>
                                        <input type="file" name="foto_laboran" accept="image/*" class="d-none" onchange="tampilkanNamaFile(this)">
                                    </label>
                                    <button type="submit" class="btn btn-success fw-semibold px-3">
                                        <i class="bi bi-send"></i>
                                    </button>
                                </div>
                                <small class="text-primary nama-file-preview d-none mt-1" style="font-size: 0.72rem;"></small>
                            </form>
                        @endunless
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card-simprak p-4 text-center text-secondary small">
                    Belum ada kritik & saran yang masuk.
                </div>
            </div>
        @endforelse
    </div>

    <!-- Modal Pratinjau Foto (Bisa untuk Foto Pelapor maupun Foto Bukti Laboran) -->
    <div class="modal fade" id="modalFotoBukti" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header border-bottom py-2 px-3">
                    <h6 class="modal-title fw-bold small mb-0" id="captionFotoBukti">Foto Lampiran</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-2 text-center bg-light">
                    <img id="imgFotoBukti" src="" alt="Foto Bukti" class="img-fluid rounded-3">
                </div>
            </div>
        </div>
    </div>

    <script>
        const filterKat = document.getElementById('filterKategoriMasukan');
        const filterStat = document.getElementById('filterStatusMasukan');

        function filterMasukan() {
            const k = filterKat.value;
            const s = filterStat.value;

            document.querySelectorAll('.masukan-item').forEach(item => {
                const matchK = (k === 'all' || item.getAttribute('data-kategori') === k);
                const matchS = (s === 'all' || item.getAttribute('data-status') === s);
                item.style.display = (matchK && matchS) ? '' : 'none';
            });
        }

        filterKat.addEventListener('change', filterMasukan);
        filterStat.addEventListener('change', filterMasukan);

        const modalFoto = document.getElementById('modalFotoBukti');
        modalFoto.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            document.getElementById('imgFotoBukti').src = button.getAttribute('data-foto');
            document.getElementById('captionFotoBukti').textContent = button.getAttribute('data-caption');
        });

        function tampilkanNamaFile(input) {
            const preview = input.closest('form').querySelector('.nama-file-preview');
            if (input.files && input.files[0]) {
                preview.textContent = 'Foto dipilih: ' + input.files[0].name;
                preview.classList.remove('d-none');
            }
        }
    </script>
@endsection