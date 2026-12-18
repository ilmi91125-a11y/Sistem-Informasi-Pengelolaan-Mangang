<a href="{{ route('mahasiswa.informasi') }}" class="{{ request()->routeIs('mahasiswa.informasi') ? 'aktif' : '' }}">Informasi Kerja Praktik</a>
<a href="{{ route('mahasiswa.pendaftaran') }}" class="{{ request()->routeIs('mahasiswa.pendaftaran*') ? 'aktif' : '' }}">Pendaftaran Kerja Praktik</a>
<a href="{{ route('mahasiswa.pengajuan.index') }}" class="{{ request()->routeIs('mahasiswa.pengajuan.*') ? 'aktif' : '' }}">Pengajuan Lokasi</a>
<a href="{{ route('mahasiswa.surat.index') }}" class="{{ request()->routeIs('mahasiswa.surat.*') ? 'aktif' : '' }}">Surat Kerja Praktik</a>
<a href="{{ route('mahasiswa.bimbingan.index') }}" class="{{ request()->routeIs('mahasiswa.bimbingan.*') ? 'aktif' : '' }}">Bimbingan</a>
<a href="{{ route('mahasiswa.laporan.index') }}" class="{{ request()->routeIs('mahasiswa.laporan.*') ? 'aktif' : '' }}">Laporan</a>
<a href="{{ route('mahasiswa.seminar.index') }}" class="{{ request()->routeIs('mahasiswa.seminar.*') ? 'aktif' : '' }}">Seminar</a>
<a href="{{ route('mahasiswa.penilaian.index') }}" class="{{ request()->routeIs('mahasiswa.penilaian.*') ? 'aktif' : '' }}">Penilaian</a>
