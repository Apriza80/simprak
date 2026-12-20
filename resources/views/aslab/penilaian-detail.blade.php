@extends('layouts.app')

@php
    $tahapQuery = request('tahap', 'Revisi');
    $sesiQuery = request('sesi', 'Sesi 1 (Modul 1–3)');
    $laporanIdQuery = request('laporan_id');
    $mahasiswaIdQuery = request('mahasiswa_id');

    $lapAktif = $laporan ?? \App\Models\PengumpulanLaporan::with([
        'mahasiswa',
        'kelompok',
        'sesiPraktikum.praktikum',
        'komentars.aslab',
    ])
        ->when($laporanIdQuery, fn ($q) => $q->where('id', $laporanIdQuery))
        ->when(!$laporanIdQuery && $mahasiswaIdQuery, fn ($q) => $q->where('mahasiswa_id', $mahasiswaIdQuery))
        ->latest('uploaded_at')
        ->first();

    $mhsModel = $lapAktif?->mahasiswa
        ?? ($mahasiswaIdQuery ? \App\Models\User::find($mahasiswaIdQuery) : null);

    $kelompokModel = $lapAktif?->kelompok
        ?? ($mhsModel ? $mhsModel->kelompoks()->first() : null);

    $sesiModel = $sesi ?? $lapAktif?->sesiPraktikum;

    $namaMhs = $mhsModel->name ?? 'Mahasiswa';
    $nimMhs = $mhsModel->nim_nip ?? '-';
    $namaKelompok = $kelompokModel->nama_kelompok ?? 'Kelompok';
    $judulSesi = $sesiModel?->judul_sesi ?? $sesiQuery;

    $tahapRaw = strtolower((string) ($lapAktif->tahap ?? $tahapQuery));
    $tahapLabel = match ($tahapRaw) {
        'acc', 'acc awal' => 'ACC',
        'final' => 'Final',
        default => 'Revisi',
    };

    $deadlineObj = match ($tahapRaw) {
        'acc', 'acc awal' => $sesiModel?->acc_deadline,
        'final' => $sesiModel?->final_deadline,
        default => $sesiModel?->revisi_deadline,
    };
    $deadlineText = $deadlineObj ? $deadlineObj->format('d M Y, H.i') . ' WIB' : '-';

    $rawFilePath = $lapAktif?->path_file ?? $lapAktif?->file_path ?? null;
    $sudahKumpul = (bool) ($lapAktif && !empty($rawFilePath));
    $namaFile = $lapAktif?->nama_file
        ?: ($lapAktif?->file_name_original ?: ($rawFilePath ? basename($rawFilePath) : null));
    $extFile = strtolower(pathinfo((string) $namaFile, PATHINFO_EXTENSION));
    $urlFile = $rawFilePath ? asset('storage/' . ltrim($rawFilePath, '/')) : '#';

    $uploadAtText = $lapAktif?->uploaded_at ? $lapAktif->uploaded_at->format('d M Y, H.i') . ' WIB' : null;
    $seenAtText = $lapAktif?->seen_by_aslab_at ? $lapAktif->seen_by_aslab_at->format('d M Y, H.i') . ' WIB' : null;

    $deadlineLewat = $deadlineObj ? now()->greaterThan($deadlineObj) : false;
    $unlockedByAslab = (bool) ($lapAktif?->is_upload_unlocked ?? false);
    $terkunci = (bool) ((($sesiModel && !($sesiModel->is_open ?? true)) || $deadlineLewat) && !$unlockedByAslab);

    $daftarKomentar = $lapAktif?->komentars ?? collect();
@endphp

@section('title', 'Detail Progres Mahasiswa - SIMPRAK')
@section('page-title', 'Detail Progres Mahasiswa')
@section('role-badge', 'Aslab')
@section('user-initial', 'AL')

@section('sidebar-menu')
    @include('aslab.partials.sidebar')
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

    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-4">
        <div class="min-w-0">
            <h5 class="fw-bold text-dark mb-1 text-truncate">{{ $namaMhs }}</h5>
            <div class="text-secondary small">{{ $nimMhs }} &bull; {{ $namaKelompok }} &bull; {{ $judulSesi }}</div>
        </div>
        <a href="{{ route('aslab.penilaian', ['tahap' => $tahapLabel, 'sesi_id' => $sesiModel?->id]) }}"
           class="btn btn-light border btn-sm fw-semibold px-3 align-self-start align-self-sm-auto flex-shrink-0">
            &larr; Kembali ke Daftar Kelompok
        </a>
    </div>

    <div class="card-simprak p-3 p-md-4 mb-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 pb-3 mb-3 border-bottom">
            <div>
                <h6 class="fw-bold text-dark mb-1">Tahap {{ $tahapLabel }}</h6>
                <div class="text-secondary small">Deadline: <strong>{{ $deadlineText }}</strong></div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                @if ($sudahKumpul)
                    <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2">Sudah Mengumpulkan</span>
                @else
                    <span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-2">Belum Mengumpulkan</span>
                @endif

                @if ($lapAktif && \Illuminate\Support\Facades\Route::has('aslab.penilaian.status'))
                    <form action="{{ route('aslab.penilaian.status') }}" method="POST" class="d-flex align-items-center gap-1 m-0">
                        @csrf
                        <input type="hidden" name="laporan_id" value="{{ $lapAktif->id }}">
                        <select name="tahap" class="form-select form-select-sm" style="width: auto;">
                            <option value="acc" {{ $tahapRaw === 'acc' ? 'selected' : '' }}>ACC</option>
                            <option value="revisi" {{ $tahapRaw === 'revisi' ? 'selected' : '' }}>Revisi</option>
                            <option value="final" {{ $tahapRaw === 'final' ? 'selected' : '' }}>Final</option>
                        </select>
                        <button type="submit" class="btn btn-primary btn-sm fw-semibold">Update Status</button>
                    </form>
                @endif
            </div>
        </div>

        @if ($sudahKumpul)
            <div class="p-3 rounded-3 border bg-light bg-opacity-50 mb-4 small">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                    <span class="fw-bold text-dark text-break">File: <code>{{ $namaFile }}</code></span>
                    <div class="d-flex gap-3 flex-shrink-0">
                        <button type="button" onclick="bukaViewerLaporan()" class="btn btn-link p-0 text-decoration-none fw-semibold small">Lihat</button>
                        <a href="{{ $urlFile }}" download="{{ $namaFile }}" class="text-decoration-none fw-semibold text-secondary">Unduh</a>
                    </div>
                </div>
                <div class="text-secondary">
                    Diupload: <strong>{{ $uploadAtText ?? '-' }}</strong>
                    &bull; Dilihat Aslab:
                    @if ($seenAtText)
                        <strong id="teksDilihatAslab">{{ $seenAtText }}</strong>
                    @else
                        <strong id="teksDilihatAslab" class="text-muted">Belum dilihat</strong>
                    @endif
                </div>
            </div>

            <!-- Panel Viewer Laporan & Komentar Langsung -->
            <div id="panelViewerKomentar" class="rounded-3 border overflow-hidden bg-white">
                <div class="px-3 py-2 bg-dark text-white d-flex flex-wrap justify-content-between align-items-center gap-2 small">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <span class="badge bg-primary rounded-2 flex-shrink-0 text-uppercase">{{ $extFile ?: 'FILE' }}</span>
                        <span class="fw-semibold text-truncate">{{ $namaFile }}</span>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                        <button type="button" onclick="aktifkanModeSorot()" class="btn btn-primary btn-sm py-1 px-2 fw-semibold">
                            <i class="bi bi-highlighter me-1"></i> Sorot Area Komentar
                        </button>
                    </div>
                </div>

                <div class="row g-0">
                    <!-- Area Dokumen / Diagram Kiri -->
                    <div class="col-12 col-lg-8 p-3 p-md-4 bg-light border-end">
                        @if ($extFile === 'pdf')
                            <iframe src="{{ $urlFile }}#toolbar=1" class="w-100 rounded-2 border bg-white" style="height: 520px;" title="Pratinjau PDF"></iframe>
                        @elseif (in_array($extFile, ['png', 'jpg', 'jpeg', 'webp', 'gif']))
                            <div class="text-center bg-white p-3 rounded-2 border">
                                <img src="{{ $urlFile }}" alt="{{ $namaFile }}" class="img-fluid rounded-2" style="max-height: 520px;">
                            </div>
                        @elseif ($extFile === 'drawio')
                            @php
                                $drawioConfig = urlencode(json_encode([
                                    'highlight' => '#2563eb',
                                    'nav' => true,
                                    'resize' => true,
                                    'toolbar' => 'zoom layers',
                                    'url' => $urlFile,
                                ]));
                            @endphp
                            <div class="bg-white rounded-2 border overflow-hidden">
                                <iframe src="https://viewer.diagrams.net/?embed=1&proto=json&chrome=sketch&configure=1&ui=min&libraries=0&json={{ $drawioConfig }}"
                                        class="w-100 border-0"
                                        style="height: 500px;"
                                        title="Pratinjau Flowchart Draw.io"></iframe>
                                <div class="p-2 px-3 bg-light border-top small d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <span class="text-secondary">Jika diagram tidak tampil (mis. jaringan lokal/offline), unduh file <code>.drawio</code> untuk dibuka di Draw.io.</span>
                                    <a href="{{ $urlFile }}" download="{{ $namaFile }}" class="btn btn-outline-secondary btn-sm py-1 px-2">Unduh .drawio</a>
                                </div>
                            </div>
                        @else
                            <div class="mx-auto bg-white border shadow-sm p-3 p-sm-4 rounded-2" style="max-width: 560px; min-height: 320px;">
                                <div class="text-center mb-3">
                                    <div class="fw-bold text-dark small">PRATINJAU RINGKAS DOKUMEN</div>
                                    <div class="text-secondary small">Format <code>.{{ $extFile ?: 'file' }}</code> tidak mendukung render langsung di browser.</div>
                                </div>
                                <div id="areaSorotanDokumen"
                                     onclick="pilihAreaKomentar('Bagian Utama Dokumen')"
                                     class="p-2 rounded-2 mb-3"
                                     style="cursor: pointer; background-color: rgba(250, 204, 21, 0.35); border: 1px dashed #eab308;">
                                    <div class="fw-bold text-dark small mb-1">Catatan Sorotan Cepat</div>
                                    <p class="text-dark mb-0 small">Klik blok ini untuk menandai bagian laporan yang perlu diperbaiki, lalu unduh file untuk memeriksa isi lengkapnya.</p>
                                </div>
                                <div class="text-center">
                                    <a href="{{ $urlFile }}" download="{{ $namaFile }}" class="btn btn-outline-primary btn-sm fw-semibold">
                                        <i class="bi bi-download me-1"></i> Unduh {{ $namaFile }}
                                    </a>
                                </div>
                            </div>
                        @endif
                    </div>

                    <!-- Panel Komentar di Samping Dokumen -->
                    <div class="col-12 col-lg-4 p-3 d-flex flex-column justify-content-between bg-white">
                        <div>
                            <div class="fw-bold text-dark small pb-2 mb-3 border-bottom">
                                Komentar Laporan ({{ $daftarKomentar->count() }})
                            </div>

                            <div id="daftarBalonKomentar" class="d-flex flex-column gap-2 mb-3 small">
                                @forelse ($daftarKomentar as $komen)
                                    <div class="p-2 px-3 rounded-3 border bg-warning-subtle bg-opacity-25">
                                        @if ($komen->bagian_dokumen)
                                            <div class="fw-bold text-dark" style="font-size: 0.76rem;">{{ $komen->bagian_dokumen }}</div>
                                        @endif
                                        <div class="text-dark mt-1 text-break">{{ $komen->isi_komentar }}</div>
                                        <div class="text-secondary mt-1" style="font-size: 0.7rem;">
                                            {{ $komen->aslab->name ?? 'Aslab' }} &bull;
                                            {{ $komen->created_at ? $komen->created_at->format('d M Y, H.i') . ' WIB' : '-' }}
                                        </div>
                                    </div>
                                @empty
                                    <div id="kosongKomentar" class="text-secondary small">
                                        Pilih bagian/halaman dokumen lalu tulis komentar pada bagian yang perlu dibenarkan.
                                    </div>
                                @endforelse
                            </div>
                        </div>

                        <form action="{{ route('aslab.penilaian.komentar') }}" method="POST" onsubmit="return validasiKomentar(event)" class="p-3 rounded-3 border shadow-sm bg-white">
                            @csrf
                            <input type="hidden" name="laporan_id" value="{{ $lapAktif->id }}">

                            <div class="d-flex align-items-center gap-2 mb-2">
                                <span class="badge bg-primary-subtle text-primary rounded-circle d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0" style="width: 26px; height: 26px; font-size: 0.72rem;">AL</span>
                                <span class="fw-semibold text-dark small">{{ Auth::user()->name ?? 'Aslab Pemeriksa' }}</span>
                            </div>

                            <input type="text" id="inputBagianSorotan" name="bagian_komentar"
                                   class="form-control form-control-sm mb-2"
                                   value="{{ old('bagian_komentar', 'Halaman / Bagian Dokumen') }}"
                                   placeholder="Bagian yang dikomentari (mis. Halaman 5 / Flowchart)">

                            <textarea id="inputTeksKomentar" name="komentar_aslab" rows="2"
                                      class="form-control form-control-sm mb-2"
                                      placeholder="Beri komentar bagian yang salah...">{{ old('komentar_aslab') }}</textarea>

                            <div class="text-secondary mb-2" style="font-size: 0.72rem;">
                                Mahasiswa dapat melihat komentar ini pada laporannya.
                            </div>

                            <div class="d-flex justify-content-end gap-2">
                                <button type="button" onclick="resetKomentarInput()" class="btn btn-light border btn-sm py-1 px-2 fw-semibold">Batal</button>
                                <button type="submit" class="btn btn-primary btn-sm py-1 px-3 fw-semibold">Komentar</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @else
            <div class="p-3 rounded-3 border bg-light bg-opacity-50 mb-4 small text-secondary">
                Mahasiswa belum mengunggah file pada tahap {{ $tahapLabel }}.
            </div>
        @endif

        @if ($terkunci && $sesiModel)
            <div class="p-3 rounded-3 border bg-danger-subtle bg-opacity-25 small d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4">
                <span class="text-danger fw-semibold">Akses upload ditutup/berakhir.</span>
                <form action="{{ route('aslab.penilaian.buka-akses') }}" method="POST" class="m-0">
                    @csrf
                    <input type="hidden" name="sesi_praktikum_id" value="{{ $sesiModel->id }}">
                    @if ($kelompokModel)
                        <input type="hidden" name="kelompok_id" value="{{ $kelompokModel->id }}">
                    @endif
                    <button type="submit" class="btn btn-outline-primary btn-sm fw-semibold flex-shrink-0">
                        <i class="bi bi-unlock me-1"></i> Buka Akses Upload
                    </button>
                </form>
            </div>
        @endif
    </div>

    <script>
        function catatWaktuDilihatJikaKosong() {
            const el = document.getElementById('teksDilihatAslab');
            if (el && el.textContent.trim() === 'Belum dilihat') {
                const now = new Date();
                const tgl = now.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
                const jam = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }).replace(':', '.');
                el.textContent = tgl + ', ' + jam + ' WIB';
                el.classList.remove('text-muted');
            }
        }

        function bukaViewerLaporan() {
            catatWaktuDilihatJikaKosong();
            const viewer = document.getElementById('panelViewerKomentar');
            if (viewer) {
                viewer.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        function aktifkanModeSorot() {
            catatWaktuDilihatJikaKosong();
            const inputKomen = document.getElementById('inputTeksKomentar');
            if (inputKomen) {
                inputKomen.focus();
            }
        }

        function pilihAreaKomentar(namaBagian) {
            catatWaktuDilihatJikaKosong();
            const bagianInput = document.getElementById('inputBagianSorotan');
            const komenInput = document.getElementById('inputTeksKomentar');
            if (bagianInput) bagianInput.value = namaBagian;
            if (komenInput) komenInput.focus();
        }

        function resetKomentarInput() {
            const komenInput = document.getElementById('inputTeksKomentar');
            if (komenInput) komenInput.value = '';
        }

        function validasiKomentar(event) {
            const teksEl = document.getElementById('inputTeksKomentar');
            const teks = teksEl ? teksEl.value.trim() : '';

            if (!teks) {
                event.preventDefault();
                alert('Tuliskan komentar terlebih dahulu.');
                return false;
            }

            catatWaktuDilihatJikaKosong();
            return true;
        }
    </script>
@endsection