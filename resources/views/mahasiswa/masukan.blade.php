@extends('layouts.app')

@section('title', 'Kritik & Saran - SIMPRAK')
@section('page-title', 'Kritik & Saran')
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
    <a href="/mahasiswa/pindah" class="nav-menu-link">
        <i class="bi bi-arrow-left-right"></i>
        <span>Pindah Kelompok</span>
    </a>
    <a href="/mahasiswa/masukan" class="nav-menu-link active">
        <i class="bi bi-chat-square-text"></i>
        <span>Kritik & Saran</span>
    </a>
@endsection

@section('content')
    @php
        $mhsUser = Auth::user();
        $kelompokMhs = $mhsUser
            ? $mhsUser->kelompoks()->with(['praktikum', 'aslab'])->get()
            : collect();
        $daftarRiwayat = $riwayatMasukan ?? ($mhsUser
            ? \App\Models\KritikSaran::with('praktikum')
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
        <!-- Form Kritik & Saran -->
        <div class="col-12 col-lg-7">
            <div class="card-simprak p-3 p-md-4">
                <div class="pb-3 mb-4 border-bottom">
                    <h5 class="fw-bold text-dark mb-1">Kirim Kritik & Saran</h5>
                    <div class="text-secondary small">Sampaikan evaluasi pendampingan Aslab, kondisi fasilitas lab, atau pengembangan SIMPRAK.</div>
                </div>

                <form action="{{ route('mahasiswa.masukan.kirim') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <!-- Baris 1: Kategori & Target Dinamis -->
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold small text-dark">Kategori Masukan</label>
                            <select name="kategori" id="selectKategori" class="form-select" required onchange="handleKategoriChange()">
                                <option value="aslab" {{ old('kategori', 'aslab') === 'aslab' ? 'selected' : '' }}>Pendampingan Aslab</option>
                                <option value="lab" {{ old('kategori') === 'lab' ? 'selected' : '' }}>Fasilitas & Alat Lab</option>
                                <option value="sistem" {{ old('kategori') === 'sistem' ? 'selected' : '' }}>Aplikasi SIMPRAK</option>
                                <option value="lainnya" {{ old('kategori') === 'lainnya' ? 'selected' : '' }}>Lainnya</option>
                            </select>
                        </div>

                        <!-- Pilihan 1: Muncul jika Kategori = Pendampingan Aslab -->
                        <div class="col-12 col-md-6" id="fieldAslab">
                            <label class="form-label fw-semibold small text-dark">Mata Praktikum & Aslab</label>
                            <select name="praktikum_id" class="form-select">
                                @forelse ($kelompokMhs as $kel)
                                    <option value="{{ $kel->praktikum_id }}" {{ (string) old('praktikum_id') === (string) $kel->praktikum_id ? 'selected' : '' }}>
                                        {{ $kel->praktikum->nama_praktikum ?? 'Praktikum' }} &bull; {{ $kel->aslab->name ?? 'Aslab' }}
                                    </option>
                                @empty
                                    <option value="">Belum ada praktikum terdaftar</option>
                                @endforelse
                            </select>
                        </div>

                        <!-- Pilihan 2: Muncul jika Kategori = Fasilitas & Alat Lab (6 Lab) -->
                        <div class="col-12 col-md-6 d-none" id="fieldLab">
                            <label class="form-label fw-semibold small text-dark">Pilih Laboratorium</label>
                            <select name="nama_lab" class="form-select">
                                <option value="Lab Algoritma dan Pemrograman" {{ old('nama_lab') === 'Lab Algoritma dan Pemrograman' ? 'selected' : '' }}>Lab Algoritma dan Pemrograman</option>
                                <option value="Lab Sistem Komputer dan Komunikasi Data" {{ old('nama_lab') === 'Lab Sistem Komputer dan Komunikasi Data' ? 'selected' : '' }}>Lab Sistem Komputer dan Komunikasi Data</option>
                                <option value="Lab Game dan Multimedia" {{ old('nama_lab') === 'Lab Game dan Multimedia' ? 'selected' : '' }}>Lab Game dan Multimedia</option>
                                <option value="Lab Sistem Cerdas" {{ old('nama_lab') === 'Lab Sistem Cerdas' ? 'selected' : '' }}>Lab Sistem Cerdas</option>
                                <option value="Lab Rekayasa Perangkat Lunak" {{ old('nama_lab') === 'Lab Rekayasa Perangkat Lunak' ? 'selected' : '' }}>Lab Rekayasa Perangkat Lunak</option>
                                <option value="Lab RBC" {{ old('nama_lab') === 'Lab RBC' ? 'selected' : '' }}>Lab RBC</option>
                            </select>
                        </div>

                        <!-- Pilihan 3: Muncul jika Kategori = Lainnya -->
                        <div class="col-12 col-md-6 d-none" id="fieldLainnya">
                            <label class="form-label fw-semibold small text-dark">Topik / Tujuan Masukan</label>
                            <input type="text" name="topik_lainnya" value="{{ old('topik_lainnya') }}" class="form-control" placeholder="Contoh: Jadwal praktikum, administrasi, dll.">
                        </div>
                    </div>

                    <!-- Penilaian Pelayanan -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-dark d-block">Penilaian Pelayanan</label>
                        <div class="row g-2">
                            @foreach ([
                                5 => ['angka' => '5', 'ket' => 'Sangat Baik'],
                                4 => ['angka' => '4', 'ket' => 'Baik'],
                                3 => ['angka' => '3', 'ket' => 'Cukup'],
                                2 => ['angka' => '2', 'ket' => 'Kurang'],
                                1 => ['angka' => '1', 'ket' => 'Sangat Kurang'],
                            ] as $nilai => $item)
                                <div class="col-6 col-sm">
                                    <input type="radio" class="btn-check" name="rating" id="rating{{ $nilai }}" value="{{ $nilai }}" {{ (int) old('rating', 5) === $nilai ? 'checked' : '' }}>
                                    <label class="btn btn-outline-primary w-100 py-2 px-2 d-flex flex-column align-items-center justify-content-center rounded-3" for="rating{{ $nilai }}">
                                        <span class="fw-bold small"><i class="bi bi-star-fill text-warning me-1"></i>{{ $item['angka'] }}</span>
                                        <span style="font-size: 0.72rem;">{{ $item['ket'] }}</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- Pesan Kritik & Saran -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-dark">Pesan Kritik & Saran</label>
                        <textarea name="pesan" rows="4" class="form-control" placeholder="Tuliskan masukan atau kendala yang dialami secara jelas dan membangun..." required>{{ old('pesan') }}</textarea>
                    </div>

                    <!-- Upload Foto Bukti / Lampiran -->
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-semibold small text-dark mb-0">Lampiran Foto <span class="text-secondary fw-normal">(Opsional)</span></label>
                            <span class="text-secondary" style="font-size: 0.75rem;">JPG, PNG, WEBP &bull; Maks. 5 MB</span>
                        </div>
                        <div class="p-3 rounded-3 border bg-light bg-opacity-50">
                            <input type="file" name="foto_bukti" id="inputFotoBukti" class="form-control form-control-sm" accept="image/*" onchange="previewFoto(event)">

                            <!-- Preview Foto -->
                            <div id="previewWrapper" class="d-none mt-3 pt-3 border-top">
                                <div class="d-flex align-items-center justify-content-between gap-3">
                                    <div class="d-flex align-items-center gap-3 min-w-0">
                                        <img id="previewImage" src="#" alt="Pratinjau Foto" class="rounded-3 border object-fit-cover flex-shrink-0" style="width: 64px; height: 64px;">
                                        <div class="small min-w-0">
                                            <div id="previewFileName" class="fw-semibold text-dark text-truncate"></div>
                                            <div class="text-secondary" style="font-size: 0.75rem;">Siap dilampirkan</div>
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-light border btn-sm text-danger fw-semibold flex-shrink-0" onclick="hapusFoto()">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Opsi Anonim -->
                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" name="anonim" value="1" id="checkAnonim" {{ old('anonim', '1') ? 'checked' : '' }}>
                        <label class="form-check-label small text-secondary" for="checkAnonim">
                            Kirim sebagai anonim (identitas nama dan NIM tidak ditampilkan)
                        </label>
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary fw-semibold px-4 py-2">
                            <i class="bi bi-send me-1"></i> Kirim Masukan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Riwayat Masukan Terkirim -->
        <div class="col-12 col-lg-5">
            <div class="card-simprak p-3 p-md-4">
                <div class="pb-3 mb-3 border-bottom d-flex justify-content-between align-items-center gap-2">
                    <div>
                        <h6 class="fw-bold text-dark mb-1">Riwayat Masukan</h6>
                        <div class="text-secondary small">Masukan yang pernah kamu kirim.</div>
                    </div>
                    <span class="badge bg-light text-secondary border rounded-pill flex-shrink-0">{{ $daftarRiwayat->count() }} Terkirim</span>
                </div>

                <div class="d-flex flex-column gap-3 small">
                    @forelse ($daftarRiwayat as $item)
                        @php
                            $katLabel = match ($item->kategori) {
                                'aslab' => 'Pendampingan Aslab',
                                'lab' => 'Fasilitas & Alat Lab',
                                'sistem' => 'Aplikasi SIMPRAK',
                                default => 'Lainnya',
                            };
                            $badgeKat = match ($item->kategori) {
                                'aslab' => 'bg-primary-subtle text-primary',
                                'lab' => 'bg-info-subtle text-info-emphasis',
                                default => 'bg-secondary-subtle text-secondary',
                            };
                            $judulTarget = $item->praktikum->nama_praktikum
                                ?? ($item->nama_lab ?: ($item->topik_lainnya ?: $katLabel));
                            $statusBadge = match ($item->status) {
                                'selesai' => ['bg-success-subtle text-success', 'Selesai'],
                                'ditinjau' => ['bg-primary-subtle text-primary', 'Ditinjau'],
                                default => ['bg-success-subtle text-success', 'Diterima'],
                            };
                        @endphp
                        <div class="p-3 rounded-3 border bg-light bg-opacity-50">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div class="min-w-0">
                                    <span class="badge {{ $badgeKat }} rounded-pill mb-1">{{ $katLabel }}</span>
                                    <div class="fw-bold text-dark">{{ $judulTarget }}</div>
                                </div>
                                <span class="badge {{ $statusBadge[0] }} rounded-pill flex-shrink-0">{{ $statusBadge[1] }}</span>
                            </div>
                            <p class="text-secondary mb-2">{{ $item->pesan }}</p>
                            @if (!empty($item->catatan_laboran))
                                <div class="p-2 rounded-2 bg-success-subtle text-success-emphasis mb-2" style="font-size: 0.78rem;">
                                    <strong>Tindak Lanjut:</strong> {{ $item->catatan_laboran }}
                                </div>
                            @endif
                            <div class="d-flex justify-content-between align-items-center pt-2 border-top text-secondary" style="font-size: 0.78rem;">
                                <span>
                                    @if ($item->foto_bukti)
                                        <a href="{{ asset('storage/' . $item->foto_bukti) }}" target="_blank" class="text-decoration-none text-primary">
                                            <i class="bi bi-image me-1"></i>1 Foto
                                        </a> &bull;
                                    @elseif ($item->rating)
                                        <i class="bi bi-star-fill text-warning me-1"></i>{{ $item->rating }}/5 &bull;
                                    @endif
                                    {{ $item->is_anonim ? 'Anonim' : 'Identitas Tampil' }}
                                </span>
                                <span>{{ $item->created_at ? $item->created_at->format('d M Y') : '-' }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="p-3 rounded-3 border bg-light text-secondary text-center">
                            Belum ada kritik & saran yang pernah kamu kirim.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <script>
        function handleKategoriChange() {
            const kategori = document.getElementById('selectKategori').value;
            const fieldAslab = document.getElementById('fieldAslab');
            const fieldLab = document.getElementById('fieldLab');
            const fieldLainnya = document.getElementById('fieldLainnya');

            fieldAslab.classList.add('d-none');
            fieldLab.classList.add('d-none');
            fieldLainnya.classList.add('d-none');

            if (kategori === 'aslab') {
                fieldAslab.classList.remove('d-none');
            } else if (kategori === 'lab') {
                fieldLab.classList.remove('d-none');
            } else if (kategori === 'lainnya') {
                fieldLainnya.classList.remove('d-none');
            }
        }

        function previewFoto(event) {
            const input = event.target;
            const wrapper = document.getElementById('previewWrapper');
            const img = document.getElementById('previewImage');
            const fileName = document.getElementById('previewFileName');

            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    img.src = e.target.result;
                    fileName.textContent = input.files[0].name;
                    wrapper.classList.remove('d-none');
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        function hapusFoto() {
            const input = document.getElementById('inputFotoBukti');
            const wrapper = document.getElementById('previewWrapper');
            input.value = '';
            wrapper.classList.add('d-none');
        }

        handleKategoriChange();
    </script>
@endsection