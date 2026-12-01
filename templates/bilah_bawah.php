<?php

declare(strict_types=1);

$halamanAktif = $halamanAktif ?? '';
$peran = $_SESSION['pengguna']['peran'] ?? 'passenger';
?>
<nav class="mobile-bottom-nav" aria-label="Menu cepat mobile">
    <?php if ($peran === 'driver'): ?>
        <a class="bottom-nav-item <?= $halamanAktif === 'driver' ? 'active' : '' ?>" href="?m=peta&a=driver">Peta Pesanan</a>
        <a class="bottom-nav-item <?= $halamanAktif === 'profil' ? 'active' : '' ?>" href="?m=akun&a=profil">Profil</a>
    <?php else: ?>
        <a class="bottom-nav-item <?= $halamanAktif === 'pesan' ? 'active' : '' ?>" href="?m=pesanan&a=buat">Pesan</a>
        <a class="bottom-nav-item <?= $halamanAktif === 'riwayat' ? 'active' : '' ?>" href="?m=pesanan&a=riwayat">Riwayat</a>
        <a class="bottom-nav-item <?= $halamanAktif === 'profil' ? 'active' : '' ?>" href="?m=akun&a=profil">Profil</a>
    <?php endif; ?>
</nav>
