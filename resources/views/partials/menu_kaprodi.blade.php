<a href="{{ route('kaprodi.pengajuan.index') }}" class="{{ request()->routeIs('kaprodi.pengajuan.*') ? 'aktif' : '' }}">ACC Pengajuan</a>
<a href="{{ route('kaprodi.konfirmasi.index') }}" class="{{ request()->routeIs('kaprodi.konfirmasi.*') ? 'aktif' : '' }}">Surat Konfirmasi</a>
<a href="{{ route('kaprodi.pembimbing.index') }}" class="{{ request()->routeIs('kaprodi.pembimbing.*') ? 'aktif' : '' }}">Dosen Pembimbing</a>
