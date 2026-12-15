@extends('layouts.app')

@section('title', 'Tambah Akun - SIMPRAK')
@section('page-title', 'Tambah Akun')
@section('role-badge', 'Laboran')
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
    <a href="/laboran/akun" class="nav-menu-link active">
        <i class="bi bi-person-gear"></i>
        <span>Kelola Akun</span>
    </a>
@endsection

@section('content')
    <div class="mb-3">
        <a href="/laboran/akun" class="btn btn-light border btn-sm fw-semibold">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Kelola Akun
        </a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-4 mb-3 small" role="alert">
            <div class="fw-medium">{{ $errors->first() }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    <div class="card-simprak p-3 p-md-4" style="max-width: 680px;">
        <div class="border-bottom pb-3 mb-4">
            <h6 class="fw-bold text-dark mb-1">Tambah Akun Dosen / Aslab</h6>
            <p class="text-secondary small mb-0">Daftarkan akun sebelum atau sesudah import jadwal agar otomatis terhubung. Password awal otomatis sama dengan NIP / NIM jika dikosongkan.</p>
        </div>

        <form action="{{ route('laboran.akun.simpan') }}" method="POST" autocomplete="off" class="small">
            @csrf
            <div class="row g-3">
                <!-- Pilihan Role (Hanya Aslab & Dosen) -->
                <div class="col-12">
                    <label for="pilihRoleBaru" class="form-label fw-semibold text-dark">Peran (Role)</label>
                    <select id="pilihRoleBaru" name="role" class="form-select fw-medium" required>
                        <option value="aslab" {{ old('role', 'aslab') === 'aslab' ? 'selected' : '' }}>Asisten Laboratorium (Aslab)</option>
                        <option value="dosen" {{ old('role') === 'dosen' ? 'selected' : '' }}>Dosen Pengampu</option>
                    </select>
                </div>

                <!-- Identitas Nomor Induk (Label berubah otomatis: NIM / NIP) -->
                <div class="col-12 col-md-6">
                    <label for="inputIdentitas" id="labelIdentitas" class="form-label fw-semibold text-dark">NIM Aslab (Username Login)</label>
                    <input type="text" id="inputIdentitas" name="nim_nip" value="{{ old('nim_nip') }}" class="form-control" autocomplete="new-password" placeholder="Contoh: 231080200014" required>
                </div>

                <!-- Nama Lengkap -->
                <div class="col-12 col-md-6">
                    <label for="inputNama" id="labelNama" class="form-label fw-semibold text-dark">Nama Lengkap Aslab</label>
                    <input type="text" id="inputNama" name="name" value="{{ old('name') }}" class="form-control" placeholder="Contoh: Aira Diandra Zanazubir M." required>
                </div>

                <!-- FIELD KHUSUS ASLAB -->
                <div class="col-12 col-md-6 field-role field-aslab">
                    <label class="form-label fw-semibold text-dark">No. WhatsApp Aktif <span class="text-danger">*</span></label>
                    <input type="text" name="no_hp" value="{{ old('no_hp') }}" class="form-control" placeholder="+62 857-xxxx-xxxx">
                    <div class="form-text" style="font-size: 0.72rem;">Dipakai untuk tombol hubungi Aslab pada halaman jadwal.</div>
                </div>
                <div class="col-12 col-md-6 field-role field-aslab">
                    <label class="form-label fw-semibold text-dark">Angkatan / Semester (Opsional)</label>
                    <input type="text" name="angkatan" value="{{ old('angkatan') }}" class="form-control" placeholder="Contoh: 2023 / Semester 5">
                </div>

                <!-- FIELD KHUSUS DOSEN -->
                <div class="col-12 col-md-6 field-role field-dosen d-none">
                    <label class="form-label fw-semibold text-dark">Email Akademik (Opsional)</label>
                    <input type="email" name="email" value="{{ old('email') }}" class="form-control" placeholder="nama@umsida.ac.id">
                </div>
                <div class="col-12 col-md-6 field-role field-dosen d-none">
                    <label class="form-label fw-semibold text-dark">No. WhatsApp (Opsional)</label>
                    <input type="text" name="no_hp_dosen" value="{{ old('no_hp_dosen') }}" class="form-control" placeholder="+62 812-xxxx-xxxx">
                </div>

                <!-- Password Awal -->
                <div class="col-12">
                    <label class="form-label fw-semibold text-dark">Password Awal (Opsional)</label>
                    <input type="password" name="password" class="form-control" autocomplete="new-password" placeholder="Kosongkan agar otomatis sama dengan NIP / NIM">
                </div>

                <!-- Tombol Aksi -->
                <div class="col-12 pt-3 border-top d-flex flex-column-reverse flex-sm-row justify-content-end gap-2">
                    <a href="/laboran/akun" class="btn btn-light border px-4 fw-semibold">Batal</a>
                    <button type="submit" class="btn btn-primary px-4 fw-semibold">
                        <i class="bi bi-check-lg me-1"></i> Simpan Akun
                    </button>
                </div>
            </div>
        </form>
    </div>

    <script>
        const pilihRoleBaru = document.getElementById('pilihRoleBaru');
        const labelIdentitas = document.getElementById('labelIdentitas');
        const inputIdentitas = document.getElementById('inputIdentitas');
        const labelNama = document.getElementById('labelNama');
        const inputNama = document.getElementById('inputNama');

        function sesuaikanFormRole() {
            const role = pilihRoleBaru.value;

            document.querySelectorAll('.field-role').forEach(el => el.classList.add('d-none'));
            document.querySelectorAll('.field-' + role).forEach(el => el.classList.remove('d-none'));

            if (role === 'dosen') {
                labelIdentitas.textContent = 'NIP / NIDN Dosen (Username Login)';
                inputIdentitas.placeholder = 'Contoh: 214318';
                labelNama.textContent = 'Nama Lengkap & Gelar';
                inputNama.placeholder = 'Contoh: Irwan Alnarus Kautsar, Ph.D';
            } else {
                labelIdentitas.textContent = 'NIM Aslab (Username Login)';
                inputIdentitas.placeholder = 'Contoh: 231080200014';
                labelNama.textContent = 'Nama Lengkap Aslab';
                inputNama.placeholder = 'Contoh: Aira Diandra Zanazubir M.';
            }
        }

        pilihRoleBaru.addEventListener('change', sesuaikanFormRole);
        sesuaikanFormRole();
    </script>
@endsection