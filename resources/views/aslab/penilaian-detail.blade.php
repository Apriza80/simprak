@extends('layouts.app')

@section('title', 'Detail Penilaian Laporan - SIMPRAK')
@section('page-title', 'Detail Penilaian Laporan')
@section('role-badge', 'Aslab')
@section('user-initial', 'AL')

@section('sidebar-menu')
    @include('aslab.partials.sidebar')
@endsection

@push('styles')
<style>
    .viewer-shell {
        background: #eef2f6;
        border: 1px solid #cbd5e1;
        border-radius: 14px;
        min-height: 640px;
        max-height: 80vh;
        overflow: auto;
        position: relative;
        padding: 1.25rem;
    }

    .doc-page {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
        position: relative;
        margin: 0 auto 1.25rem;
        max-width: 840px;
        overflow: hidden;
    }

    .doc-text-layer {
        padding: 2rem 2.25rem;
        line-height: 1.75;
        color: #0f172a;
        font-size: 0.95rem;
    }

    .highlight-box {
        position: absolute;
        background: rgba(250, 204, 21, 0.36);
        border: 1.5px solid rgba(234, 179, 8, 0.85);
        border-radius: 3px;
        cursor: pointer;
        z-index: 4;
        transition: background 0.15s ease, box-shadow 0.15s ease;
    }

    .highlight-box.resolved {
        background: rgba(34, 197, 94, 0.18);
        border-color: rgba(22, 163, 74, 0.65);
    }

    .highlight-box.active,
    .highlight-box:hover {
        background: rgba(250, 204, 21, 0.55);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.22);
        z-index: 6;
    }

    .highlight-badge {
        position: absolute;
        top: -11px;
        left: -10px;
        width: 22px;
        height: 22px;
        border-radius: 999px;
        background: #2563eb;
        color: #ffffff;
        font-size: 0.72rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 2px solid #ffffff;
    }

    .highlight-box.resolved .highlight-badge {
        background: #16a34a;
    }

    .pin-marker {
        position: absolute;
        transform: translate(-50%, -50%);
        width: 26px;
        height: 26px;
        border-radius: 999px;
        background: #2563eb;
        color: #ffffff;
        font-size: 0.75rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 2px solid #ffffff;
        box-shadow: 0 3px 10px rgba(37, 99, 235, 0.35);
        cursor: pointer;
        z-index: 5;
    }

    .pin-marker.resolved {
        background: #16a34a;
    }

    .pin-draft-box {
        position: absolute;
        border: 2px solid #eab308;
        background: rgba(250, 204, 21, 0.35);
        pointer-events: none;
        z-index: 8;
    }

    .drive-popover {
        border: 1px solid #cbd5e1;
        border-radius: 14px;
        background: #ffffff;
        box-shadow: 0 12px 30px rgba(15, 23, 42, 0.14);
    }

    .comment-card {
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        background: #ffffff;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .comment-card.active {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .quote-chip {
        background: #fef9c3;
        border-left: 3px solid #eab308;
        padding: 0.45rem 0.65rem;
        border-radius: 6px;
        font-size: 0.8rem;
        color: #334155;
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
            <ul class="mb-0 small">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    @php
        $mahasiswa = $mahasiswa ?? ($laporan?->mahasiswa) ?? (request('mahasiswa_id')
            ? \App\Models\User::find((int) request('mahasiswa_id'))
            : null);

        $tahapKey = strtolower((string) ($tahap ?? request('tahap', 'acc')));
        $tahapLabel = match ($tahapKey) {
            'revisi' => 'Revisi',
            'final' => 'Final',
            default => 'ACC',
        };

        $sesiId = $sesiId ?? ($laporan?->sesi_praktikum_id ?? request('sesi_id'));
        $sesiDariQuery = request('sesi');
        $sesiModel = $sesiId ? \App\Models\SesiPraktikum::find((int) $sesiId) : null;
        $sesiLabel = $sesiDariQuery
            ?: ($sesiLabel ?? ($sesiModel?->nama_sesi ?? ($laporan?->sesiPraktikum?->nama_sesi ?? 'Sesi 1')));

        $rawPath = $laporan->path_file ?? $laporan->file_path ?? null;
        $fileUrl = $fileUrl ?? (!empty($rawPath)
            ? asset('storage/' . ltrim($rawPath, '/'))
            : null);
        $isPdf = $fileUrl
            ? str_ends_with(strtolower(parse_url($fileUrl, PHP_URL_PATH) ?? ''), '.pdf')
            : false;

        $kontenTeks = $kontenTeks ?? ($laporan->ringkasan_teks ?? null);

        $komentarList = collect($komentars ?? ($laporan && method_exists($laporan, 'komentars')
            ? $laporan->komentars()->with('aslab')->orderBy('halaman')->orderBy('id')->get()
            : []));

        $existingCommentsData = $komentarList->map(function ($k, $i) use ($tahapKey) {
            $bagian = ($k->bagian_dokumen ?? $k->bagian) ?: ('Halaman ' . ($k->halaman ?? 1));
            $tahapKomen = strtolower((string) ($k->tahap_laporan ?? $k->tahap ?? $tahapKey));
            return [
                'id' => $k->id,
                'index' => $i + 1,
                'page' => (int) ($k->halaman ?? 1),
                'bagian' => $bagian,
                'tahap' => $tahapKomen,
                'kutipan' => $k->kutipan ?? '',
                'pos_x' => $k->pos_x,
                'pos_y' => $k->pos_y,
                'pos_w' => $k->pos_w,
                'pos_h' => $k->pos_h,
                'resolved' => (bool) ($k->is_resolved ?? false),
            ];
        })->values();

        $storeCommentRoute = route('aslab.penilaian.komentar');
        $resolveCommentRoute = route('aslab.penilaian.komentar.resolve');
        $keputusanRoute = route('aslab.penilaian.status');
        $kembaliUrl = url('/aslab/penilaian') . ($sesiId ? ('?sesi_id=' . urlencode((string) $sesiId) . '&tahap=' . urlencode($tahapLabel)) : '');
        $bisaSimpan = !empty($laporan?->id) || !empty($mahasiswa?->id);
    @endphp

    <!-- Header Mahasiswa & Navigasi -->
    <div class="card-simprak p-3 p-md-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <span class="badge bg-primary-subtle text-primary fw-semibold">{{ $sesiLabel }}</span>
                    <span class="badge bg-info-subtle text-info-emphasis fw-semibold">Tahap: {{ $tahapLabel }}</span>
                </div>
                <h5 class="fw-bold text-dark mb-0">{{ $mahasiswa->name ?? 'Nama Mahasiswa' }}</h5>
                <div class="text-secondary small">NIM: {{ $mahasiswa->nim_nip ?? '-' }}</div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                @if ($fileUrl)
                    <a href="{{ $fileUrl }}" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm fw-semibold">
                        <i class="bi bi-box-arrow-up-right me-1"></i> Buka File Asli
                    </a>
                @endif
                <a href="{{ $kembaliUrl }}" class="btn btn-light border btn-sm fw-semibold">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Antrean
                </a>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Kolom Kiri: Viewer Laporan (Sorot Area Kuning ala Google Drive) -->
        <div class="col-12 col-xl-8">
            <div class="card-simprak p-3 p-md-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div class="btn-group btn-group-sm" role="group" aria-label="Mode anotasi">
                        <button type="button" class="btn btn-primary fw-semibold active" id="btnModeHighlight" onclick="setAnnotationMode('highlight')">
                            <i class="bi bi-highlighter me-1"></i> Sorot Area
                        </button>
                        <button type="button" class="btn btn-outline-primary fw-semibold" id="btnModePin" onclick="setAnnotationMode('pin')">
                            <i class="bi bi-geo-alt me-1"></i> Pin Titik
                        </button>
                    </div>

                    <div class="d-flex align-items-center gap-2 small text-secondary" id="pdfToolbar" style="{{ $isPdf ? '' : 'display:none;' }}">
                        <button type="button" class="btn btn-light border btn-sm" id="btnPrevPage">&lsaquo;</button>
                        <span>Hal <strong id="pdfPageNum">1</strong> / <span id="pdfPageCount">1</span></span>
                        <button type="button" class="btn btn-light border btn-sm" id="btnNextPage">&rsaquo;</button>
                    </div>
                </div>

                <div class="viewer-shell" id="viewerShell">
                    @if ($isPdf && $fileUrl)
                        <div id="pdfContainer"></div>
                    @elseif ($fileUrl && !$isPdf)
                        <div class="doc-page" data-page="1">
                            <img src="{{ $fileUrl }}" alt="Laporan Praktikum" class="img-fluid w-100 d-block">
                            <div class="pin-layer" data-page="1"></div>
                        </div>
                    @else
                        <div class="doc-page" data-page="1">
                            <div class="doc-text-layer" id="textDocument">
                                @if ($kontenTeks)
                                    {!! nl2br(e($kontenTeks)) !!}
                                @else
                                    <div class="text-center py-5 text-secondary">
                                        <i class="bi bi-file-earmark-pdf fs-1 d-block mb-2"></i>
                                        <div class="fw-semibold">Belum ada file laporan terunggah pada tahap {{ $tahapLabel }}.</div>
                                        <div class="small">Kamu tetap bisa menyeret area untuk memberi catatan awal.</div>
                                    </div>
                                @endif
                            </div>
                            <div class="pin-layer" data-page="1"></div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Kotak Komentar, Daftar Komentar & Keputusan -->
        <div class="col-12 col-xl-4">
            <div class="d-flex flex-column gap-4">
                <!-- Kotak Komentar (Mirip Popover Google Drive) -->
                <div class="drive-popover p-3 p-md-4" id="commentPopover">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold text-dark small">{{ auth()->user()->name ?? 'Aslab' }}</span>
                        <span class="badge bg-warning-subtle text-warning-emphasis" id="activeAreaBadge">
                            Halaman 1
                        </span>
                    </div>

                    <form method="POST" action="{{ $storeCommentRoute }}" id="formKomentar">
                        @csrf
                        <input type="hidden" name="laporan_id" value="{{ $laporan->id ?? '' }}">
                        <input type="hidden" name="mahasiswa_id" value="{{ $mahasiswa->id ?? '' }}">
                        <input type="hidden" name="sesi_id" value="{{ $sesiId ?? '' }}">
                        <input type="hidden" name="tahap" value="{{ $tahapKey }}">
                        <input type="hidden" name="halaman" id="inputHalaman" value="1">
                        <input type="hidden" name="bagian" id="inputBagian" value="Halaman 1">
                        <input type="hidden" name="kutipan" id="inputKutipan" value="">
                        <input type="hidden" name="pos_x" id="inputPosX" value="">
                        <input type="hidden" name="pos_y" id="inputPosY" value="">
                        <input type="hidden" name="pos_w" id="inputPosW" value="">
                        <input type="hidden" name="pos_h" id="inputPosH" value="">

                        <div class="mb-3">
                            <textarea name="komentar" id="inputKomentar" rows="3" class="form-control form-control-sm" required
                                      placeholder="Komentar atau sorot area di laporan..."></textarea>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <button type="button" class="btn btn-light border btn-sm fw-semibold" onclick="resetAnnotationDraft()">Batal</button>
                            <button type="submit" class="btn btn-primary btn-sm fw-semibold" {{ !$bisaSimpan ? 'disabled' : '' }}>
                                Komentar
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Daftar Komentar (Audit Trail Lintas Tahap) -->
                <div class="card-simprak p-3 p-md-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold text-dark mb-0">Daftar Komentar</h6>
                        <span class="badge bg-light text-secondary border">{{ $komentarList->count() }}</span>
                    </div>

                    <div class="d-flex flex-column gap-2.5" id="commentList">
                        @forelse ($komentarList as $index => $komen)
                            @php
                                $bagianKomen = ($komen->bagian_dokumen ?? $komen->bagian) ?: ('Halaman ' . ($komen->halaman ?? 1));
                                $isiKomen = $komen->isi_komentar ?? $komen->komentar ?? '';
                                $tahapKomen = strtolower((string) ($komen->tahap_laporan ?? $komen->tahap ?? $tahapKey));
                                $resolved = (bool) ($komen->is_resolved ?? false);
                            @endphp
                            <div class="comment-card p-3"
                                 data-comment-id="{{ $komen->id }}"
                                 onclick="focusComment({{ $komen->id }}, {{ $komen->halaman ?? 1 }})">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-1.5">
                                    <div>
                                        <span class="badge bg-primary-subtle text-primary me-1">#{{ $index + 1 }}</span>
                                        <span class="badge bg-secondary-subtle text-secondary text-uppercase me-1">{{ $tahapKomen }}</span>
                                        <span class="fw-semibold small text-dark">{{ $bagianKomen }}</span>
                                    </div>
                                    <span class="badge {{ $resolved ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' }}">
                                        {{ $resolved ? 'Sudah Dibetulkan' : 'Terbuka' }}
                                    </span>
                                </div>

                                @if (!empty($komen->kutipan))
                                    <div class="quote-chip mb-2">“{{ $komen->kutipan }}”</div>
                                @endif

                                <div class="small text-dark mb-2" id="komentarText-{{ $komen->id }}">{{ $isiKomen }}</div>

                                <form method="POST"
                                      action="{{ route('aslab.penilaian.komentar.update', $komen->id) }}"
                                      id="editForm-{{ $komen->id }}"
                                      class="mb-2 d-none"
                                      onclick="event.stopPropagation()">
                                    @csrf
                                    @method('PATCH')
                                    <textarea name="komentar" rows="2" class="form-control form-control-sm mb-2" required>{{ $isiKomen }}</textarea>
                                    <div class="d-flex justify-content-end gap-1">
                                        <button type="button" class="btn btn-light border btn-sm" onclick="toggleEditKomentar({{ $komen->id }})">Batal</button>
                                        <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                                    </div>
                                </form>

                                <div class="d-flex justify-content-between align-items-center small text-secondary">
                                    <span>{{ $komen->aslab->name ?? 'Aslab' }}</span>
                                    <div class="d-flex align-items-center gap-2" onclick="event.stopPropagation()">
                                        <form method="POST" action="{{ $resolveCommentRoute }}" class="m-0">
                                            @csrf
                                            <input type="hidden" name="komentar_id" value="{{ $komen->id }}">
                                            <button type="submit" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold">
                                                {{ $resolved ? 'Buka Lagi' : 'Tandai Sudah Dibetulkan' }}
                                            </button>
                                        </form>

                                        <div class="dropdown">
                                            <button type="button"
                                                    class="btn btn-link btn-sm text-secondary p-0 px-1 text-decoration-none"
                                                    data-bs-toggle="dropdown"
                                                    aria-expanded="false"
                                                    title="Opsi komentar">
                                                <i class="bi bi-three-dots-vertical"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                                <li>
                                                    <button type="button"
                                                            class="dropdown-item small"
                                                            onclick="toggleEditKomentar({{ $komen->id }})">
                                                        <i class="bi bi-pencil me-2"></i>Edit
                                                    </button>
                                                </li>
                                                <li>
                                                    <form method="POST"
                                                          action="{{ route('aslab.penilaian.komentar.hapus', $komen->id) }}"
                                                          onsubmit="return confirm('Hapus komentar ini?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="dropdown-item small text-danger">
                                                            <i class="bi bi-trash me-2"></i>Hapus
                                                        </button>
                                                    </form>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="text-secondary small text-center py-3 border rounded-3 bg-light">
                                Belum ada komentar. Seret area di dokumen untuk mulai menandai.
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- Keputusan Penilaian -->
                <div class="card-simprak p-3 p-md-4">
                    <h6 class="fw-bold text-dark mb-2">Keputusan Tahap {{ $tahapLabel }}</h6>
                    <form method="POST" action="{{ $keputusanRoute }}">
                        @csrf
                        <input type="hidden" name="laporan_id" value="{{ $laporan->id ?? '' }}">
                        <input type="hidden" name="mahasiswa_id" value="{{ $mahasiswa->id ?? '' }}">
                        <input type="hidden" name="sesi_id" value="{{ $sesiId ?? '' }}">
                        <input type="hidden" name="tahap" value="{{ $tahapKey }}">

                        <div class="mb-2">
                            <label class="form-label small fw-semibold text-dark mb-1">Status</label>
                            <select name="status_keputusan" class="form-select form-select-sm">
                                @if ($tahapKey === 'acc')
                                    <option value="revisi">Revisi</option>
                                    <option value="final">Final</option>
                                @elseif ($tahapKey === 'revisi')
                                    <option value="revisi" selected>Revisi</option>
                                    <option value="final">Final</option>
                                @else
                                    <option value="final" selected>Final</option>
                                @endif
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-dark mb-1">Catatan Akhir</label>
                            <textarea name="catatan_akhir" rows="2" class="form-control form-control-sm" placeholder="Opsional...">{{ $laporan->catatan_aslab ?? '' }}</textarea>
                        </div>

                        <button type="submit" class="btn btn-success btn-sm fw-semibold w-100" {{ !$bisaSimpan ? 'disabled' : '' }}>
                            <i class="bi bi-check2-circle me-1"></i> Simpan Keputusan
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
@if ($isPdf && $fileUrl)
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
@endif
<script>
    let annotationMode = 'highlight';
    let draftEl = null;
    let savedDraftEl = null;
    let draftStart = null;
    let currentPageNum = 1;

    const existingComments = @json($existingCommentsData);

    function toggleEditKomentar(id) {
        const form = document.getElementById(`editForm-${id}`);
        const textEl = document.getElementById(`komentarText-${id}`);
        if (!form) return;
        const willShow = form.classList.contains('d-none');
        form.classList.toggle('d-none', !willShow);
        if (textEl) textEl.classList.toggle('d-none', willShow);
        if (willShow) {
            form.querySelector('textarea')?.focus();
        }
    }

    function updateAreaBadge(pageNum, bagianLabel) {
        const badge = document.getElementById('activeAreaBadge');
        if (!badge) return;
        badge.textContent = bagianLabel || `Halaman ${pageNum}`;
    }

    function setAnnotationMode(mode) {
        annotationMode = mode;
        const btnH = document.getElementById('btnModeHighlight');
        const btnP = document.getElementById('btnModePin');
        btnH.classList.toggle('btn-primary', mode === 'highlight');
        btnH.classList.toggle('btn-outline-primary', mode !== 'highlight');
        btnP.classList.toggle('btn-primary', mode === 'pin');
        btnP.classList.toggle('btn-outline-primary', mode !== 'pin');
        const bagianText = mode === 'pin' ? `Halaman ${currentPageNum} (Pin)` : `Halaman ${currentPageNum}`;
        document.getElementById('inputBagian').value = bagianText;
        updateAreaBadge(currentPageNum, bagianText);
    }

    function resetAnnotationDraft() {
        savedDraftEl?.remove();
        savedDraftEl = null;
        draftEl?.remove();
        draftEl = null;
        draftStart = null;
        document.getElementById('inputPosX').value = '';
        document.getElementById('inputPosY').value = '';
        document.getElementById('inputPosW').value = '';
        document.getElementById('inputPosH').value = '';
        document.getElementById('inputKutipan').value = '';
        document.getElementById('inputKomentar').value = '';
        const bagianText = annotationMode === 'pin' ? `Halaman ${currentPageNum} (Pin)` : `Halaman ${currentPageNum}`;
        document.getElementById('inputBagian').value = bagianText;
        updateAreaBadge(currentPageNum, bagianText);
    }

    function focusComment(commentId, page) {
        document.querySelectorAll('#commentList .comment-card').forEach((c) => c.classList.remove('active'));
        document.querySelectorAll('.highlight-box, .pin-marker').forEach((el) => el.classList.remove('active'));

        const card = document.querySelector(`.comment-card[data-comment-id="${commentId}"]`);
        if (card) {
            card.classList.add('active');
            card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }

        const target = document.querySelector(`.highlight-box[data-comment-id="${commentId}"], .pin-marker[data-comment-id="${commentId}"]`);
        if (target) {
            target.classList.add('active');
            target.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }

    function renderAnnotations() {
        document.querySelectorAll('.pin-layer').forEach((layer) => {
            layer.innerHTML = '';
            const pageNum = parseInt(layer.dataset.page || '1', 10);

            existingComments
                .filter((c) => c.page === pageNum && c.pos_x !== null && c.pos_y !== null)
                .forEach((c) => {
                    const hasBox = c.pos_w !== null && c.pos_h !== null && parseFloat(c.pos_w) > 1 && parseFloat(c.pos_h) > 1;
                    if (hasBox) {
                        const box = document.createElement('div');
                        box.className = 'highlight-box' + (c.resolved ? ' resolved' : '');
                        box.dataset.commentId = c.id;
                        box.style.left = `${Math.max(0, parseFloat(c.pos_x) - parseFloat(c.pos_w) / 2)}%`;
                        box.style.top = `${Math.max(0, parseFloat(c.pos_y) - parseFloat(c.pos_h) / 2)}%`;
                        box.style.width = `${c.pos_w}%`;
                        box.style.height = `${c.pos_h}%`;

                        const badge = document.createElement('span');
                        badge.className = 'highlight-badge';
                        badge.textContent = c.index;
                        box.appendChild(badge);

                        box.addEventListener('click', (e) => {
                            e.stopPropagation();
                            focusComment(c.id, pageNum);
                        });
                        layer.appendChild(box);
                    } else {
                        const pin = document.createElement('button');
                        pin.type = 'button';
                        pin.className = 'pin-marker' + (c.resolved ? ' resolved' : '');
                        pin.dataset.commentId = c.id;
                        pin.style.left = `${c.pos_x}%`;
                        pin.style.top = `${c.pos_y}%`;
                        pin.textContent = c.index;
                        pin.addEventListener('click', (e) => {
                            e.stopPropagation();
                            focusComment(c.id, pageNum);
                        });
                        layer.appendChild(pin);
                    }
                });
        });
    }

    document.addEventListener('mousedown', (e) => {
        const pageEl = e.target.closest('.doc-page');
        if (!pageEl || e.target.closest('.highlight-box, .pin-marker')) return;

        const rect = pageEl.getBoundingClientRect();
        draftStart = {
            pageEl,
            rect,
            x: e.clientX - rect.left,
            y: e.clientY - rect.top,
        };

        savedDraftEl?.remove();
        savedDraftEl = null;

        draftEl = document.createElement('div');
        draftEl.className = 'pin-draft-box';
        draftEl.style.left = `${draftStart.x}px`;
        draftEl.style.top = `${draftStart.y}px`;
        pageEl.appendChild(draftEl);
    });

    document.addEventListener('mousemove', (e) => {
        if (!draftStart || !draftEl) return;
        const currX = Math.max(0, Math.min(draftStart.rect.width, e.clientX - draftStart.rect.left));
        const currY = Math.max(0, Math.min(draftStart.rect.height, e.clientY - draftStart.rect.top));

        draftEl.style.left = `${Math.min(draftStart.x, currX)}px`;
        draftEl.style.top = `${Math.min(draftStart.y, currY)}px`;
        draftEl.style.width = `${Math.abs(currX - draftStart.x)}px`;
        draftEl.style.height = `${Math.abs(currY - draftStart.y)}px`;
    });

    document.addEventListener('mouseup', (e) => {
        if (!draftStart || !draftEl) return;
        const { pageEl, rect, x, y } = draftStart;
        const endX = Math.max(0, Math.min(rect.width, e.clientX - rect.left));
        const endY = Math.max(0, Math.min(rect.height, e.clientY - rect.top));

        const widthPx = Math.abs(endX - x);
        const heightPx = Math.abs(endY - y);
        const pageNum = pageEl.dataset.page || '1';
        currentPageNum = parseInt(pageNum, 10) || 1;

        const centerX = ((x + endX) / 2 / rect.width) * 100;
        const centerY = ((y + endY) / 2 / rect.height) * 100;
        const widthPct = (widthPx / rect.width) * 100;
        const heightPct = (heightPx / rect.height) * 100;

        const bagianText = annotationMode === 'pin' ? `Halaman ${pageNum} (Pin)` : `Halaman ${pageNum}`;
        document.getElementById('inputHalaman').value = pageNum;
        document.getElementById('inputBagian').value = bagianText;
        updateAreaBadge(currentPageNum, bagianText);

        document.getElementById('inputPosX').value = centerX.toFixed(2);
        document.getElementById('inputPosY').value = centerY.toFixed(2);
        document.getElementById('inputPosW').value = widthPct.toFixed(2);
        document.getElementById('inputPosH').value = heightPct.toFixed(2);

        const selText = window.getSelection()?.toString().trim() || '';
        if (selText) {
            document.getElementById('inputKutipan').value = selText.slice(0, 300);
        }

        if (widthPx > 12 && heightPx > 12 && annotationMode === 'highlight') {
            draftEl.style.pointerEvents = 'none';
            savedDraftEl = draftEl;
        } else {
            draftEl.remove();
        }

        draftEl = null;
        draftStart = null;
        document.getElementById('inputKomentar')?.focus();
    });

    document.addEventListener('DOMContentLoaded', () => {
        renderAnnotations();
        updateAreaBadge(currentPageNum, `Halaman ${currentPageNum}`);

        document.getElementById('formKomentar')?.addEventListener('submit', () => {
            savedDraftEl?.remove();
            savedDraftEl = null;
            draftEl?.remove();
            draftEl = null;
            draftStart = null;
        });

        @if ($isPdf && $fileUrl)
            const pdfjsLib = window['pdfjs-dist/build/pdf'];
            pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

            let pdfDoc = null;
            let currentPage = 1;

            const renderPdfPage = async (num) => {
                const page = await pdfDoc.getPage(num);
                const viewport = page.getViewport({ scale: 1.25 });
                const container = document.getElementById('pdfContainer');
                container.innerHTML = '';

                const pageCard = document.createElement('div');
                pageCard.className = 'doc-page';
                pageCard.dataset.page = num;
                pageCard.style.width = `${viewport.width}px`;
                pageCard.style.height = `${viewport.height}px`;

                const canvas = document.createElement('canvas');
                canvas.width = viewport.width;
                canvas.height = viewport.height;
                await page.render({ canvasContext: canvas.getContext('2d'), viewport }).promise;

                const pinLayer = document.createElement('div');
                pinLayer.className = 'pin-layer';
                pinLayer.dataset.page = num;
                pinLayer.style.inset = '0';

                pageCard.appendChild(canvas);
                pageCard.appendChild(pinLayer);
                container.appendChild(pageCard);

                currentPageNum = num;
                const bagianText = annotationMode === 'pin' ? `Halaman ${num} (Pin)` : `Halaman ${num}`;
                document.getElementById('pdfPageNum').textContent = num;
                document.getElementById('inputHalaman').value = num;
                document.getElementById('inputBagian').value = bagianText;
                updateAreaBadge(num, bagianText);
                renderAnnotations();
            };

            pdfjsLib.getDocument(@json($fileUrl)).promise.then((doc) => {
                pdfDoc = doc;
                document.getElementById('pdfPageCount').textContent = doc.numPages;
                renderPdfPage(1);
            });

            document.getElementById('btnPrevPage')?.addEventListener('click', () => {
                if (pdfDoc && currentPage > 1) {
                    currentPage--;
                    renderPdfPage(currentPage);
                }
            });
            document.getElementById('btnNextPage')?.addEventListener('click', () => {
                if (pdfDoc && currentPage < pdfDoc.numPages) {
                    currentPage++;
                    renderPdfPage(currentPage);
                }
            });
        @endif
    });
</script>
@endpush