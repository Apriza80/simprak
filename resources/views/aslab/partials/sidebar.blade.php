<a href="{{ route('aslab.dashboard') }}" class="nav-menu-link {{ request()->routeIs('aslab.dashboard') ? 'active' : '' }}">
    <i class="bi bi-grid-1x2-fill"></i>
    <span>Dashboard</span>
</a>
<a href="{{ route('aslab.kelompok') }}" class="nav-menu-link {{ request()->routeIs('aslab.kelompok') ? 'active' : '' }}">
    <i class="bi bi-people"></i>
    <span>Kelompok Binaan</span>
</a>
<a href="{{ route('aslab.penilaian') }}" class="nav-menu-link {{ request()->routeIs('aslab.penilaian*') && !request()->has('tab') ? 'active' : '' }}">
    <i class="bi bi-clipboard-check"></i>
    <span>Penilaian Laporan</span>
</a>
<a href="{{ route('aslab.penilaian', ['tab' => 'modul']) }}" class="nav-menu-link {{ request('tab') === 'modul' ? 'active' : '' }}">
    <i class="bi bi-journal-arrow-up"></i>
    <span>Modul &amp; Aturan</span>
</a>
<a href="{{ route('aslab.penilaian', ['tab' => 'absensi']) }}" class="nav-menu-link {{ request('tab') === 'absensi' ? 'active' : '' }}">
    <i class="bi bi-camera"></i>
    <span>Absensi &amp; Dokumentasi</span>
</a>
<a href="{{ route('aslab.penilaian', ['tab' => 'nilai']) }}" class="nav-menu-link {{ request('tab') === 'nilai' ? 'active' : '' }}">
    <i class="bi bi-file-earmark-spreadsheet"></i>
    <span>Nilai Praktikum</span>
</a>
<a href="{{ route('aslab.pindah') }}" class="nav-menu-link {{ request()->routeIs('aslab.pindah*') ? 'active' : '' }}">
    <i class="bi bi-arrow-left-right"></i>
    <span>Pindah Kelompok</span>
</a>
<a href="{{ route('aslab.masukan') }}" class="nav-menu-link {{ request()->routeIs('aslab.masukan*') ? 'active' : '' }}">
    <i class="bi bi-chat-square-text"></i>
    <span>Kritik &amp; Saran</span>
</a>