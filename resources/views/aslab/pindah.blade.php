@extends('layouts.app')

@section('title', 'Pindah Kelompok Aslab - SIMPRAK')
@section('page-title', 'Pindah Kelompok')
@section('role-badge', 'Aslab')
@section('user-initial', 'AL')

@section('sidebar-menu')
    @include('aslab.partials.sidebar')
@endsection

@section('content')
    @php
        $aslabUser = Auth::user();
        $kelompokBinaan = $aslabUser
            ? \App\Models\Kelompok::where('aslab_id', $aslabUser->id)->get()
            : collect();
        $kelompokIds = $kelompokBinaan->pluck('id');
        $praktikumIds = $kelompokBinaan->pluck('praktikum_id')->filter()->unique();

        $daftarPengajuan = $pengajuans ?? \App\Models\PindahKelompok::with([
            'mahasiswa',
            'praktikum',
            'kelompokAsal',
            'kelompokTujuan',
        ])
            ->when($kelompokIds->isNotEmpty() || $praktikumIds->isNotEmpty(), function ($query) use ($kelompokIds, $praktikumIds) {
                $query->where(function ($sub) use ($kelompokIds, $praktikumIds) {
                    if ($kelompokIds->isNotEmpty()) {
                        $sub->whereIn('kelompok_asal_id', $kelompokIds)
                            ->orWhereIn('kelompok_tujuan_id', $kelompokIds);
                    }
                    if ($praktikumIds->isNotEmpty()) {
                        $sub->orWhereIn('praktikum_id', $praktikumIds);
                    }
                });
            })
            ->latest()
            ->get();

        $hasResponAslabCol = \Illuminate\Support\Facades\Schema::hasTable('pindah_kelompoks')
            && \Illuminate\Support\Facades\Schema::hasColumn('pindah_kelompoks', 'catatan_aslab');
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

    <div class="card-simprak p-3 p-md-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 pb-3 mb-4 border-bottom">
            <div class="min-w-0">
                <h5 class="fw-bold text-dark mb-1">Ajuan Pindah Kelompok</h5>
                <div class="text-secondary small">Daftar pengajuan pindah kelompok mahasiswa pada praktikum yang kamu ampu.</div>
            </div>
            <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 align-self-start align-self-sm-auto flex-shrink-0">
                {{ $daftarPengajuan->count() }} Pengajuan
            </span>
        </div>

        <div class="d-flex flex-column gap-3 small">
            @forelse ($daftarPengajuan as $item)
                @php
                    $namaMhs = $item->mahasiswa->name ?? 'Mahasiswa';
                    $nimMhs = $item->mahasiswa->nim_nip ?? '-';
                    $namaPraktikum = $item->praktikum->nama_praktikum ?? 'Praktikum';
                    $asalNama = $item->kelompokAsal->nama_kelompok ?? 'Kelompok Asal';
                    $tujuanNama = $item->kelompokTujuan->nama_kelompok ?? 'Kelompok Tujuan';

                    $statusBadge = match ($item->status) {
                        'disetujui' => ['bg-success-subtle text-success', 'Disetujui'],
                        'ditolak' => ['bg-danger-subtle text-danger', 'Ditolak'],
                        'disetujui_aslab' => ['bg-info-subtle text-info-emphasis', 'Disetujui Aslab'],
                        'ditolak_aslab' => ['bg-danger-subtle text-danger', 'Ditolak Aslab'],
                        default => ['bg-warning-subtle text-warning-emphasis', 'Menunggu Konfirmasi'],
                    };

                    $tglAjukan = $item->created_at ? $item->created_at->format('d M Y') : '-';
                    $tglKonfirmasi = ($item->status !== 'menunggu' && $item->updated_at)
                        ? $item->updated_at->format('d M Y')
                        : null;
                    $catatanAslab = $hasResponAslabCol ? ($item->catatan_aslab ?? null) : null;
                @endphp
                <div class="p-3 rounded-3 border bg-light bg-opacity-50">
                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start gap-2 mb-2">
                        <div class="min-w-0">
                            <div class="fw-bold text-dark text-break">
                                {{ $namaMhs }} <span class="text-secondary fw-normal">({{ $nimMhs }})</span>
                            </div>
                            <div class="text-secondary text-break">
                                {{ $namaPraktikum }} &bull; <strong class="text-dark">{{ $asalNama }}</strong> &rarr; <strong class="text-dark">{{ $tujuanNama }}</strong>
                            </div>
                        </div>
                        <span class="badge {{ $statusBadge[0] }} rounded-pill flex-shrink-0">{{ $statusBadge[1] }}</span>
                    </div>

                    <div class="text-dark mb-2 text-break">Alasan: {{ $item->alasan }}</div>

                    @if ($catatanAslab)
                        <div class="p-2.5 rounded-3 bg-white border-start border-3 border-info mb-2">
                            <div class="fw-semibold text-info-emphasis mb-0.5" style="font-size: 0.78rem;">Tanggapan Aslab</div>
                            <div class="text-dark text-break">{{ $catatanAslab }}</div>
                        </div>
                    @endif

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 text-secondary" style="font-size: 0.78rem;">
                        <div>
                            Diajukan: {{ $tglAjukan }}
                            @if ($tglKonfirmasi)
                                &bull; Dikonfirmasi: {{ $tglKonfirmasi }}
                            @endif
                            @if (!empty($item->catatan_laboran))
                                &bull; {{ $item->catatan_laboran }}
                            @endif
                        </div>

                        @if (\Illuminate\Support\Facades\Route::has('aslab.pindah.respon'))
                            <button type="button"
                                    class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#responPindah{{ $item->id }}">
                                Beri Tanggapan
                            </button>
                        @endif
                    </div>

                    @if (\Illuminate\Support\Facades\Route::has('aslab.pindah.respon'))
                        <div class="collapse mt-3 pt-3 border-top" id="responPindah{{ $item->id }}">
                            <form method="POST" action="{{ route('aslab.pindah.respon') }}" class="row g-2">
                                @csrf
                                <input type="hidden" name="pengajuan_id" value="{{ $item->id }}">
                                <div class="col-12 col-md-4">
                                    <select name="keputusan" class="form-select form-select-sm" required>
                                        <option value="setuju">Setujui (Rekomendasi Aslab)</option>
                                        <option value="tolak">Tolak</option>
                                    </select>
                                </div>
                                <div class="col-12 col-md-8">
                                    <div class="d-flex flex-column flex-sm-row gap-2">
                                        <input type="text" name="catatan_aslab" class="form-control form-control-sm"
                                               value="{{ old('catatan_aslab', $catatanAslab) }}"
                                               placeholder="Catatan/tanggapan Aslab (opsional)">
                                        <button type="submit" class="btn btn-primary btn-sm fw-semibold px-3 flex-shrink-0">Simpan</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    @endif
                </div>
            @empty
                <div class="p-4 rounded-3 border bg-light text-secondary text-center">
                    Belum ada pengajuan pindah kelompok pada praktikum yang kamu ampu.
                </div>
            @endforelse
        </div>
    </div>
@endsection