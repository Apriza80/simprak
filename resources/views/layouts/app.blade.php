<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') - SIMPRAK</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #1d4ed8;
            --primary-soft: #eff6ff;
            --bg-surface: #f4f7fb;
            --sidebar-width: 260px;
        }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--bg-surface);
            color: #1e293b;
            overflow-x: hidden;
        }
        /* Sidebar Desktop */
        .sidebar-desktop {
            width: var(--sidebar-width);
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: #ffffff;
            border-right: 1px solid #e2e8f0;
            z-index: 1030;
            display: flex;
            flex-direction: column;
        }
        .main-wrapper {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        /* Top Navbar */
        .topbar {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            height: 64px;
            position: sticky;
            top: 0;
            z-index: 1020;
        }
        /* Link Menu */
        .nav-menu-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 0.72rem 1rem;
            border-radius: 10px;
            color: #475569;
            font-weight: 500;
            font-size: 0.92rem;
            text-decoration: none;
            transition: all 0.18s ease;
            margin-bottom: 4px;
        }
        .nav-menu-link:hover {
            background-color: #f8fafc;
            color: var(--primary-color);
        }
        .nav-menu-link.active {
            background-color: var(--primary-soft);
            color: var(--primary-color);
            font-weight: 600;
        }
        .nav-menu-link i {
            font-size: 1.15rem;
        }
        /* Kartu Konten Konsisten */
        .card-simprak {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
        }

        .sidebar-group-label {
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #94a3b8;
            padding: 0.85rem 0.75rem 0.3rem;
        }

        /* Responsif Layar HP */
        @media (max-width: 991.98px) {
            .sidebar-desktop {
                display: none;
            }
            .main-wrapper {
                margin-left: 0;
            }
        }
    </style>
    @stack('styles')
</head>
<body>

    <!-- SIDEBAR KHUSUS LAPTOP / DESKTOP -->
    <aside class="sidebar-desktop p-3">
        <div class="d-flex align-items-center gap-2 px-2 py-2 mb-3 border-bottom pb-3">
            <div class="bg-primary text-white rounded-3 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                <i class="bi bi-cpu-fill fs-5"></i>
            </div>
            <div>
                <div class="fw-bold text-dark lh-1">SIMPRAK</div>
                <small class="text-muted" style="font-size: 0.72rem;">Lab Informatika</small>
            </div>
        </div>

        <div class="flex-grow-1 overflow-auto">
            @yield('sidebar-menu')
        </div>

        <div class="pt-3 border-top">
            <form action="{{ route('logout') }}" method="POST" class="m-0">
                @csrf
                <button type="submit" class="nav-menu-link text-danger mb-0 w-100 border-0 bg-transparent text-start">
                    <i class="bi bi-box-arrow-left"></i>
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- DRAWER SIDEBAR KHUSUS HP (OFFCANVAS) -->
    <div class="offcanvas offcanvas-start" tabindex="-1" id="mobileSidebar" style="width: 270px;">
        <div class="offcanvas-header border-bottom">
            <div class="d-flex align-items-center gap-2">
                <div class="bg-primary text-white rounded-3 d-flex align-items-center justify-content-center" style="width: 34px; height: 34px;">
                    <i class="bi bi-cpu-fill"></i>
                </div>
                <span class="fw-bold text-dark">SIMPRAK</span>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column p-3">
            <div class="flex-grow-1">
                @yield('sidebar-menu')
            </div>
            <div class="pt-3 border-top">
                <form action="{{ route('logout') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="nav-menu-link text-danger mb-0 w-100 border-0 bg-transparent text-start">
                        <i class="bi bi-box-arrow-left"></i>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- AREA KONTEN UTAMA -->
    <div class="main-wrapper">
        <!-- Navbar Atas -->
        <header class="topbar px-3 px-lg-4 d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <!-- Tombol Menu Garis Tiga (Hanya Muncul di HP) -->
                <button class="btn btn-light border d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-label="Buka Menu">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <h6 class="fw-bold mb-0 text-dark">@yield('page-title', 'Dashboard')</h6>
            </div>

            @php
                $userRole = Auth::user()->role ?? (request()->is('mahasiswa*') ? 'mahasiswa' : (request()->is('aslab*') ? 'aslab' : 'laboran'));
                $profilRoute = match ($userRole) {
                    'mahasiswa' => url('/mahasiswa/profil'),
                    'aslab'     => url('/aslab/profil'),
                    default     => url('/profil'),
                };
            @endphp

            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-primary-subtle text-primary px-2 py-1 rounded-pill">@yield('role-badge', 'Pengguna')</span>
                <div class="dropdown">
                    <button class="btn p-0 bg-light border rounded-circle d-flex align-items-center justify-content-center fw-bold text-primary"
                            type="button" data-bs-toggle="dropdown" aria-expanded="false"
                            style="width: 36px; height: 36px; font-size: 0.85rem; overflow: hidden;" title="Menu Profil">
                        @if(Auth::check() && Auth::user()->foto_profil)
                            <img src="{{ asset('storage/' . Auth::user()->foto_profil) }}" alt="Profil" class="w-100 h-100 object-fit-cover">
                        @else
                            @yield('user-initial', 'U')
                        @endif
                    </button>

                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-4 p-2 mt-2" style="min-width: 215px;">
                        <li class="px-3 py-2 border-bottom mb-1">
                            <div class="fw-bold text-dark small text-truncate">{{ Auth::user()->name ?? 'Apriza Wahyu Setiawan' }}</div>
                            <div class="text-muted" style="font-size: 0.72rem;">{{ Auth::user()->nim_nip ?? '241080200065' }}</div>
                        </li>
                        <li>
                            <a class="dropdown-item rounded-3 small py-2 d-flex align-items-center gap-2" href="{{ $profilRoute }}">
                                <i class="bi bi-person-circle text-primary"></i>
                                <span>Profil & Ganti Foto</span>
                            </a>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="dropdown-item rounded-3 small py-2 text-danger d-flex align-items-center gap-2">
                                    <i class="bi bi-box-arrow-right"></i>
                                    <span>Keluar</span>
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Isi Halaman -->
        <main class="p-3 p-lg-4 flex-grow-1">
            @yield('content')
        </main>
    </div>

    <!-- Modal Peringatan Ganti Password Pertama Kali (Warna Merah, Bisa Diabaikan, Muncul Saat Login Bila Belum Diganti) -->
    @if (Auth::check() && session('show_password_warning') && isset(Auth::user()->is_password_changed) && !Auth::user()->is_password_changed && !request()->is('profil'))
        <div class="modal fade" id="modalGantiPasswordAwal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                    <div class="modal-header bg-danger-subtle border-bottom-0 pb-2">
                        <div class="d-flex align-items-center gap-2 text-danger">
                            <i class="bi bi-shield-exclamation fs-4"></i>
                            <h6 class="modal-title fw-bold mb-0">Peringatan: Wajib Ganti Password Awal</h6>
                        </div>
                    </div>

                    <form action="/profil/password-awal-demo" method="POST" autocomplete="off">
                        @csrf
                        <div class="modal-body pt-2 small">
                            <div class="alert alert-danger py-2 px-3 rounded-3 mb-3 d-flex align-items-start gap-2">
                                <i class="bi bi-exclamation-octagon-fill mt-0.5 flex-shrink-0"></i>
                                <span>Akun Anda masih memakai password bawaan (<strong>{{ Auth::user()->nim_nip }}</strong>). Selama belum diganti, peringatan ini akan muncul setiap kali Anda login.</span>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold text-dark">Password Baru</label>
                                <input type="password" name="new_password" class="form-control" autocomplete="new-password" placeholder="Minimal 8 karakter" minlength="8" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label fw-semibold text-dark">Konfirmasi Password Baru</label>
                                <input type="password" name="new_password_confirmation" class="form-control" autocomplete="new-password" placeholder="Ulangi password baru" minlength="8" required>
                            </div>
                        </div>

                        <div class="modal-footer bg-light border-top d-flex justify-content-between align-items-center">
                            <button type="button" class="btn btn-outline-danger btn-sm fw-semibold" data-bs-dismiss="modal">
                                <i class="bi bi-x-circle me-1"></i> Abaikan
                            </button>
                            <button type="submit" class="btn btn-danger btn-sm fw-semibold px-4">
                                <i class="bi bi-check-lg me-1"></i> Simpan Password Baru
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const modalEl = document.getElementById('modalGantiPasswordAwal');
                if (modalEl && typeof bootstrap !== 'undefined') {
                    const modalPassword = bootstrap.Modal.getOrCreateInstance(modalEl);
                    modalPassword.show();
                }
            });
        </script>
    @endif

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>