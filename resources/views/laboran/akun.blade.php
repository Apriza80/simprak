@extends('layouts.app')

@section('title', 'Kelola Akun - SIMPRAK')
@section('page-title', 'Kelola Akun')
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
    @php
        $daftarAkun = $users ?? \App\Models\User::orderBy('role')->orderBy('name')->get();
    @endphp

    @if (session('success'))
        <div class="alert alert-success py-2 px-3 small rounded-3 d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-check-circle-fill"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger py-2 px-3 small rounded-3 d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger py-2 px-3 small rounded-3 mb-3">
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Header & Tombol Tambah Dosen/Aslab -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h6 class="fw-bold text-dark mb-0">Daftar Akun Pengguna</h6>
            <small class="text-secondary">Akun yang dinonaktifkan tidak dapat login, namun data riwayat praktikum tetap tersimpan.</small>
        </div>
        <a href="/laboran/akun/tambah" class="btn btn-primary btn-sm fw-semibold px-3">
            <i class="bi bi-person-plus me-1"></i> Tambah Dosen / Aslab
        </a>
    </div>

    <!-- Container Utama Model List Bersih -->
    <div class="card-simprak overflow-hidden">
        <!-- Toolbar Atas: Tab Role + Kotak Pencarian -->
        <div class="p-3 bg-light border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex flex-wrap gap-1" id="roleTabGroup">
                <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold role-tab active" data-role="all">Semua</button>
                <button type="button" class="btn btn-light border btn-sm rounded-pill px-3 text-secondary fw-medium role-tab" data-role="Dosen">Dosen</button>
                <button type="button" class="btn btn-light border btn-sm rounded-pill px-3 text-secondary fw-medium role-tab" data-role="Aslab">Aslab</button>
                <button type="button" class="btn btn-light border btn-sm rounded-pill px-3 text-secondary fw-medium role-tab" data-role="Mahasiswa">Mahasiswa</button>
            </div>

            <div style="width: 100%; max-width: 260px;">
                <input type="text" id="cariAkun" class="form-control form-control-sm" placeholder="Cari nama atau NIP / NIM...">
            </div>
        </div>

        <!-- Baris Daftar Akun -->
        <div class="list-group list-group-flush" id="daftarAkunList">
            @forelse ($daftarAkun as $u)
                @php
                    $roleLabel = ucfirst($u->role);
                    $parts = preg_split('/\s+/', trim($u->name));
                    $inisial = strtoupper(substr($parts[0] ?? 'U', 0, 1) . substr($parts[1] ?? ($parts[0] ?? ''), 0, 1));
                    $isAktif = $u->is_active ?? true;
                    $badgeRoleClass = match ($u->role) {
                        'dosen' => 'bg-primary-subtle text-primary',
                        'aslab' => 'bg-success-subtle text-success',
                        'laboran' => 'bg-info-subtle text-info',
                        default => 'bg-secondary-subtle text-secondary',
                    };
                    $avatarClass = !$isAktif
                        ? 'bg-danger-subtle text-danger'
                        : match ($u->role) {
                            'dosen' => 'bg-primary-subtle text-primary',
                            'aslab' => 'bg-success-subtle text-success',
                            'laboran' => 'bg-info-subtle text-info',
                            default => 'bg-secondary-subtle text-secondary',
                        };
                    $labelIdentitas = match ($u->role) {
                        'dosen' => 'NIP',
                        'laboran' => 'NIP/ID',
                        default => 'NIM',
                    };
                    $labelReset = $u->role === 'mahasiswa' ? 'Reset ke NIM' : 'Reset Password';
                @endphp
                <div class="list-group-item p-3 d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 akun-row {{ !$isAktif ? 'bg-light-subtle' : '' }}" data-role="{{ $roleLabel }}">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle {{ $avatarClass }} fw-bold d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; font-size: 0.85rem;">
                            {{ $inisial }}
                        </div>
                        <div>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="fw-bold {{ $isAktif ? 'text-dark' : 'text-secondary' }} small">{{ $u->name }}</span>
                                <span class="badge {{ $badgeRoleClass }}" style="font-size: 0.7rem;">{{ $roleLabel }}</span>
                                @if ($isAktif)
                                    <span class="badge bg-success-subtle text-success" style="font-size: 0.68rem;">
                                        <i class="bi bi-circle-fill me-1" style="font-size: 0.45rem;"></i>Aktif
                                    </span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger" style="font-size: 0.68rem;">
                                        <i class="bi bi-slash-circle me-1"></i>Nonaktif
                                    </span>
                                @endif
                            </div>
                            <div class="text-muted" style="font-size: 0.78rem;">
                                {{ $labelIdentitas }}: {{ $u->nim_nip }}
                                @if ($u->email) &bull; {{ $u->email }} @elseif ($u->no_hp) &bull; {{ $u->no_hp }} @endif
                            </div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center flex-wrap gap-2 w-100 w-md-auto justify-content-start justify-content-md-end ms-md-auto">
                        <button
                            type="button"
                            class="btn btn-outline-primary btn-sm fw-medium btn-edit-akun"
                            data-bs-toggle="modal"
                            data-bs-target="#modalEditAkun"
                            data-id="{{ $u->id }}"
                            data-name="{{ e($u->name) }}"
                            data-nim-nip="{{ e($u->nim_nip) }}"
                            data-role="{{ e($u->role) }}"
                            data-no-hp="{{ e($u->no_hp ?? '') }}"
                            data-email="{{ e($u->email ?? '') }}"
                            title="Edit Akun"
                        >
                            <i class="bi bi-pencil me-1"></i> Edit
                        </button>

                        @if ($isAktif)
                            <form action="{{ route('laboran.akun.reset', $u->id) }}" method="POST" class="m-0">
                                @csrf
                                <button type="submit" class="btn btn-outline-secondary btn-sm fw-medium" onclick="return confirm('Reset password ke {{ $labelIdentitas }} ({{ $u->nim_nip }})?')">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i> {{ $labelReset }}
                                </button>
                            </form>
                            @if (auth()->id() !== $u->id)
                                <form action="{{ route('laboran.akun.toggle', $u->id) }}" method="POST" class="m-0">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-outline-danger btn-sm fw-medium" onclick="return confirm('Nonaktifkan akun ini? Pengguna tidak akan bisa login.')">
                                        <i class="bi bi-person-slash me-1"></i> Nonaktifkan
                                    </button>
                                </form>
                            @endif
                        @else
                            <form action="{{ route('laboran.akun.toggle', $u->id) }}" method="POST" class="m-0">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-success btn-sm fw-medium" onclick="return confirm('Aktifkan kembali akses login akun ini?')">
                                    <i class="bi bi-person-check me-1"></i> Aktifkan
                                </button>
                            </form>
                        @endif

                        @if (auth()->id() !== $u->id)
                            <form action="{{ route('laboran.akun.hapus', $u->id) }}" method="POST" class="m-0" onsubmit="return confirm('Hapus akun {{ addslashes($u->name) }} secara permanen?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-light border btn-sm text-danger fw-medium" title="Hapus Akun">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="list-group-item p-4 text-center text-secondary small">
                    Belum ada data akun pengguna di database.
                </div>
            @endforelse
        </div>

        <!-- Footer Pagination (Responsif HP & Laptop) -->
        <div class="p-3 bg-light border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
            <small class="text-secondary" id="infoPaginationAkun">Menampilkan data akun</small>
            <nav aria-label="Navigasi Halaman Akun">
                <ul class="pagination pagination-sm mb-0" id="paginationAkun"></ul>
            </nav>
        </div>
    </div>

    <!-- Modal Edit Akun -->
    <div class="modal fade" id="modalEditAkun" tabindex="-1" aria-labelledby="modalEditAkunLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <form id="formEditAkun" method="POST" action="">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h6 class="modal-title fw-bold" id="modalEditAkunLabel">
                            <i class="bi bi-pencil-square me-1 text-primary"></i> Edit Data Akun
                        </h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="editNamaAkun" class="form-label small fw-semibold">Nama Lengkap</label>
                            <input type="text" name="name" id="editNamaAkun" class="form-control form-control-sm" required>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-12 col-sm-6">
                                <label for="editNimNipAkun" class="form-label small fw-semibold">NIP / NIM</label>
                                <input type="text" name="nim_nip" id="editNimNipAkun" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label for="editRoleAkun" class="form-label small fw-semibold">Role</label>
                                <select name="role" id="editRoleAkun" class="form-select form-select-sm" required>
                                    <option value="laboran">Laboran</option>
                                    <option value="dosen">Dosen</option>
                                    <option value="aslab">Aslab</option>
                                    <option value="mahasiswa">Mahasiswa</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="editNoHpAkun" class="form-label small fw-semibold">No. HP / WhatsApp</label>
                            <input type="text" name="no_hp" id="editNoHpAkun" class="form-control form-control-sm" placeholder="Contoh: 085163024682 atau +62 851-6302-4682">
                        </div>
                        <div class="mb-0">
                            <label for="editEmailAkun" class="form-label small fw-semibold">Email (Opsional)</label>
                            <input type="email" name="email" id="editEmailAkun" class="form-control form-control-sm" placeholder="nama@email.com">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm fw-semibold px-3">
                            <i class="bi bi-check2 me-1"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        let selectedRole = 'all';
        let currentPage = 1;
        const rowsPerPage = 15;
        const cariAkunInput = document.getElementById('cariAkun');
        const paginationContainer = document.getElementById('paginationAkun');
        const infoPagination = document.getElementById('infoPaginationAkun');

        function renderAkunTable() {
            const keyword = cariAkunInput.value.toLowerCase();
            const allRows = Array.from(document.querySelectorAll('.akun-row'));

            const filteredRows = allRows.filter(row => {
                const matchRole = (selectedRole === 'all' || row.getAttribute('data-role') === selectedRole);
                const matchText = row.innerText.toLowerCase().includes(keyword);
                return matchRole && matchText;
            });

            const totalItems = filteredRows.length;
            const totalPages = Math.max(1, Math.ceil(totalItems / rowsPerPage));
            if (currentPage > totalPages) currentPage = totalPages;

            const startIdx = (currentPage - 1) * rowsPerPage;
            const endIdx = startIdx + rowsPerPage;

            allRows.forEach(row => row.classList.add('d-none'));
            filteredRows.slice(startIdx, endIdx).forEach(row => row.classList.remove('d-none'));

            if (totalItems === 0) {
                infoPagination.textContent = 'Tidak ada akun yang cocok';
            } else {
                const showFrom = startIdx + 1;
                const showTo = Math.min(endIdx, totalItems);
                infoPagination.textContent = `Menampilkan ${showFrom}–${showTo} dari ${totalItems} akun`;
            }

            paginationContainer.innerHTML = '';

            const prevLi = document.createElement('li');
            prevLi.className = `page-item ${currentPage === 1 ? 'disabled' : ''}`;
            prevLi.innerHTML = `<button class="page-link" type="button">&laquo;</button>`;
            prevLi.addEventListener('click', () => {
                if (currentPage > 1) {
                    currentPage--;
                    renderAkunTable();
                }
            });
            paginationContainer.appendChild(prevLi);

            for (let p = 1; p <= totalPages; p++) {
                const pageLi = document.createElement('li');
                pageLi.className = `page-item ${p === currentPage ? 'active' : ''}`;
                pageLi.innerHTML = `<button class="page-link" type="button">${p}</button>`;
                pageLi.addEventListener('click', () => {
                    currentPage = p;
                    renderAkunTable();
                });
                paginationContainer.appendChild(pageLi);
            }

            const nextLi = document.createElement('li');
            nextLi.className = `page-item ${currentPage === totalPages ? 'disabled' : ''}`;
            nextLi.innerHTML = `<button class="page-link" type="button">&raquo;</button>`;
            nextLi.addEventListener('click', () => {
                if (currentPage < totalPages) {
                    currentPage++;
                    renderAkunTable();
                }
            });
            paginationContainer.appendChild(nextLi);
        }

        document.querySelectorAll('.role-tab').forEach(btn => {
            btn.addEventListener('click', function () {
                document.querySelectorAll('.role-tab').forEach(b => {
                    b.classList.remove('btn-primary', 'fw-semibold', 'active');
                    b.classList.add('btn-light', 'border', 'text-secondary', 'fw-medium');
                });
                this.classList.remove('btn-light', 'border', 'text-secondary', 'fw-medium');
                this.classList.add('btn-primary', 'fw-semibold', 'active');

                selectedRole = this.getAttribute('data-role');
                currentPage = 1;
                renderAkunTable();
            });
        });

        cariAkunInput.addEventListener('keyup', function () {
            currentPage = 1;
            renderAkunTable();
        });

        document.querySelectorAll('.btn-edit-akun').forEach(btn => {
            btn.addEventListener('click', function () {
                const userId = this.getAttribute('data-id');
                const form = document.getElementById('formEditAkun');
                form.action = `/laboran/akun/${userId}`;

                document.getElementById('editNamaAkun').value = this.getAttribute('data-name') || '';
                document.getElementById('editNimNipAkun').value = this.getAttribute('data-nim-nip') || '';
                document.getElementById('editRoleAkun').value = this.getAttribute('data-role') || 'aslab';
                document.getElementById('editNoHpAkun').value = this.getAttribute('data-no-hp') || '';
                document.getElementById('editEmailAkun').value = this.getAttribute('data-email') || '';
            });
        });

        renderAkunTable();
    </script>
@endsection