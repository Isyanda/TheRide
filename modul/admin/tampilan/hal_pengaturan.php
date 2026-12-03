<?php

declare(strict_types=1);

/** Admin: pengaturan tarif, potongan aplikasi, batas tawaran, dan radius bawaan (tabel pengaturan). */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';

wajib_masuk('admin');
$konfig = konfigurasi_aplikasi();
$nilaiKini = function (string $kunci) use ($konfig) {
    $n = $konfig;
    foreach (explode('.', $kunci) as $b) {
        $n = $n[$b] ?? null;
    }
    return $n;
};

mulai_halaman('Pengaturan', ['peran' => 'admin', 'aktif' => 'pengaturan', 'pita' => [
    'sapaan' => 'Panel admin', 'judul' => 'Pengaturan tarif',
    'keterangan' => 'Perubahan langsung berlaku untuk pesanan baru. Pesanan yang sudah dibuat tidak berubah.',
]]);
?>
<div class="wadah" style="max-width:760px">
    <form class="kartu" method="post" action="<?= e(url('admin', 'aksi_pengaturan')) ?>">
        <?= input_csrf() ?>
        <div class="kartu-kepala"><div><h2>Tarif & aturan</h2><p>Nilai disimpan di tabel <code>pengaturan</code>.</p></div></div>
        <div class="kartu-isi dua-kolom">
            <?php foreach (daftar_pengaturan() as $kunci => [$label, $satuan, $min, $maks]): $nama = str_replace('.', '__', $kunci); $nilai = $nilaiKini($kunci); ?>
            <div class="isian">
                <label for="<?= e($nama) ?>"><?= e($label) ?></label>
                <div class="bidang bidang-satuan">
                    <?php if ($satuan === 'Rp'): ?><span class="satuan-depan">Rp</span><?php endif; ?>
                    <input class="masukan" id="<?= e($nama) ?>" name="<?= e($nama) ?>" type="number" inputmode="numeric" required
                           min="<?= $min ?>" max="<?= $maks ?>" step="<?= $satuan === 'Rp' ? 500 : ($satuan === 'km' ? 0.5 : 1) ?>" value="<?= e((string) $nilai) ?>">
                    <?php if ($satuan !== 'Rp'): ?><span class="satuan-belakang"><?= e($satuan) ?></span><?php endif; ?>
                </div>
                <small class="bantuan"><?= $min ?>–<?= $maks ?> <?= e($satuan) ?></small>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="kartu-kaki"><button class="tombol tombol-utama" type="submit">Simpan pengaturan</button></div>
    </form>
</div>
<?php
selesai_halaman();
