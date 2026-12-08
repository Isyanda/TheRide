<?php

declare(strict_types=1);

$userId = require_page_user();
$isDriver = pengguna_memiliki_peran('driver');
$flash = ambil_pesan();
$kendaraan = null;
$statusDriver = null;

if ($isDriver) {
    require_once dirname(__DIR__, 3) . '/modules/driver/data/kueri_driver.php';
    require_once dirname(__DIR__, 3) . '/modules/driver/data/kueri_kendaraan.php';
    /** @var mysqli $db */
    $db = require dirname(__DIR__, 3) . '/core/koneksi.php';
    $kendaraan = ambil_kendaraan_driver($db, $userId);
    $statusDriver = ambil_status_driver($db, $userId);
}

$judulHalaman = 'Profil';
$butuhPeta = false;
$halamanAktif = 'profil';
$nama = $_SESSION['pengguna']['nama'] ?? '';
$email = $_SESSION['pengguna']['email'] ?? '';
$inisial = strtoupper(substr(trim($nama) !== '' ? trim($nama) : 'U', 0, 1));
require dirname(__DIR__, 3) . '/templates/kepala.php';
?>
<main class="page-shell">
    <?php if ($flash !== null): ?>
        <p class="notice notice-<?= e($flash['jenis']) ?>" role="alert"><?= e($flash['isi']) ?></p>
    <?php endif; ?>

    <div class="grid-2" style="grid-template-columns:minmax(260px, 340px) 1fr;align-items:start;gap:20px;">
        <section class="panel">
            <div style="display:flex;align-items:center;gap:14px;">
                <span class="user-avatar" style="width:52px;height:52px;font-size:20px;background:var(--warna-utama-lembut);color:var(--warna-utama);"><?= e($inisial) ?></span>
                <div>
                    <h1 style="margin:0;font-size:19px;"><?= e($nama) ?></h1>
                    <p class="muted" style="margin:4px 0 0;font-size:13px;"><?= e($email) ?></p>
                </div>
            </div>

            <div class="estimate-strip" style="margin:18px 0;">
                <span>Peran Akun</span>
                <span class="role-badge <?= $isDriver ? 'driver' : '' ?>"><?= $isDriver ? 'Driver' : 'Penumpang' ?></span>
            </div>

            <?php if ($isDriver && $statusDriver !== null): ?>
                <div class="estimate-strip" style="margin:0 0 18px;">
                    <span>Rating Driver</span>
                    <strong class="tabular">&#9733; <?= number_format((float) $statusDriver['rating'], 1, ',', '.') ?></strong>
                </div>
            <?php endif; ?>

            <form method="post" action="?m=akun&a=aksi_keluar">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <button class="button button-secondary button-full" type="submit">Keluar</button>
            </form>
        </section>

        <div style="display:grid;gap:20px;">
            <section class="panel">
                <h2 style="margin:0 0 4px;font-size:18px;">Ubah Profil</h2>
                <p class="muted" style="margin:0;font-size:13px;">Perbarui nama dan alamat email akun Anda.</p>
                <form class="stack-form" method="post" action="?m=akun&a=aksi_ubah_profil">
                    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                    <div class="grid-2">
                        <label>Nama lengkap
                            <input type="text" name="name" value="<?= e($nama) ?>" maxlength="120" required>
                        </label>
                        <label>Email
                            <input type="email" name="email" value="<?= e($email) ?>" maxlength="190" required>
                        </label>
                    </div>
                    <div style="display:flex;justify-content:flex-end;">
                        <button class="button button-primary" type="submit">Simpan Profil</button>
                    </div>
                </form>
            </section>

            <?php if ($isDriver): ?>
                <section class="panel">
                    <h2 style="margin:0 0 4px;font-size:18px;">Data Kendaraan (Roda 4)</h2>
                    <p class="muted" style="margin:0;font-size:13px;">Informasi kendaraan ini ditampilkan kepada penumpang saat menawar.</p>
                    <form class="stack-form" method="post" action="?m=driver&a=aksi_kendaraan">
                        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                        <div class="grid-2">
                            <label>Merek
                                <input type="text" name="vehicle_brand" value="<?= e($kendaraan['brand'] ?? '') ?>" maxlength="80" placeholder="Toyota" required>
                            </label>
                            <label>Model
                                <input type="text" name="vehicle_model" value="<?= e($kendaraan['model'] ?? '') ?>" maxlength="80" placeholder="Avanza" required>
                            </label>
                            <label>Nomor polisi
                                <input type="text" name="plate_number" value="<?= e($kendaraan['plate_number'] ?? '') ?>" maxlength="20" placeholder="L 4821 XA" required>
                            </label>
                            <label>Warna
                                <input type="text" name="vehicle_color" value="<?= e($kendaraan['color'] ?? '') ?>" maxlength="40" placeholder="Putih" required>
                            </label>
                        </div>
                        <div style="display:flex;justify-content:flex-end;">
                            <button class="button button-teal" type="submit">Simpan Kendaraan</button>
                        </div>
                    </form>
                </section>
            <?php endif; ?>
        </div>
    </div>
</main>
<?php require dirname(__DIR__, 3) . '/templates/kaki.php'; ?>
