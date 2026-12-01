<?php

declare(strict_types=1);

$judulHalaman = $judulHalaman ?? 'TheRide';
$butuhPeta = $butuhPeta ?? false;
$halamanAktif = $halamanAktif ?? '';
$sudahMasuk = pengguna_sudah_masuk();
$peran = $_SESSION['pengguna']['peran'] ?? 'passenger';
$namaPengguna = $_SESSION['pengguna']['nama'] ?? '';
$inisial = strtoupper(substr(trim($namaPengguna) !== '' ? trim($namaPengguna) : 'U', 0, 1));
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judulHalaman) ?> - TheRide</title>
    <?php if ($butuhPeta): ?>
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <?php endif; ?>
    <link rel="stylesheet" href="assets/css/dasar.css">
    <link rel="stylesheet" href="assets/css/komponen.css">
    <?php if ($butuhPeta): ?>
        <link rel="stylesheet" href="assets/css/peta.css">
    <?php endif; ?>
</head>
<body class="<?= $sudahMasuk ? 'has-navbar' : 'is-auth-page' ?>">
<?php if ($sudahMasuk): ?>
<header class="app-navbar">
    <div class="nav-left">
        <a class="brand-lockup" href="<?= $peran === 'driver' ? '?m=peta&a=driver' : '?m=pesanan&a=buat' ?>">
            <span class="brand-icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 28 28" fill="none">
                    <path d="M6 21C6 15 11 15 14 14C17 13 22 13 22 7" stroke="#FFFFFF" stroke-width="2.8" stroke-linecap="round"/>
                    <circle cx="6" cy="21" r="3" fill="#A6E3DA" stroke="#FFFFFF" stroke-width="1.5"/>
                    <circle cx="22" cy="7" r="3.4" fill="#E4572E" stroke="#FFFFFF" stroke-width="1.5"/>
                </svg>
            </span>
            <span class="brand-name">TheRide</span>
        </a>
        <span class="role-badge <?= $peran === 'driver' ? 'driver' : '' ?>">
            <?= $peran === 'driver' ? 'Mode Driver' : 'Penumpang' ?>
        </span>
    </div>

    <nav class="nav-links" aria-label="Navigasi utama">
        <?php if ($peran === 'driver'): ?>
            <a class="nav-link <?= $halamanAktif === 'driver' ? 'active' : '' ?>" href="?m=peta&a=driver">Peta Pesanan</a>
            <a class="nav-link <?= $halamanAktif === 'profil' ? 'active' : '' ?>" href="?m=akun&a=profil">Profil</a>
        <?php else: ?>
            <a class="nav-link <?= $halamanAktif === 'pesan' ? 'active' : '' ?>" href="?m=pesanan&a=buat">Pesan Perjalanan</a>
            <a class="nav-link <?= $halamanAktif === 'riwayat' ? 'active' : '' ?>" href="?m=pesanan&a=riwayat">Riwayat</a>
            <a class="nav-link <?= $halamanAktif === 'profil' ? 'active' : '' ?>" href="?m=akun&a=profil">Profil</a>
        <?php endif; ?>
    </nav>

    <div class="nav-right">
        <a class="user-pill" href="?m=akun&a=profil">
            <span class="user-avatar"><?= e($inisial) ?></span>
            <span class="user-name"><?= e($namaPengguna) ?></span>
        </a>
        <form class="inline-form" method="post" action="?m=akun&a=aksi_keluar">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <button class="btn-ghost-exit" type="submit">Keluar</button>
        </form>
    </div>
</header>
<?php endif; ?>
