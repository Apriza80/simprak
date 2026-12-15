<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - SIMPRAK</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #1d4ed8;
            --primary-hover: #1e40af;
            --bg-surface: #f4f7fb;
        }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: linear-gradient(135deg, #eef2ff 0%, #f8fafc 50%, #e0e7ff 100%);
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        .login-card {
            width: 100%;
            max-width: 420px;
            background: #ffffff;
            border-radius: 18px;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.08);
            border: 1px solid rgba(226, 232, 240, 0.8);
            overflow: hidden;
        }
        .brand-badge {
            width: 54px;
            height: 54px;
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: #ffffff;
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            box-shadow: 0 6px 16px rgba(29, 78, 216, 0.25);
        }
        .form-control {
            padding: 0.72rem 0.95rem;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            font-size: 0.95rem;
            min-height: 46px;
        }
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(29, 78, 216, 0.15);
        }
        .input-group-text {
            border-radius: 10px;
            background-color: #f8fafc;
            border-color: #cbd5e1;
            color: #64748b;
        }
        .btn-primary-simprak {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: #ffffff;
            padding: 0.75rem;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.95rem;
            min-height: 48px;
            transition: all 0.2s ease;
        }
        .btn-primary-simprak:hover {
            background-color: var(--primary-hover);
            border-color: var(--primary-hover);
            transform: translateY(-1px);
        }
        @media (max-width: 576px) {
            body {
                padding: 0.85rem;
            }
            .login-card {
                border-radius: 16px;
            }
            .card-body {
                padding: 1.75rem 1.35rem !important;
            }
        }
    </style>
</head>
<body>

    <div class="login-card">
        <div class="card-body p-4 p-sm-5">
            <div class="text-center mb-4">
                <div class="brand-badge mb-3">
                    <i class="bi bi-cpu-fill"></i>
                </div>
                <h4 class="fw-bold text-dark mb-1">SIMPRAK</h4>
                <p class="text-secondary small mb-0">Sistem Informasi Manajemen Praktikum</p>
            </div>

            @if ($errors->any())
                @php
                    $isDeactivatedError = str_contains(strtolower($errors->first('login_id') ?? $errors->first()), 'dinonaktifkan');
                @endphp
                <div class="alert {{ $isDeactivatedError ? 'alert-warning text-dark' : 'alert-danger' }} py-2 px-3 small rounded-3 d-flex align-items-start gap-2 mb-3">
                    <i class="bi {{ $isDeactivatedError ? 'bi-slash-circle-fill text-warning-emphasis mt-0.5' : 'bi-exclamation-circle-fill mt-0.5' }} flex-shrink-0"></i>
                    <div>
                        @if ($isDeactivatedError)
                            <div class="fw-semibold">Akun sedang dinonaktifkan, hubungi Laboran atau orang terkait.</div>
                        @else
                            @foreach ($errors->all() as $error)
                                <div class="{{ !$loop->last ? 'mb-1' : '' }}">{{ $error }}</div>
                            @endforeach
                        @endif
                    </div>
                </div>
            @endif

            @if (session('status'))
                <div class="alert alert-success py-2 px-3 small rounded-3 d-flex align-items-start gap-2 mb-3">
                    <i class="bi bi-check-circle-fill mt-0.5 flex-shrink-0"></i>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            <form action="/login" method="POST">
                @csrf
                <div class="mb-3">
                    <label for="login_id" class="form-label fw-semibold small text-dark">NIM / NIP atau Email</label>
                    <div class="input-group">
                        <span class="input-group-text border-end-0"><i class="bi bi-person"></i></span>
                        <input type="text" id="login_id" name="login_id" value="{{ old('login_id') }}" class="form-control border-start-0 ps-1 @error('login_id') is-invalid @enderror" placeholder="Contoh: 241080200065" required autofocus>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label fw-semibold small text-dark">Password</label>
                    <div class="input-group">
                        <span class="input-group-text border-end-0"><i class="bi bi-lock"></i></span>
                        <input type="password" id="password" name="password" class="form-control border-start-0 border-end-0 ps-1 @error('password') is-invalid @enderror" placeholder="Masukkan password" required>
                        <button class="input-group-text border-start-0 bg-white" type="button" id="togglePassword" aria-label="Tampilkan Password">
                            <i class="bi bi-eye" id="toggleIcon"></i>
                        </button>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="remember" name="remember">
                        <label class="form-check-label small text-secondary" for="remember">Ingat saya</label>
                    </div>
                    <span class="badge bg-primary-subtle text-primary fw-medium">4 Role Terintegrasi</span>
                </div>

                <button type="submit" class="btn btn-primary-simprak w-100">
                    Masuk ke Sistem <i class="bi bi-arrow-right ms-1"></i>
                </button>
            </form>

            <div class="text-center mt-4 pt-3 border-top">
                <p class="text-muted mb-0" style="font-size: 0.78rem;">
                    Laboratorium Teknik Informatika &bull; Universitas Muhammadiyah Sidoarjo
                </p>
            </div>
        </div>
    </div>

    <script>
        const togglePassword = document.querySelector('#togglePassword');
        const passwordInput = document.querySelector('#password');
        const toggleIcon = document.querySelector('#toggleIcon');

        togglePassword.addEventListener('click', function () {
            const isPassword = passwordInput.getAttribute('type') === 'password';
            passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
            toggleIcon.classList.toggle('bi-eye');
            toggleIcon.classList.toggle('bi-eye-slash');
        });
    </script>
</body>
</html>