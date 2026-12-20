@extends('layouts.app')

@section('title', 'Kritik & Saran Aslab - SIMPRAK')
@section('page-title', 'Kritik & Saran')
@section('role-badge', 'Aslab')
@section('user-initial', 'AL')

@section('sidebar-menu')
    @include('aslab.partials.sidebar')
@endsection

@section('content')
    @php
        $aslabUser = Auth::user();
        $praktikumIds = $aslabUser
            ? \App\Models\Kelompok::where('aslab_id', $aslabUser->id)
                ->pluck('praktikum_id')
                ->filter()
                ->unique()
            : collect();

        $daftarMasukan = $masukanList ?? \App\Models\KritikSaran::with(['mahasiswa', 'praktikum'])
            ->where('kategori', 'aslab')
            ->when($praktikumIds->isNotEmpty(), fn ($q) => $q->whereIn('praktikum_id', $praktikumIds))
            ->latest()
            ->get();

        $hasBalasanCol = \Illuminate\Support\Facades\Schema::hasTable('kritik_sarans')
            && \Illuminate\Support\Facades\Schema::hasColumn('kritik_sarans', 'balasan_aslab');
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
                <h5 class="fw-bold text-dark mb-1">Kritik &amp; Saran Mahasiswa</h5>
                <div class="text-secondary small">Evaluasi pendampingan Aslab dan pelaksanaan praktikum yang Anda ampu.</div>
            </div>
            <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 align-self-start align-self-sm-auto flex-shrink-0">
                {{ $daftarMasukan->count() }} Masukan
            </span>
        </div>

        <div class="d-flex flex-column gap-3 small">
            @forelse ($daftarMasukan as $m)
                @php
                    $namaPraktikum = $m->praktikum->nama_praktikum ?? 'Praktikum';
                    $pengirimLabel = $m->is_anonim
                        ? 'Anonim'
                        : (($m->mahasiswa->name ?? 'Mahasiswa') . (!empty($m->mahasiswa->nim_nip) ? ' (' . $m->mahasiswa->nim_nip . ')' : ''));
                    $balasan = $hasBalasanCol ? ($m->balasan_aslab ?? null) : null;
                @endphp
                <div class="p-3 rounded-3 border bg-light bg-opacity-50">
                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start gap-2 mb-2">
                        <div class="min-w-0">
                            <span class="badge bg-primary-subtle text-primary rounded-pill mb-1">Pendampingan Aslab</span>
                            <div class="fw-bold text-dark text-break">{{ $namaPraktikum }} &bull; {{ $pengirimLabel }}</div>
                        </div>
                        @if (!empty($m->rating))
                            <span class="badge bg-light text-dark border rounded-pill flex-shrink-0">
                                <i class="bi bi-star-fill text-warning me-1"></i> {{ $m->rating }}/5
                            </span>
                        @endif
                    </div>

                    <p class="text-dark mb-2 text-break">{{ $m->pesan }}</p>

                    @if (!empty($m->foto_bukti))
                        <div class="mb-2">
                            <a href="{{ asset('storage/' . $m->foto_bukti) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm py-1 px-2">
                                <i class="bi bi-image me-1"></i> Lihat Bukti Foto
                            </a>
                        </div>
                    @endif

                    @if ($balasan)
                        <div class="p-2.5 rounded-3 bg-white border-start border-3 border-primary mb-2">
                            <div class="fw-semibold text-primary mb-0.5" style="font-size: 0.78rem;">Balasan Aslab</div>
                            <div class="text-dark text-break">{{ $balasan }}</div>
                        </div>
                    @endif

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 text-secondary" style="font-size: 0.78rem;">
                        <span>Diterima: {{ $m->created_at ? $m->created_at->format('d M Y, H:i') : '-' }}</span>
                        @if (\Illuminate\Support\Facades\Route::has('aslab.masukan.balas'))
                            <button type="button"
                                    class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#balasMasukan{{ $m->id }}">
                                {{ $balasan ? 'Edit Balasan' : 'Balas Masukan' }}
                            </button>
                        @endif
                    </div>

                    @if (\Illuminate\Support\Facades\Route::has('aslab.masukan.balas'))
                        <div class="collapse mt-3 pt-3 border-top" id="balasMasukan{{ $m->id }}">
                            <form method="POST" action="{{ route('aslab.masukan.balas') }}">
                                @csrf
                                <input type="hidden" name="masukan_id" value="{{ $m->id }}">
                                <div class="mb-2">
                                    <label class="form-label fw-semibold text-dark">Tanggapan Aslab</label>
                                    <textarea name="balasan_aslab" rows="2" class="form-control form-control-sm" required placeholder="Tulis balasan untuk masukan ini...">{{ old('balasan_aslab', $balasan) }}</textarea>
                                </div>
                                <div class="d-flex justify-content-end">
                                    <button type="submit" class="btn btn-primary btn-sm fw-semibold px-3">Simpan Balasan</button>
                                </div>
                            </form>
                        </div>
                    @endif
                </div>
            @empty
                <div class="p-4 rounded-3 border bg-light text-secondary text-center">
                    Belum ada kritik &amp; saran pendampingan Aslab yang masuk.
                </div>
            @endforelse
        </div>
    </div>
@endsection