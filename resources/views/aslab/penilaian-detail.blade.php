@extends('layouts.app')

@php
    $tahapAktif = strtolower((string) ($tahap ?? 'acc'));
    if (!in_array($tahapAktif, ['acc', 'revisi', 'final'], true)) {
        $tahapAktif = 'acc';
    }

    $tahapBadge = match ($tahapAktif) {
        'revisi' => ['label' => 'Tahap Revisi', 'class' => 'bg-warning-subtle text-warning-emphasis'],
        'final' => ['label' => 'Tahap Final', 'class' => 'bg-success-subtle text-success'],
        default => ['label' => 'Tahap ACC', 'class' => 'bg-primary-subtle text-primary'],
    };

    $komentarList = $komentars ?? collect();
    $riwayatList = $riwayatLaporan ?? collect();

    $sumberLaporan = $laporan ?? $riwayatList->first();
    $rawFilePath = $sumberLaporan->file_path
        ?? $sumberLaporan->path_file
        ?? $sumberLaporan->file_url
        ?? $sumberLaporan->path
        ?? null;

    $fileUrl = null;
    if (!empty($rawFilePath)) {
        $cleanPath = ltrim((string) $rawFilePath, '/');
        if (\Illuminate\Support\Str::startsWith($cleanPath, ['http://', 'https://'])) {
            $fileUrl = $cleanPath;
        } elseif (\Illuminate\Support\Str::startsWith($cleanPath, 'storage/')) {
            $fileUrl = asset($cleanPath);
        } elseif (file_exists(public_path($cleanPath))) {
            $fileUrl = asset($cleanPath);
        } else {
            $fileUrl = asset('storage/' . $cleanPath);
        }
    }

    $opsiKeputusan = match ($tahapAktif) {
        'acc' => [
            'revisi' => 'Revisi',
            'final' => 'Final',
        ],
        'revisi' => [
            'acc' => 'ACC',
            'final' => 'Final',
        ],
        default => [
            'revisi' => 'Revisi',
        ],
    };
@endphp

@section('title', 'Detail Penilaian Laporan - SIMPRAK')
@section('page-title', 'Detail Penilaian Laporan')
@section('role-badge', 'Aslab')
@section('user-initial', 'AL')

@section('sidebar-menu')
    @include('aslab.partials.sidebar')
@endsection

@push('styles')
<style>
    .detail-hero {
        border: 1px solid #dbeafe;
        border-radius: 18px;
        background: linear-gradient(125deg, #eff6ff 0%, #ffffff 55%, #f8fafc 100%);
    }

    .viewer-shell {
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        background: #ffffff;
        box-shadow: 0 10px 26px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }

    .viewer-toolbar {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 0.6rem 0.9rem;
    }

    .viewer-scroll-vertical {
        position: relative;
        height: 82vh;
        min-height: 540px;
        max-height: 980px;
        overflow-y: auto;
        overflow-x: hidden;
        background: #eef2f6;
        padding: 0.65rem;
        -webkit-overflow-scrolling: touch;
    }

    .viewer-zoom-stage {
        width: 100%;
        overflow-x: hidden;
        display: flex;
        justify-content: center;
    }

    .viewer-canvas {
        position: relative;
        width: 100%;
        max-width: 900px;
        margin: 0 auto;
        transform-origin: top center;
        transition: transform 0.14s ease;
        background: #ffffff;
        border-radius: 12px;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
        overflow: hidden;
    }

    .viewer-frame {
        width: 100%;
        height: 1320px;
        border: 0;
        display: block;
    }

    .annotation-layer {
        position: absolute;
        inset: 0;
        z-index: 5;
        pointer-events: none;
        background: transparent;
    }

    .annotation-layer.is-active-draw {
        pointer-events: auto;
        cursor: crosshair;
        touch-action: none;
    }

    .drive-highlight {
        position: absolute;
        border: 2px solid #eab308;
        background: rgba(250, 204, 21, 0.35);
        border-radius: 4px;
        pointer-events: none;
        z-index: 6;
    }

    .drive-highlight.is-saved {
        display: none;
    }

    .drive-highlight.is-saved.is-active {
        display: block;
        border-color: #2563eb;
        background: rgba(250, 204, 21, 0.55);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.22);
        z-index: 8;
    }

    .side-card {
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        background: #ffffff;
        padding: 1rem 1.15rem;
    }

    .komentar-box {
        border: 1px solid #e2e8f0;
        border-left: 3px solid #eab308;
        border-radius: 12px;
        background: #fffbeb;
        padding: 0.75rem 0.9rem;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .komentar-box.is-selected {
        border-color: #93c5fd;
        border-left-color: #2563eb;
        box-shadow: 0 4px 14px rgba(37, 99, 235, 0.12);
    }

    .komentar-trigger {
        cursor: pointer;
    }

    @media (max-width: 767.98px) {
        .viewer-scroll-vertical {
            height: 74vh;
            min-height: 440px;
            padding: 0.45rem;
        }

        .viewer-frame {
            height: 920px;
        }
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
            <div class="fw-medium small">{{ $errors->first() }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    <!-- Header Mahasiswa -->
    <div class="detail-hero p-3 p-md-4 mb-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
            <div class="min-w-0">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1.5">
                    <span class="badge bg-primary-subtle text-primary rounded-pill px-2.5 py-1 fw-semibold">
                        {{ $sesiLabel ?? 'Sesi 1' }}
                    </span>
                    <span class="badge {{ $tahapBadge['class'] }} rounded-pill px-2.5 py-1 fw-semibold">
                        {{ $tahapBadge['label'] }}
                    </span>
                </div>
                <h4 class="fw-bold text-dark mb-0.5 text-break">{{ strtoupper($mahasiswa->name ?? 'Mahasiswa') }}</h4>
                <div class="text-secondary small">NIM: {{ $mahasiswa->nim_nip ?? '-' }}</div>
            </div>

            <a href="{{ route('aslab.penilaian') }}"
               class="btn btn-light border btn-sm fw-semibold px-3 py-2 flex-shrink-0 align-self-start align-self-sm-center">
                &larr; Kembali ke Antrean
            </a>
        </div>
    </div>

    <div class="row g-4 align-items-start">
        <!-- Viewer Laporan -->
        <div class="col-12 col-xl-8">
            <div class="viewer-shell" id="viewerShell">
                <div class="viewer-toolbar d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <button type="button"
                            class="btn btn-outline-warning btn-sm fw-semibold text-dark"
                            id="btnToggleHighlight"
                            onclick="toggleHighlightMode()">
                        <i class="bi bi-highlighter me-1"></i> Tandai Kuning
                    </button>

                    <div class="d-flex align-items-center gap-1">
                        <button type="button" class="btn btn-light border btn-sm fw-bold px-2" onclick="changeZoom(-0.1)" title="Zoom Out (Ctrl -)">
                            <i class="bi bi-zoom-out"></i>
                        </button>
                        <button type="button" class="btn btn-light border btn-sm fw-semibold px-2" id="zoomLabel" onclick="resetZoom()" title="Reset Zoom (Ctrl 0)">
                            100%
                        </button>
                        <button type="button" class="btn btn-light border btn-sm fw-bold px-2" onclick="changeZoom(0.1)" title="Zoom In (Ctrl +)">
                            <i class="bi bi-zoom-in"></i>
                        </button>
                    </div>
                </div>

                <div class="viewer-scroll-vertical" id="viewerScroll">
                    <div class="viewer-zoom-stage">
                        <div class="viewer-canvas" id="viewerCanvas">
                            @if ($fileUrl)
                                <iframe src="{{ $fileUrl }}#view=FitH&toolbar=0&navpanes=0"
                                        class="viewer-frame"
                                        title="Laporan Mahasiswa"></iframe>

                                <div class="annotation-layer" id="annotationLayer">
                                    <div class="drive-highlight d-none" id="draftHighlight"></div>

                                    @foreach ($komentarList as $k)
                                        @if (!is_null($k->pos_x) && !is_null($k->pos_y) && !is_null($k->pos_w) && !is_null($k->pos_h) && (float) $k->pos_w > 0 && (float) $k->pos_h > 0)
                                            <div class="drive-highlight is-saved js-saved-highlight"
                                                 data-komentar-id="{{ $k->id }}"
                                                 data-pos-y="{{ $k->pos_y }}"
                                                 style="left: {{ $k->pos_x }}%; top: {{ $k->pos_y }}%; width: {{ $k->pos_w }}%; height: {{ $k->pos_h }}%;"
                                                 title="{{ $k->isi_komentar }}"></div>
                                        @endif
                                    @endforeach
                                </div>
                            @else
                                <div class="p-5 text-center text-secondary small">
                                    <i class="bi bi-file-earmark-pdf fs-1 text-danger opacity-50 d-block mb-2"></i>
                                    Belum ada file PDF laporan yang diunggah pada tahap ini.
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Panel Komentar & Keputusan Tahap -->
        <div class="col-12 col-xl-4 d-flex flex-column gap-3">
            <!-- Form Komentar (Tambah / Edit) -->
            <div class="side-card">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                    <span class="fw-bold text-dark small text-truncate" id="komentarFormTitle">{{ Auth::user()->name ?? 'Aslab' }}</span>
                    <span class="badge bg-warning-subtle text-warning-emphasis" id="activePageBadge">Halaman 1</span>
                </div>

                <form method="POST" action="{{ route('aslab.penilaian.komentar') }}" id="formKomentarAslab" data-create-action="{{ route('aslab.penilaian.komentar') }}">
                    @csrf
                    <input type="hidden" name="_method" id="komentarMethod" value="POST" disabled>
                    @if ($sumberLaporan)
                        <input type="hidden" name="laporan_id" value="{{ $sumberLaporan->id }}">
                    @endif
                    @if ($mahasiswa)
                        <input type="hidden" name="mahasiswa_id" value="{{ $mahasiswa->id }}">
                    @endif
                    @if (!empty($sesiId))
                        <input type="hidden" name="sesi_id" value="{{ $sesiId }}">
                    @endif
                    <input type="hidden" name="tahap" value="{{ $tahapAktif }}">
                    <input type="hidden" name="halaman" id="inputHalaman" value="1">
                    <input type="hidden" name="pos_x" id="inputPosX">
                    <input type="hidden" name="pos_y" id="inputPosY">
                    <input type="hidden" name="pos_w" id="inputPosW">
                    <input type="hidden" name="pos_h" id="inputPosH">

                    <textarea name="komentar"
                              id="inputKomentar"
                              rows="3"
                              class="form-control form-control-sm mb-2"
                              placeholder="Tulis komentar atau catatan koreksi..."
                              required>{{ old('komentar') }}</textarea>

                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <button type="button" class="btn btn-link btn-sm text-secondary p-0 text-decoration-none" onclick="clearDraftHighlight()">
                            Hapus Sorotan
                        </button>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-light border btn-sm fw-semibold px-3" onclick="resetKomentarForm()">Batal</button>
                            <button type="submit" class="btn btn-primary btn-sm fw-semibold px-3" id="btnSubmitKomentar">Komentar</button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Daftar Komentar -->
            <div class="side-card">
                <div class="d-flex justify-content-between align-items-center mb-2.5">
                    <h6 class="fw-bold text-dark mb-0">Daftar Komentar</h6>
                    <span class="badge bg-secondary-subtle text-secondary rounded-pill">{{ $komentarList->count() }}</span>
                </div>

                @if ($komentarList->isNotEmpty())
                    <div class="d-flex flex-column gap-2" style="max-height: 360px; overflow-y: auto;">
                        @foreach ($komentarList as $k)
                            @php
                                $updateUrl = \Illuminate\Support\Facades\Route::has('aslab.penilaian.komentar.update')
                                    ? route('aslab.penilaian.komentar.update', $k->id)
                                    : url('/aslab/penilaian/komentar/' . $k->id);
                                $deleteUrl = \Illuminate\Support\Facades\Route::has('aslab.penilaian.komentar.destroy')
                                    ? route('aslab.penilaian.komentar.destroy', $k->id)
                                    : url('/aslab/penilaian/komentar/' . $k->id);
                            @endphp

                            <div class="komentar-box small js-komentar-card"
                                 data-komentar-id="{{ $k->id }}"
                                 data-pos-y="{{ $k->pos_y ?? '' }}">
                                <div class="komentar-trigger"
                                     onclick="focusHighlight({{ $k->id }}, {{ $k->pos_y ?? 'null' }})">
                                    <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                        <span class="fw-semibold text-dark">{{ $k->bagian_dokumen ?? ('Halaman ' . ($k->halaman ?? 1)) }}</span>
                                        <span class="badge {{ ($k->is_resolved ?? false) ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' }}">
                                            {{ ($k->is_resolved ?? false) ? 'Selesai' : 'Revisi' }}
                                        </span>
                                    </div>
                                    <div class="text-dark mb-2">{{ $k->isi_komentar ?? '' }}</div>
                                </div>

                                <div class="d-flex justify-content-end gap-2 pt-1.5 border-top border-warning-subtle">
                                    <button type="button"
                                            class="btn btn-link btn-sm p-0 text-primary text-decoration-none fw-semibold"
                                            data-id="{{ $k->id }}"
                                            data-update-url="{{ $updateUrl }}"
                                            data-halaman="{{ $k->halaman ?? 1 }}"
                                            data-pos-x="{{ $k->pos_x ?? '' }}"
                                            data-pos-y="{{ $k->pos_y ?? '' }}"
                                            data-pos-w="{{ $k->pos_w ?? '' }}"
                                            data-pos-h="{{ $k->pos_h ?? '' }}"
                                            data-isi="{{ e($k->isi_komentar ?? '') }}"
                                            onclick="editKomentarFromBtn(this)">
                                        Edit
                                    </button>

                                    <form method="POST"
                                          action="{{ $deleteUrl }}"
                                          class="d-inline"
                                          onsubmit="return confirm('Hapus komentar ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-link btn-sm p-0 text-danger text-decoration-none fw-semibold">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="p-3 rounded-3 border bg-light bg-opacity-50 text-center text-secondary small">
                        Belum ada komentar.
                    </div>
                @endif
            </div>

            <!-- Keputusan Tahap -->
            <div class="side-card">
                <h6 class="fw-bold text-dark mb-2">Keputusan {{ $tahapBadge['label'] }}</h6>
                <form method="POST" action="{{ route('aslab.penilaian.status') }}">
                    @csrf
                    @if ($sumberLaporan)
                        <input type="hidden" name="laporan_id" value="{{ $sumberLaporan->id }}">
                    @endif
                    @if ($mahasiswa)
                        <input type="hidden" name="mahasiswa_id" value="{{ $mahasiswa->id }}">
                    @endif
                    @if (!empty($sesiId))
                        <input type="hidden" name="sesi_id" value="{{ $sesiId }}">
                    @endif

                    <label class="form-label small fw-semibold text-secondary mb-1">Status</label>
                    <select name="status_keputusan" class="form-select form-select-sm mb-2">
                        @foreach ($opsiKeputusan as $val => $label)
                            <option value="{{ $val }}">{{ $label }}</option>
                        @endforeach
                    </select>

                    <textarea name="catatan_akhir"
                              rows="2"
                              class="form-control form-control-sm mb-2"
                              placeholder="Catatan keputusan (opsional)...">{{ old('catatan_akhir') }}</textarea>

                    <button type="submit" class="btn btn-primary btn-sm fw-semibold w-100">
                        Simpan Keputusan
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    let currentZoom = 1;
    let highlightMode = false;
    let isDragging = false;
    let startX = 0;
    let startY = 0;

    function changeZoom(delta) {
        currentZoom = Math.min(1.25, Math.max(0.75, Number((currentZoom + delta).toFixed(2))));
        applyZoom();
    }

    function resetZoom() {
        currentZoom = 1;
        applyZoom();
    }

    function applyZoom() {
        const canvas = document.getElementById('viewerCanvas');
        const label = document.getElementById('zoomLabel');
        if (canvas) {
            canvas.style.transform = `scale(${currentZoom})`;
            canvas.style.marginBottom = currentZoom < 1 ? `${(currentZoom - 1) * 220}px` : '0px';
        }
        if (label) label.textContent = `${Math.round(currentZoom * 100)}%`;
    }

    function toggleHighlightMode() {
        highlightMode = !highlightMode;
        const layer = document.getElementById('annotationLayer');
        const btn = document.getElementById('btnToggleHighlight');
        if (layer) layer.classList.toggle('is-active-draw', highlightMode);
        if (btn) {
            btn.classList.toggle('btn-warning', highlightMode);
            btn.classList.toggle('btn-outline-warning', !highlightMode);
        }
    }

    function clearDraftHighlight() {
        const box = document.getElementById('draftHighlight');
        if (box) box.classList.add('d-none');
        ['inputPosX', 'inputPosY', 'inputPosW', 'inputPosH'].forEach((id) => {
            const el = document.getElementById(id);
            if (el) el.value = '';
        });
        document.querySelectorAll('.js-saved-highlight').forEach((el) => el.classList.remove('is-active'));
        document.querySelectorAll('.js-komentar-card').forEach((card) => card.classList.remove('is-selected'));
    }

    function focusHighlight(komentarId, posY) {
        document.querySelectorAll('.js-saved-highlight').forEach((el) => {
            el.classList.toggle('is-active', String(el.dataset.komentarId) === String(komentarId));
        });
        document.querySelectorAll('.js-komentar-card').forEach((card) => {
            card.classList.toggle('is-selected', String(card.dataset.komentarId) === String(komentarId));
        });

        const scroller = document.getElementById('viewerScroll');
        if (!scroller || posY === null || posY === undefined) return;
        const targetTop = (Number(posY) / 100) * scroller.scrollHeight - 140;
        scroller.scrollTo({ top: Math.max(0, targetTop), behavior: 'smooth' });
    }

    function editKomentarFromBtn(btn) {
        const form = document.getElementById('formKomentarAslab');
        const methodInput = document.getElementById('komentarMethod');
        const titleEl = document.getElementById('komentarFormTitle');
        const submitBtn = document.getElementById('btnSubmitKomentar');
        const textarea = document.getElementById('inputKomentar');

        if (!form || !methodInput || !textarea) return;

        form.action = btn.dataset.updateUrl;
        methodInput.disabled = false;
        methodInput.value = 'PUT';

        textarea.value = btn.dataset.isi || '';
        document.getElementById('inputHalaman').value = btn.dataset.halaman || '1';
        document.getElementById('activePageBadge').textContent = `Halaman ${btn.dataset.halaman || 1}`;
        document.getElementById('inputPosX').value = btn.dataset.posX || '';
        document.getElementById('inputPosY').value = btn.dataset.posY || '';
        document.getElementById('inputPosW').value = btn.dataset.posW || '';
        document.getElementById('inputPosH').value = btn.dataset.posH || '';

        if (titleEl) titleEl.textContent = 'Edit Komentar';
        if (submitBtn) submitBtn.textContent = 'Simpan Edit';

        focusHighlight(btn.dataset.id, btn.dataset.posY || null);
        textarea.focus();
    }

    function resetKomentarForm() {
        const form = document.getElementById('formKomentarAslab');
        const methodInput = document.getElementById('komentarMethod');
        const titleEl = document.getElementById('komentarFormTitle');
        const submitBtn = document.getElementById('btnSubmitKomentar');
        const textarea = document.getElementById('inputKomentar');

        if (form) form.action = form.dataset.createAction;
        if (methodInput) {
            methodInput.value = 'POST';
            methodInput.disabled = true;
        }
        if (textarea) textarea.value = '';
        if (titleEl) titleEl.textContent = '{{ Auth::user()->name ?? 'Aslab' }}';
        if (submitBtn) submitBtn.textContent = 'Komentar';
        clearDraftHighlight();
    }

    document.addEventListener('keydown', (e) => {
        const tag = (e.target && e.target.tagName) ? e.target.tagName.toLowerCase() : '';
        if (tag === 'input' || tag === 'textarea' || tag === 'select') return;

        if (e.ctrlKey || e.metaKey) {
            if (e.key === '-' || e.key === '_') {
                e.preventDefault();
                changeZoom(-0.1);
            } else if (e.key === '=' || e.key === '+') {
                e.preventDefault();
                changeZoom(0.1);
            } else if (e.key === '0') {
                e.preventDefault();
                resetZoom();
            }
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        const layer = document.getElementById('annotationLayer');
        const box = document.getElementById('draftHighlight');
        if (!layer || !box) return;

        const getCoords = (clientX, clientY) => {
            const rect = layer.getBoundingClientRect();
            return {
                x: Math.min(100, Math.max(0, ((clientX - rect.left) / rect.width) * 100)),
                y: Math.min(100, Math.max(0, ((clientY - rect.top) / rect.height) * 100)),
            };
        };

        layer.addEventListener('pointerdown', (e) => {
            if (!highlightMode) return;
            const p = getCoords(e.clientX, e.clientY);
            startX = p.x;
            startY = p.y;
            isDragging = true;
            box.style.left = `${startX}%`;
            box.style.top = `${startY}%`;
            box.style.width = '0%';
            box.style.height = '0%';
            box.classList.remove('d-none');
        });

        layer.addEventListener('pointermove', (e) => {
            if (!isDragging || !highlightMode) return;
            const p = getCoords(e.clientX, e.clientY);
            box.style.left = `${Math.min(startX, p.x)}%`;
            box.style.top = `${Math.min(startY, p.y)}%`;
            box.style.width = `${Math.abs(p.x - startX)}%`;
            box.style.height = `${Math.abs(p.y - startY)}%`;
        });

        const endDrag = (e) => {
            if (!isDragging) return;
            isDragging = false;
            const p = getCoords(e.clientX, e.clientY);
            const left = Math.min(startX, p.x);
            const top = Math.min(startY, p.y);
            const width = Math.abs(p.x - startX);
            const height = Math.abs(p.y - startY);

            if (width < 1.5 && height < 1.5) {
                box.classList.add('d-none');
                return;
            }

            document.getElementById('inputPosX').value = left.toFixed(2);
            document.getElementById('inputPosY').value = top.toFixed(2);
            document.getElementById('inputPosW').value = width.toFixed(2);
            document.getElementById('inputPosH').value = height.toFixed(2);
            document.getElementById('inputKomentar')?.focus();
        };

        layer.addEventListener('pointerup', endDrag);
        layer.addEventListener('pointercancel', () => { isDragging = false; });
    });
</script>
@endpush