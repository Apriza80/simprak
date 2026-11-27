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
    @if (session('success'))
        <div class="alert alert-success py-2 px-3 small rounded-3 d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-check-circle-fill"></i>
            <span>{{ session('success') }}</span>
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
            <!-- Baris 1: Dosen (Status Aktif) -->
            <div class="list-group-item p-3 d-flex flex-wrap justify-content-between align-items-center gap-3 akun-row" data-role="Dosen">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-primary-subtle text-primary fw-bold d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; font-size: 0.85rem;">
                        IA
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="fw-bold text-dark small">Irwan Alnarus Kautsar, Ph.D</span>
                            <span class="badge bg-primary-subtle text-primary" style="font-size: 0.7rem;">Dosen</span>
                            <span class="badge bg-success-subtle text-success" style="font-size: 0.68rem;">
                                <i class="bi bi-circle-fill me-1" style="font-size: 0.45rem;"></i>Aktif
                            </span>
                        </div>
                        <div class="text-muted" style="font-size: 0.78rem;">NIP: 214318 &bull; irwan@umsida.ac.id</div>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2 ms-auto">
                    <form action="/laboran/akun/reset-demo" method="POST" class="m-0">
                        @csrf
                        <input type="hidden" name="nama" value="Irwan Alnarus Kautsar, Ph.D">
                        <input type="hidden" name="identitas" value="214318">
                        <button type="submit" class="btn btn-outline-secondary btn-sm fw-medium" onclick="return confirm('Reset password ke NIP (214318)?')">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> Reset Password
                        </button>
                    </form>
                    <form action="/laboran/akun/toggle-status-demo" method="POST" class="m-0">
                        @csrf
                        <input type="hidden" name="nama" value="Irwan Alnarus Kautsar, Ph.D">
                        <input type="hidden" name="status_baru" value="dinonaktifkan">
                        <button type="submit" class="btn btn-outline-danger btn-sm fw-medium" onclick="return confirm('Nonaktifkan akun Dosen ini? Pengguna tidak akan bisa login.')">
                            <i class="bi bi-person-slash me-1"></i> Nonaktifkan
                        </button>
                    </form>
                </div>
            </div>

            <!-- Baris 2: Aslab (Status Aktif) -->
            <div class="list-group-item p-3 d-flex flex-wrap justify-content-between align-items-center gap-3 akun-row" data-role="Aslab">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-success-subtle text-success fw-bold d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; font-size: 0.85rem;">
                        AD
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="fw-bold text-dark small">Aira Diandra Zanazubir M.</span>
                            <span class="badge bg-success-subtle text-success" style="font-size: 0.7rem;">Aslab</span>
                            <span class="badge bg-success-subtle text-success" style="font-size: 0.68rem;">
                                <i class="bi bi-circle-fill me-1" style="font-size: 0.45rem;"></i>Aktif
                            </span>
                        </div>
                        <div class="text-muted" style="font-size: 0.78rem;">NIM: 231080200014 &bull; +62 857 2296-0077</div>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2 ms-auto">
                    <form action="/laboran/akun/reset-demo" method="POST" class="m-0">
                        @csrf
                        <input type="hidden" name="nama" value="Aira Diandra Zanazubir M.">
                        <input type="hidden" name="identitas" value="231080200014">
                        <button type="submit" class="btn btn-outline-secondary btn-sm fw-medium" onclick="return confirm('Reset password ke NIM (231080200014)?')">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> Reset Password
                        </button>
                    </form>
                    <form action="/laboran/akun/toggle-status-demo" method="POST" class="m-0">
                        @csrf
                        <input type="hidden" name="nama" value="Aira Diandra Zanazubir M.">
                        <input type="hidden" name="status_baru" value="dinonaktifkan">
                        <button type="submit" class="btn btn-outline-danger btn-sm fw-medium" onclick="return confirm('Nonaktifkan akun Aslab ini?')">
                            <i class="bi bi-person-slash me-1"></i> Nonaktifkan
                        </button>
                    </form>
                </div>
            </div>

            <!-- Baris 3: Aslab 2 -->
            <div class="list-group-item p-3 d-flex flex-wrap justify-content-between align-items-center gap-3 akun-row" data-role="Aslab">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-success-subtle text-success fw-bold d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; font-size: 0.85rem;">
                        MU
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="fw-bold text-dark small">M Ubaidillah Dahlan</span>
                            <span class="badge bg-success-subtle text-success" style="font-size: 0.7rem;">Aslab</span>
                            <span class="badge bg-success-subtle text-success" style="font-size: 0.68rem;">
                                <i class="bi bi-circle-fill me-1" style="font-size: 0.45rem;"></i>Aktif
                            </span>
                        </div>
                        <div class="text-muted" style="font-size: 0.78rem;">NIM: 231080200042 &bull; +62 812 3456-7890</div>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2 ms-auto">
                    <form action="/laboran/akun/reset-demo" method="POST" class="m-0">
                        @csrf
                        <input type="hidden" name="nama" value="M Ubaidillah Dahlan">
                        <input type="hidden" name="identitas" value="231080200042">
                        <button type="submit" class="btn btn-outline-secondary btn-sm fw-medium" onclick="return confirm('Reset password ke NIM (231080200042)?')">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> Reset Password
                        </button>
                    </form>
                    <form action="/laboran/akun/toggle-status-demo" method="POST" class="m-0">
                        @csrf
                        <input type="hidden" name="nama" value="M Ubaidillah Dahlan">
                        <input type="hidden" name="status_baru" value="dinonaktifkan">
                        <button type="submit" class="btn btn-outline-danger btn-sm fw-medium" onclick="return confirm('Nonaktifkan akun Aslab ini?')">
                            <i class="bi bi-person-slash me-1"></i> Nonaktifkan
                        </button>
                    </form>
                </div>
            </div>

            <!-- Baris 4: Mahasiswa (Status Aktif) -->
            <div class="list-group-item p-3 d-flex flex-wrap justify-content-between align-items-center gap-3 akun-row" data-role="Mahasiswa">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-secondary-subtle text-secondary fw-bold d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; font-size: 0.85rem;">
                        AS
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="fw-bold text-dark small">ALANG SATRIO WICAKSONO</span>
                            <span class="badge bg-secondary-subtle text-secondary" style="font-size: 0.7rem;">Mahasiswa</span>
                            <span class="badge bg-success-subtle text-success" style="font-size: 0.68rem;">
                                <i class="bi bi-circle-fill me-1" style="font-size: 0.45rem;"></i>Aktif
                            </span>
                        </div>
                        <div class="text-muted" style="font-size: 0.78rem;">NIM: 261080200008 &bull; Kelas 1/A1</div>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2 ms-auto">
                    <form action="/laboran/akun/reset-demo" method="POST" class="m-0">
                        @csrf
                        <input type="hidden" name="nama" value="ALANG SATRIO WICAKSONO">
                        <input type="hidden" name="identitas" value="261080200008">
                        <button type="submit" class="btn btn-outline-secondary btn-sm fw-medium" onclick="return confirm('Reset password mahasiswa ini kembali ke NIM (261080200008)?')">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> Reset ke NIM
                        </button>
                    </form>
                    <form action="/laboran/akun/toggle-status-demo" method="POST" class="m-0">
                        @csrf
                        <input type="hidden" name="nama" value="ALANG SATRIO WICAKSONO">
                        <input type="hidden" name="status_baru" value="dinonaktifkan">
                        <button type="submit" class="btn btn-outline-danger btn-sm fw-medium" onclick="return confirm('Nonaktifkan akun mahasiswa ini?')">
                            <i class="bi bi-person-slash me-1"></i> Nonaktifkan
                        </button>
                    </form>
                </div>
            </div>

            <!-- Baris 5: Mahasiswa (Status Nonaktif) -->
            <div class="list-group-item p-3 d-flex flex-wrap justify-content-between align-items-center gap-3 bg-light-subtle akun-row" data-role="Mahasiswa">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-danger-subtle text-danger fw-bold d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; font-size: 0.85rem;">
                        GP
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="fw-bold text-secondary small">GALA PRIMA</span>
                            <span class="badge bg-secondary-subtle text-secondary" style="font-size: 0.7rem;">Mahasiswa</span>
                            <span class="badge bg-danger-subtle text-danger" style="font-size: 0.68rem;">
                                <i class="bi bi-slash-circle me-1"></i>Nonaktif
                            </span>
                        </div>
                        <div class="text-muted" style="font-size: 0.78rem;">NIM: 261080200019 &bull; Kelas 1/A1</div>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2 ms-auto">
                    <form action="/laboran/akun/toggle-status-demo" method="POST" class="m-0">
                        @csrf
                        <input type="hidden" name="nama" value="GALA PRIMA">
                        <input type="hidden" name="status_baru" value="diaktifkan kembali">
                        <button type="submit" class="btn btn-success btn-sm fw-medium" onclick="return confirm('Aktifkan kembali akses login akun ini?')">
                            <i class="bi bi-person-check me-1"></i> Aktifkan
                        </button>
                    </form>
                </div>
            </div>

            <!-- Baris 6: Mahasiswa 3 (Untuk Simulasi Multi-Halaman Pagination) -->
            <div class="list-group-item p-3 d-flex flex-wrap justify-content-between align-items-center gap-3 akun-row" data-role="Mahasiswa">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-secondary-subtle text-secondary fw-bold d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; font-size: 0.85rem;">
                        RN
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="fw-bold text-dark small">RISKY NENDRA ARDIAN SYAH</span>
                            <span class="badge bg-secondary-subtle text-secondary" style="font-size: 0.7rem;">Mahasiswa</span>
                            <span class="badge bg-success-subtle text-success" style="font-size: 0.68rem;">
                                <i class="bi bi-circle-fill me-1" style="font-size: 0.45rem;"></i>Aktif
                            </span>
                        </div>
                        <div class="text-muted" style="font-size: 0.78rem;">NIM: 261080200011 &bull; Kelas 1/A1</div>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2 ms-auto">
                    <form action="/laboran/akun/reset-demo" method="POST" class="m-0">
                        @csrf
                        <input type="hidden" name="nama" value="RISKY NENDRA ARDIAN SYAH">
                        <input type="hidden" name="identitas" value="261080200011">
                        <button type="submit" class="btn btn-outline-secondary btn-sm fw-medium" onclick="return confirm('Reset password mahasiswa ini kembali ke NIM (261080200011)?')">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> Reset ke NIM
                        </button>
                    </form>
                    <form action="/laboran/akun/toggle-status-demo" method="POST" class="m-0">
                        @csrf
                        <input type="hidden" name="nama" value="RISKY NENDRA ARDIAN SYAH">
                        <input type="hidden" name="status_baru" value="dinonaktifkan">
                        <button type="submit" class="btn btn-outline-danger btn-sm fw-medium" onclick="return confirm('Nonaktifkan akun mahasiswa ini?')">
                            <i class="bi bi-person-slash me-1"></i> Nonaktifkan
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Footer Pagination (Responsif HP & Laptop) -->
        <div class="p-3 bg-light border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
            <small class="text-secondary" id="infoPaginationAkun">Menampilkan 1–5 dari 6 akun</small>
            <nav aria-label="Navigasi Halaman Akun">
                <ul class="pagination pagination-sm mb-0" id="paginationAkun"></ul>
            </nav>
        </div>
    </div>

    <script>
        let selectedRole = 'all';
        let currentPage = 1;
        const rowsPerPage = 15; // Nanti saat pakai database Laravel, diganti User::paginate(15)
        const cariAkunInput = document.getElementById('cariAkun');
        const paginationContainer = document.getElementById('paginationAkun');
        const infoPagination = document.getElementById('infoPaginationAkun');

        function renderAkunTable() {
            const keyword = cariAkunInput.value.toLowerCase();
            const allRows = Array.from(document.querySelectorAll('.akun-row'));

            // 1. Filter berdasarkan role & kata kunci
            const filteredRows = allRows.filter(row => {
                const matchRole = (selectedRole === 'all' || row.getAttribute('data-role') === selectedRole);
                const matchText = row.innerText.toLowerCase().includes(keyword);
                return matchRole && matchText;
            });

            // 2. Hitung total halaman
            const totalItems = filteredRows.length;
            const totalPages = Math.max(1, Math.ceil(totalItems / rowsPerPage));
            if (currentPage > totalPages) currentPage = totalPages;

            const startIdx = (currentPage - 1) * rowsPerPage;
            const endIdx = startIdx + rowsPerPage;

            // 3. Sembunyikan semua dulu, lalu tampilkan yang masuk halaman aktif
            allRows.forEach(row => row.classList.add('d-none'));
            filteredRows.slice(startIdx, endIdx).forEach(row => row.classList.remove('d-none'));

            // 4. Update teks info jumlah data
            if (totalItems === 0) {
                infoPagination.textContent = 'Tidak ada akun yang cocok';
            } else {
                const showFrom = startIdx + 1;
                const showTo = Math.min(endIdx, totalItems);
                infoPagination.textContent = `Menampilkan ${showFrom}–${showTo} dari ${totalItems} akun`;
            }

            // 5. Render tombol nomor halaman
            paginationContainer.innerHTML = '';

            // Tombol Prev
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

            // Tombol Angka Halaman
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

            // Tombol Next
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

        // Event klik Tab Role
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

        // Event ketik pencarian
        cariAkunInput.addEventListener('keyup', function () {
            currentPage = 1;
            renderAkunTable();
        });

        // Jalankan pertama kali saat halaman dibuka
        renderAkunTable();
    </script>
@endsection