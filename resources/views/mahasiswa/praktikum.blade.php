@extends('layouts.app')

@section('title', 'Praktikum Saya - SIMPRAK')
@section('page-title', 'Praktikum Saya')
@section('role-badge', 'Mahasiswa')
@section('user-initial', 'MH')

@section('sidebar-menu')
    <a href="/mahasiswa" class="nav-menu-link">
        <i class="bi bi-grid-1x2-fill"></i>
        <span>Dashboard</span>
    </a>
    <a href="/mahasiswa/praktikum" class="nav-menu-link active">
        <i class="bi bi-journal-code"></i>
        <span>Praktikum Saya</span>
    </a>
    <a href="/mahasiswa/pindah" class="nav-menu-link">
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
            ? $mhsUser->kelompoks()->with(['praktikum.sesiPraktikums', 'aslab', 'anggota'])->get()
            : collect());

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

    @forelse ($daftarKelompok as $kelIndex => $kel)
        @php
            $praktikum = $kel->praktikum;
            $anggotaKel = $kel->anggota ?? collect();
            $sesiList = ($praktikum?->sesiPraktikums ?? collect())->sortBy('nomor_sesi')->values();
            $waClean = preg_replace('/[^0-9]/', '', (string) ($kel->aslab?->no_hp ?? ''));
            $waText = urlencode('Halo ' . ($kel->aslab?->name ?? 'Kak Aslab') . ', saya ' . ($mhsUser->name ?? 'Mahasiswa') . ' (' . ($mhsUser->nim_nip ?? '-') . ') ' . $kel->nama_kelompok);
            $badgeKelClass = $kelIndex % 2 === 0
                ? 'bg-primary-subtle text-primary'
                : 'bg-info-subtle text-info-emphasis';
            $collapseId = 'anggotaKelompok' . $kel->id;
        @endphp

        <div class="card-simprak p-3 p-md-4 mb-4">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 pb-3 mb-3 border-bottom">
                <div class="min-w-0">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <h5 class="fw-bold text-dark mb-0">{{ $praktikum->nama_praktikum ?? 'Praktikum' }}</h5>
                        <span class="badge {{ $badgeKelClass }} rounded-pill">{{ $kel->nama_kelompok }}</span>
                    </div>
                    <div class="text-secondary small">Aslab: {{ $kel->aslab->name ?? 'Belum ditugaskan' }}</div>
                </div>
                @if ($waClean !== '')
                    <a href="https://wa.me/{{ $waClean }}?text={{ $waText }}"
                       target="_blank" class="btn btn-outline-success btn-sm fw-semibold px-3 align-self-start align-self-sm-auto flex-shrink-0">
                        <i class="bi bi-whatsapp me-1"></i> Chat Aslab
                    </a>
                @endif
            </div>

            <!-- Anggota Kelompok (Ringkas & Bisa Diciutkan) -->
            <div class="mb-4 small">
                <button class="btn btn-light border btn-sm fw-semibold text-secondary d-inline-flex align-items-center gap-2"
                        type="button" data-bs-toggle="collapse" data-bs-target="#{{ $collapseId }}" aria-expanded="false" aria-controls="{{ $collapseId }}">
                    <i class="bi bi-people"></i>
                    <span>Anggota Kelompok ({{ $anggotaKel->count() }})</span>
                    <i class="bi bi-chevron-down" style="font-size: 0.72rem;"></i>
                </button>
                <div class="collapse mt-2" id="{{ $collapseId }}">
                    <div class="p-3 rounded-3 bg-light border d-flex flex-wrap gap-2">
                        @forelse ($anggotaKel as $agt)
                            <span class="badge bg-white text-dark border fw-normal px-2 py-1">{{ $agt->name }} ({{ $agt->nim_nip }})</span>
                        @empty
                            <span class="text-secondary">Belum ada anggota terdaftar.</span>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="row g-3">
                @forelse ($sesiList as $sesi)
                    @php
                        $lapSesi = $laporanMhs->where('sesi_praktikum_id', $sesi->id);
                        $hasAcc = $lapSesi->where('tahap', 'acc')->isNotEmpty() || $lapSesi->isNotEmpty();
                        $hasRevisi = $lapSesi->where('tahap', 'revisi')->isNotEmpty();
                        $hasFinal = $lapSesi->where('tahap', 'final')->isNotEmpty();

                        $terbuka = (bool) ($sesi->is_open ?? true);
                        $modulUrl = !empty($sesi->file_modul) ? asset('storage/' . $sesi->file_modul) : null;
                        $modulNama = !empty($sesi->file_modul) ? basename($sesi->file_modul) : 'Modul';
                    @endphp

                    <div class="col-12 col-lg-6">
                        <div class="p-3 p-md-4 rounded-3 border {{ $terbuka ? 'bg-light bg-opacity-50' : 'bg-light opacity-75' }} h-100 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                                    <span class="fw-bold text-dark">{{ $sesi->judul_sesi ?? ('Sesi ' . ($sesi->nomor_sesi ?? 1)) }}</span>
                                    @if ($terbuka)
                                        <span class="text-secondary small">
                                            {{ $sesi->acc_deadline ? $sesi->acc_deadline->format('d M Y') : ($kel->jadwal ?? '-') }}
                                        </span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary rounded-pill">
                                            <i class="bi bi-lock-fill me-1"></i> Belum Terbuka
                                        </span>
                                    @endif
                                </div>

                                <div class="d-flex flex-column gap-2 mb-3 small {{ $terbuka ? '' : 'text-secondary' }}">
                                    <div class="p-2 px-3 rounded bg-white border d-flex justify-content-between align-items-center gap-2">
                                        <div>
                                            <span class="fw-semibold {{ $terbuka ? 'text-dark' : '' }}">ACC</span>
                                            <span class="text-secondary ms-2">
                                                @if($terbuka) Deadline: @endif{{ $sesi->acc_deadline ? $sesi->acc_deadline->format('d M Y') : '-' }}
                                            </span>
                                        </div>
                                        @if ($hasAcc)
                                            <i class="bi bi-check-circle-fill text-success fs-6 flex-shrink-0" title="Sudah"></i>
                                        @else
                                            <i class="bi bi-x-circle-fill text-danger fs-6 flex-shrink-0" title="Belum"></i>
                                        @endif
                                    </div>

                                    <div class="p-2 px-3 rounded bg-white border d-flex justify-content-between align-items-center gap-2">
                                        <div>
                                            <span class="fw-semibold {{ $terbuka ? 'text-dark' : '' }}">Revisi</span>
                                            <span class="text-secondary ms-2">
                                                @if($terbuka) Deadline: @endif{{ $sesi->revisi_deadline ? $sesi->revisi_deadline->format('d M Y') : '-' }}
                                            </span>
                                        </div>
                                        @if ($hasRevisi)
                                            <i class="bi bi-check-circle-fill text-success fs-6 flex-shrink-0" title="Sudah"></i>
                                        @else
                                            <i class="bi bi-x-circle-fill text-danger fs-6 flex-shrink-0" title="Belum"></i>
                                        @endif
                                    </div>

                                    <div class="p-2 px-3 rounded bg-white border d-flex justify-content-between align-items-center gap-2">
                                        <div>
                                            <span class="fw-semibold {{ $terbuka ? 'text-dark' : '' }}">Final</span>
                                            <span class="text-secondary ms-2">
                                                @if($terbuka) Deadline: @endif{{ $sesi->final_deadline ? $sesi->final_deadline->format('d M Y') : '-' }}
                                            </span>
                                        </div>
                                        @if ($hasFinal)
                                            <i class="bi bi-check-circle-fill text-success fs-6 flex-shrink-0" title="Sudah"></i>
                                        @else
                                            <i class="bi bi-x-circle-fill text-danger fs-6 flex-shrink-0" title="Belum"></i>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-2 pt-2 border-top">
                                @if ($terbuka)
                                    @if ($modulUrl)
                                        <a href="{{ $modulUrl }}" target="_blank" class="btn btn-light border btn-sm fw-semibold text-primary">
                                            <i class="bi bi-eye me-1"></i> Modul
                                        </a>
                                        <a href="{{ $modulUrl }}" download="{{ $modulNama }}" class="btn btn-light border btn-sm fw-semibold text-secondary">
                                            <i class="bi bi-download me-1"></i> Unduh
                                        </a>
                                    @else
                                        <button type="button" class="btn btn-light border btn-sm fw-semibold text-muted" disabled>
                                            <i class="bi bi-file-earmark-x me-1"></i> Modul Belum Ada
                                        </button>
                                    @endif
                                    <a href="/mahasiswa/praktikum/detail?praktikum_id={{ $praktikum?->id }}&sesi_id={{ $sesi->id }}" class="btn btn-outline-primary btn-sm fw-semibold ms-auto">
                                        Detail Tahap &rarr;
                                    </a>
                                @else
                                    <button type="button" class="btn btn-light border btn-sm fw-semibold text-muted" disabled>
                                        <i class="bi bi-lock me-1"></i> Terkunci
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="p-3 rounded-3 border bg-light text-secondary small text-center">
                            Belum ada sesi praktikum tersedia untuk mata praktikum ini.
                        </div>
                    </div>
                @endforelse
            </div>
        </div>
    @empty
        <div class="card-simprak p-4 text-center text-secondary small">
            Belum ada praktikum yang kamu ikuti saat ini.
        </div>
    @endforelse
@endsection