@extends('layouts.app')

@section('title', 'Profil Aslab - SIMPRAK')
@section('page-title', 'Profil Saya')
@section('role-badge', 'Aslab')
@section('user-initial', 'AL')

@section('sidebar-menu')
    <a href="/aslab" class="nav-menu-link {{ request()->is('aslab') ? 'active' : '' }}">
        <i class="bi bi-grid-1x2-fill"></i>
        <span>Dashboard</span>
    </a>
    <a href="/aslab/penilaian" class="nav-menu-link {{ request()->is('aslab/penilaian*') ? 'active' : '' }}">
        <i class="bi bi-clipboard-check"></i>
        <span>Penilaian Laporan</span>
    </a>
    <a href="/aslab/pindah" class="nav-menu-link {{ request()->is('aslab/pindah*') ? 'active' : '' }}">
        <i class="bi bi-arrow-left-right"></i>
        <span>Pindah Kelompok</span>
    </a>
    <a href="/aslab/masukan" class="nav-menu-link {{ request()->is('aslab/masukan*') ? 'active' : '' }}">
        <i class="bi bi-chat-square-text"></i>
        <span>Kritik & Saran</span>
    </a>
@endsection

@section('content')
    @php
        $aslabUser = Auth::user();
        $namaUser = $aslabUser->name ?? 'Asisten Laboratorium';
        $nimUser = $aslabUser->nim_nip ?? '-';
        $noHpUser = old('no_whatsapp', $aslabUser->no_hp ?? '');
        $parts = preg_split('/\s+/', trim($namaUser));
        $inisialUser = strtoupper(substr($parts[0] ?? 'A', 0, 1) . substr($parts[1] ?? ($parts[0] ?? 'L'), 0, 1));
        $fotoUrl = (!empty($aslabUser->foto_profil)) ? asset('storage/' . $aslabUser->foto_profil) : '';
        $actionProfil = \Illuminate\Support\Facades\Route::has('aslab.profil.update')
            ? route('aslab.profil.update')
            : url('/aslab/profil/update');
        $actionPassword = \Illuminate\Support\Facades\Route::has('profil.password')
            ? route('profil.password')
            : url('/profil/password');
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

    <div class="mb-4">
        <a href="/aslab" class="btn btn-light border btn-sm fw-semibold px-3">
            &larr; Kembali ke Dashboard
        </a>
    </div>

    <div class="row g-4">
        <div class="col-12 col-lg-7">
            <div class="card-simprak p-3 p-md-4 h-100">
                <div class="mb-4">
                    <h5 class="fw-bold text-dark mb-1">Informasi Profil</h5>
                    <div class="text-secondary small">Perbarui foto profil dan nomor WhatsApp aktif (opsional).</div>
                </div>

                <form action="{{ $actionProfil }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <div class="d-flex flex-wrap align-items-center gap-3 pb-4 mb-4 border-bottom">
                        <div class="rounded-circle bg-primary-subtle text-primary fw-bold d-flex align-items-center justify-content-center overflow-hidden flex-shrink-0"
                             style="width: 72px; height: 72px; font-size: 1.35rem;">
                            <img id="avatarAslabPreview" src="{{ $fotoUrl }}" alt="Foto Profil" class="w-100 h-100 object-fit-cover {{ $fotoUrl ? '' : 'd-none' }}">
                            <span id="avatarAslabInitial" class="{{ $fotoUrl ? 'd-none' : '' }}">{{ $inisialUser }}</span>
                        </div>
                        <div class="min-w-0">
                            <input type="file" name="foto_profil" id="fotoAslab" class="d-none" accept="image/jpeg,image/png,image/webp" onchange="previewAslabAvatar(event)">
                            <label for="fotoAslab" class="btn btn-outline-primary btn-sm fw-semibold px-3 mb-1">
                                <i class="bi bi-camera me-1"></i> Pilih Foto Profil
                            </label>
                            <div class="text-secondary" style="font-size: 0.78rem;">JPG, PNG, atau WEBP (Maks. 2MB)</div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold small text-dark">Nama Lengkap</label>
                            <input type="text" class="form-control bg-light text-secondary" value="{{ $namaUser }}" readonly>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold small text-dark">NIM / Identitas</label>
                            <input type="text" class="form-control bg-light text-secondary" value="{{ $nimUser }}" readonly>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold small text-dark">
                            Nomor WhatsApp <span class="text-secondary fw-normal">(Opsional)</span>
                        </label>
                        <input type="text" name="no_whatsapp" value="{{ $noHpUser }}" class="form-control" placeholder="+62 812-3456-7890">
                    </div>

                    <button type="submit" class="btn btn-primary fw-semibold px-4">
                        <i class="bi bi-check2 me-1"></i> Simpan Profil
                    </button>
                </form>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div class="card-simprak p-3 p-md-4 h-100">
                <div class="mb-4">
                    <h5 class="fw-bold text-dark mb-1">Keamanan Akun</h5>
                    <div class="text-secondary small">Ganti password secara berkala untuk menjaga keamanan akun.</div>
                </div>

                <form action="{{ $actionPassword }}" method="POST" autocomplete="off">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-dark">Password Saat Ini</label>
                        <input type="password" name="current_password" class="form-control" placeholder="Masukkan password saat ini" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-dark">Password Baru</label>
                        <input type="password" name="new_password" class="form-control" placeholder="Minimal 8 karakter" minlength="8" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold small text-dark">Konfirmasi Password Baru</label>
                        <input type="password" name="new_password_confirmation" class="form-control" placeholder="Ulangi password baru" minlength="8" required>
                    </div>
                    <button type="submit" class="btn btn-dark fw-semibold w-100 py-2">
                        <i class="bi bi-shield-lock me-1"></i> Perbarui Password
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        function previewAslabAvatar(event) {
            const input = event.target;
            const img = document.getElementById('avatarAslabPreview');
            const initial = document.getElementById('avatarAslabInitial');

            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    img.src = e.target.result;
                    img.classList.remove('d-none');
                    initial.classList.add('d-none');
                };
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
@endsection