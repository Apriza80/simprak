<a href="{{ url('/mahasiswa') }}"
   class="nav-menu-link {{ request()->is('mahasiswa') ? 'active' : '' }}">
    <i class="bi bi-grid-1x2-fill"></i>
    <span>Dashboard</span>
</a>

<a href="{{ url('/mahasiswa/praktikum') }}"
   class="nav-menu-link {{ request()->is('mahasiswa/praktikum*') ? 'active' : '' }}">
    <i class="bi bi-calendar3"></i>
    <span>Jadwal Praktikum</span>
</a>

<a href="{{ url('/mahasiswa/penilaian') }}"
   class="nav-menu-link {{ request()->is('mahasiswa/penilaian*') ? 'active' : '' }}">
    <i class="bi bi-file-earmark-check"></i>
    <span>Laporan & Penilaian</span>
</a>

<a href="{{ url('/mahasiswa/pindah') }}"
   class="nav-menu-link {{ request()->is('mahasiswa/pindah*') ? 'active' : '' }}">
    <i class="bi bi-arrow-left-right"></i>
    <span>Pindah Kelompok</span>
</a>

<a href="{{ url('/mahasiswa/masukan') }}"
   class="nav-menu-link {{ request()->is('mahasiswa/masukan*') ? 'active' : '' }}">
    <i class="bi bi-chat-square-text"></i>
    <span>Kritik & Saran</span>
</a>