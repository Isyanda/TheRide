<?php

declare(strict_types=1);

require_page_user();
$judulHalaman = 'Profil';
$butuhPeta = false;
$halamanAktif = 'profil';
$nama = $_SESSION['pengguna']['nama'] ?? '';
$inisial = strtoupper(substr(trim($nama) !== '' ? trim($nama) : 'U', 0, 1));
require dirname(__DIR__, 3) . '/templates/kepala.php';
?>
<main class="page-shell">
    <section class="panel" style="max-width:720px;margin:0 auto;">
        <div class="panel-heading">
            <div style="display:flex;align-items:center;gap:14px;">
                <span class="user-avatar" style="width:52px;height:52px;font-size:20px;background:var(--warna-utama-lembut);color:var(--warna-utama);"><?= e($inisial) ?></span>
                <div>
                    <h1 style="margin:0;font-size:20px;"><?= e($nama) ?></h1>
                    <p class="muted" style="margin:4px 0 0;"><?= e($_SESSION['pengguna']['email'] ?? '') ?></p>
                </div>
            </div>
            <span class="role-badge <?= pengguna_memiliki_peran('driver') ? 'driver' : '' ?>">
                <?= pengguna_memiliki_peran('driver') ? 'Driver' : 'Penumpang' ?>
            </span>
        </div>

        <div class="estimate-strip" style="margin:20px 0;">
            <span>Status Akun</span>
            <strong>Aktif</strong>
        </div>

        <form method="post" action="?m=akun&a=aksi_keluar">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <button class="button button-primary" type="submit">Keluar</button>
        </form>
    </section>
</main>
<?php require dirname(__DIR__, 3) . '/templates/kaki.php'; ?>
