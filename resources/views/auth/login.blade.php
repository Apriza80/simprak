<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - SIMPRAK</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <script>
        (function () {
            const saved = localStorage.getItem('simprak_theme');
            const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
            const theme = saved || (prefersDark ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>
    <style>
        :root[data-theme="light"] {
            --panel-bg: #ffffff;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --line-color: #cbd5e1;
            --accent-bar-1: #f59e0b;
            --accent-bar-2: #1d4ed8;
            --btn-bg: #0f2c73;
            --btn-hover: #0a1f54;
            --btn-text: #ffffff;
            --edge-accent: #f59e0b;
            --fade-desktop: linear-gradient(90deg, rgba(255,255,255,0) 56%, rgba(255,255,255,0.72) 82%, #ffffff 100%);
            --fade-mobile: linear-gradient(180deg, rgba(15,23,42,0.08) 0%, rgba(255,255,255,0.35) 65%, #ffffff 100%);
            --hero-img: url('/images/fotolab-siang.png');
            --hero-filter: brightness(1.02) contrast(1.04) saturate(1.05);
            --hero-tint: rgba(255, 255, 255, 0);
        }

        :root[data-theme="dark"] {
            --panel-bg: #061129;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --line-color: #24375c;
            --accent-bar-1: #f59e0b;
            --accent-bar-2: #3b82f6;
            --btn-bg: #ffffff;
            --btn-hover: #e2e8f0;
            --btn-text: #061129;
            --edge-accent: #eab308;
            --fade-desktop: linear-gradient(90deg, rgba(6,17,41,0) 52%, rgba(6,17,41,0.78) 82%, #061129 100%);
            --fade-mobile: linear-gradient(180deg, rgba(6,17,41,0.12) 0%, rgba(6,17,41,0.45) 65%, #061129 100%);
            --hero-img: url('/images/fotolab-malam.jpeg');
            --hero-filter: brightness(1) contrast(1.04);
            --hero-tint: rgba(6, 17, 41, 0.08);
        }
    

        * {
            box-sizing: border-box;
        }

        html, body {
            margin: 0;
            padding: 0;
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: var(--panel-bg);
            color: var(--text-main);
            min-height: 100dvh;
        }

        .login-wrap {
            display: flex;
            flex-direction: column;
            min-height: 100dvh;
            position: relative;
        }

        /* Foto gedung: di HP jadi banner atas (tidak gepeng), di desktop penuh kiri */
        .hero-section {
            position: relative;
            width: 100%;
            height: 220px;
            flex-shrink: 0;
            overflow: hidden;
            background-color: #0f172a;
        }

        .hero-bg {
            position: absolute;
            inset: 0;
            background-image: var(--hero-img);
            background-size: cover;
            background-position: 22% center;
            background-repeat: no-repeat;
            filter: var(--hero-filter);
            transition: filter 0.3s ease;
        }

        .hero-tint {
            position: absolute;
            inset: 0;
            background: var(--hero-tint);
            pointer-events: none;
            transition: background 0.3s ease;
        }

        .hero-overlay {
            position: absolute;
            inset: 0;
            background: var(--fade-mobile);
            pointer-events: none;
        }

        .form-section {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--panel-bg);
            padding: 1.25rem 1.35rem 2.25rem;
            position: relative;
        }

        .form-inner {
            width: 100%;
            max-width: 390px;
        }

        /* Toggle siang/malam seperti referensi */
        .theme-switch {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.25rem 0.55rem;
            border-radius: 999px;
            border: 1px solid var(--line-color);
            background: transparent;
            cursor: pointer;
        }

        .theme-track {
            width: 30px;
            height: 16px;
            border-radius: 999px;
            background: #cbd5e1;
            position: relative;
            transition: background-color 0.2s ease;
        }

        .theme-track::after {
            content: '';
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #f59e0b;
            position: absolute;
            top: 2px;
            left: 2px;
            transition: transform 0.2s ease;
        }

        :root[data-theme="dark"] .theme-track {
            background: #334155;
        }

        :root[data-theme="dark"] .theme-track::after {
            transform: translateX(14px);
        }

        .brand-title {
            font-weight: 700;
            font-size: 1.45rem;
            line-height: 1.1;
            letter-spacing: 0.02em;
        }

        .brand-sub {
            font-size: 0.68rem;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            color: var(--text-muted);
            margin-top: 0.25rem;
        }

        .heading-bar {
            display: flex;
            gap: 0.25rem;
            width: 56px;
            height: 3px;
            margin-bottom: 1.35rem;
        }

        .heading-bar span:first-child {
            flex: 1.2;
            background: var(--accent-bar-1);
            border-radius: 999px;
        }

        .heading-bar span:last-child {
            flex: 1;
            background: var(--accent-bar-2);
            border-radius: 999px;
        }

        .field-label {
            display: block;
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--text-muted);
            margin-bottom: 0.15rem;
        }

        .line-input {
            width: 100%;
            min-height: 44px;
            border: 0;
            border-bottom: 1.5px solid var(--line-color);
            background: transparent;
            color: var(--text-main);
            font-size: 0.94rem;
            padding: 0.55rem 2.25rem 0.55rem 0;
            outline: none;
            transition: border-color 0.2s ease;
        }

        .line-input::placeholder {
            color: var(--text-muted);
            opacity: 0.75;
        }

        .line-input:focus {
            border-bottom-color: #2563eb;
        }

        /* Rapikan autofill browser agar tetap menyatu di mode siang/malam */
        .line-input:-webkit-autofill,
        .line-input:-webkit-autofill:hover,
        .line-input:-webkit-autofill:focus {
            -webkit-text-fill-color: var(--text-main);
            -webkit-box-shadow: 0 0 0px 1000px var(--panel-bg) inset;
            transition: background-color 5000s ease-in-out 0s;
        }

        .btn-masuk {
            width: 100%;
            min-height: 46px;
            border: 0;
            border-radius: 6px;
            background: var(--btn-bg);
            color: var(--btn-text);
            font-weight: 600;
            font-size: 0.95rem;
            transition: background-color 0.2s ease;
        }

        .btn-masuk:hover {
            background: var(--btn-hover);
        }

        .footer-caption {
            margin-top: 1.5rem;
            font-size: 0.78rem;
            color: var(--text-muted);
        }

        @media (min-width: 992px) {
            .login-wrap {
                flex-direction: row;
            }

            .hero-section {
                width: 63%;
                height: 100dvh;
                position: sticky;
                top: 0;
            }

            .hero-bg {
                background-position: center center;
            }

            .hero-overlay {
                background: var(--fade-desktop);
            }

            .form-section {
                width: 37%;
                padding: 2.5rem 3.25rem;
                border-right: 4px solid var(--edge-accent);
            }
        }
    </style>
</head>
<body>
    <div class="login-wrap">
        <div class="hero-section" role="img" aria-label="Gedung Laboratorium">
            <div class="hero-bg"></div>
            <div class="hero-tint"></div>
            <div class="hero-overlay"></div>
        </div>

        <div class="form-section">
            <div class="form-inner">
                <div class="mb-4">
                    <button type="button" class="theme-switch" id="themeToggle" aria-label="Ganti tema siang atau malam">
                        <i class="bi bi-brightness-high-fill text-warning small"></i>
                        <span class="theme-track"></span>
                        <i class="bi bi-moon-stars-fill text-secondary small"></i>
                    </button>
                </div>

                <div class="mb-4">
                    <div class="brand-title">SIMPRAK</div>
                    <div class="brand-sub">Laboratory Center</div>
                </div>

                <h1 class="h3 fw-bold mb-2">Masuk</h1>
                <div class="heading-bar">
                    <span></span>
                    <span></span>
                </div>

                @if ($errors->any())
                    @php
                        $isDeactivatedError = str_contains(strtolower($errors->first('login_id') ?? $errors->first()), 'dinonaktifkan');
                    @endphp
                    <div class="alert {{ $isDeactivatedError ? 'alert-warning text-dark' : 'alert-danger' }} py-2 px-3 small rounded-2 mb-3">
                        @if ($isDeactivatedError)
                            Akun sedang dinonaktifkan, hubungi Laboran atau orang terkait.
                        @else
                            @foreach ($errors->all() as $error)
                                <div class="{{ !$loop->last ? 'mb-1' : '' }}">{{ $error }}</div>
                            @endforeach
                        @endif
                    </div>
                @endif

                @if (session('status'))
                    <div class="alert alert-success py-2 px-3 small rounded-2 mb-3">
                        {{ session('status') }}
                    </div>
                @endif

                <form action="/login" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label for="login_id" class="field-label">NIM / NIP atau Email</label>
                        <input
                            type="text"
                            id="login_id"
                            name="login_id"
                            value="{{ old('login_id') }}"
                            class="line-input @error('login_id') border-danger @enderror"
                            placeholder="Masukkan NIM atau username"
                            autocomplete="username"
                            required
                            autofocus
                        >
                    </div>

                    <div class="mb-3">
                        <label for="password" class="field-label">Password</label>
                        <div class="position-relative">
                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="line-input @error('password') border-danger @enderror"
                                placeholder="Masukkan password"
                                autocomplete="current-password"
                                required
                            >
                            <button
                                type="button"
                                id="togglePassword"
                                class="btn btn-link position-absolute end-0 top-50 translate-middle-y p-0 text-decoration-none"
                                style="color: var(--text-muted);"
                                aria-label="Tampilkan Password"
                            >
                                <i class="bi bi-eye" id="toggleIcon"></i>
                            </button>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div class="form-check m-0">
                            <input class="form-check-input" type="checkbox" id="remember" name="remember">
                            <label class="form-check-label small" style="color: var(--text-muted);" for="remember">Ingat saya</label>
                        </div>
                        <span class="small" style="color: var(--text-muted);">4 Role</span>
                    </div>

                    <button type="submit" class="btn-masuk">Masuk</button>
                </form>

                <div class="footer-caption">
                    Laboratorium Teknik Informatika &bull; UMSIDA
                </div>
            </div>
        </div>
    </div>

    <script>
        const rootEl = document.documentElement;
        const themeToggle = document.getElementById('themeToggle');

        themeToggle.addEventListener('click', function () {
            const nextTheme = rootEl.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            rootEl.setAttribute('data-theme', nextTheme);
            localStorage.setItem('simprak_theme', nextTheme);
        });

        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        const toggleIcon = document.getElementById('toggleIcon');

        togglePassword.addEventListener('click', function () {
            const isPassword = passwordInput.getAttribute('type') === 'password';
            passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
            toggleIcon.classList.toggle('bi-eye', !isPassword);
            toggleIcon.classList.toggle('bi-eye-slash', isPassword);
        });
    </script>
</body>
</html>