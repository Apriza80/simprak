@extends('layouts.app')

@section('title', 'Profil Saya - SIMPRAK')
@section('page-title', 'Profil Saya')
@section('role-badge', ucfirst(Auth::user()->role ?? 'Laboran'))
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
    <a href="/laboran/masukan" class="nav-menu-link">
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
        $user = Auth::user();
        $role = $user->role ?? 'laboran';
        $dashboardUrl = '/' . $role;
        $namaUser = $user->name ?? 'Admin Laboran';
        $parts = preg_split('/\s+/', trim($namaUser));
        $inisialUser = strtoupper(substr($parts[0] ?? 'L', 0, 1) . substr($parts[1] ?? ($parts[0] ?? 'B'), 0, 1));
        $fotoUrl = (!empty($user->foto_profil)) ? asset('storage/' . $user->foto_profil) : '';
        $actionProfil = \Illuminate\Support\Facades\Route::has('profil.update')
            ? route('profil.update')
            : url('/profil/update');
        $actionPassword = \Illuminate\Support\Facades\Route::has('profil.password')
            ? route('profil.password')
            : url('/profil/password');
    @endphp

    <!-- Tombol Kembali (Selalu tampil baik sebelum maupun sesudah simpan profil) -->
    <div class="mb-3">
        <a href="{{ $dashboardUrl }}" class="btn btn-light border btn-sm fw-semibold">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
        </a>
    </div>

    @if (session('success'))
        <div class="alert alert-success py-2 px-3 small rounded-3 d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-check-circle-fill flex-shrink-0"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger py-2 px-3 small rounded-3 d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <div class="row g-4">
        <!-- KARTU KIRI: FOTO PROFIL & DATA KONTAK -->
        <div class="col-12 col-lg-7">
            <div class="card-simprak p-3 p-md-4 h-100">
                <h6 class="fw-bold text-dark mb-1">Informasi Profil</h6>
                <p class="text-secondary small mb-4">Perbarui foto profil dan nomor WhatsApp aktif Anda.</p>

                <form action="{{ $actionProfil }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <!-- Foto Profil + Pratinjau Instan -->
                    <div class="d-flex align-items-center gap-3 pb-4 mb-4 border-bottom">
                        <div class="rounded-circle bg-primary-subtle text-primary fw-bold d-flex align-items-center justify-content-center border overflow-hidden flex-shrink-0"
                             style="width: 72px; height: 72px; font-size: 1.4rem;">
                            <img id="previewFotoProfil" src="{{ $fotoUrl }}" alt="Foto Profil" class="w-100 h-100 object-fit-cover {{ $fotoUrl ? '' : 'd-none' }}">
                            <span id="inisialProfil" class="{{ $fotoUrl ? 'd-none' : '' }}">{{ $inisialUser }}</span>
                        </div>

                        <div class="min-w-0">
                            <label class="btn btn-outline-primary btn-sm fw-semibold mb-1">
                                <i class="bi bi-camera me-1"></i> Pilih Foto Profil
                                <input type="file" name="foto_profil" accept="image/*" class="d-none" onchange="previewAvatar(this)">
                            </label>
                            <div class="text-muted" style="font-size: 0.75rem;">JPG, PNG, atau WEBP (Maks. 2MB)</div>
                        </div>
                    </div>

                    <!-- Identitas & Kontak -->
                    <div class="row g-3 small">
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold text-secondary">Nama Lengkap</label>
                            <input type="text" class="form-control bg-light" value="{{ $namaUser }}" readonly>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold text-secondary">NIP / NIM</label>
                            <input type="text" class="form-control bg-light" value="{{ $user->nim_nip ?? '-' }}" readonly>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold text-dark">Nomor WhatsApp</label>
                            <input type="text" name="no_wa" class="form-control" placeholder="+62 857-xxxx-xxxx" value="{{ old('no_wa', $user->no_hp ?? '') }}">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold text-dark">Email</label>
                            <input type="email" name="email" class="form-control" placeholder="laboran@umsida.ac.id" value="{{ old('email', $user->email ?? '') }}">
                        </div>

                        <div class="col-12 pt-2">
                            <button type="submit" class="btn btn-primary btn-sm fw-semibold px-4">
                                <i class="bi bi-check-lg me-1"></i> Simpan Profil
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- KARTU KANAN: GANTI PASSWORD -->
        <div class="col-12 col-lg-5">
            <div class="card-simprak p-3 p-md-4 h-100">
                <h6 class="fw-bold text-dark mb-1">Keamanan Akun</h6>
                <p class="text-secondary small mb-4">Ganti password secara berkala untuk menjaga keamanan akun.</p>

                <form action="{{ $actionPassword }}" method="POST" autocomplete="off" class="small">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-dark">Password Saat Ini</label>
                        <input type="password" name="current_password" class="form-control" autocomplete="new-password" placeholder="Masukkan password saat ini" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-dark">Password Baru</label>
                        <input type="password" name="new_password" class="form-control" autocomplete="new-password" placeholder="Minimal 8 karakter" minlength="8" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold text-dark">Konfirmasi Password Baru</label>
                        <input type="password" name="new_password_confirmation" class="form-control" autocomplete="new-password" placeholder="Ulangi password baru" minlength="8" required>
                    </div>

                    <button type="submit" class="btn btn-dark btn-sm fw-semibold w-100 py-2">
                        <i class="bi bi-shield-lock me-1"></i> Perbarui Password
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        function previewAvatar(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    const img = document.getElementById('previewFotoProfil');
                    const inisial = document.getElementById('inisialProfil');
                    img.src = e.target.result;
                    img.classList.remove('d-none');
                    inisial.classList.add('d-none');
                };
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
@endsection