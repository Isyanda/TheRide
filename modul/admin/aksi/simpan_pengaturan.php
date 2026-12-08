<?php

declare(strict_types=1);

/** Admin menyimpan pengaturan tarif, potongan, batas tawaran, dan radius bawaan. */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__) . '/data/kueri_admin.php';

wajib_masuk('admin');
$halaman = url('admin', 'pengaturan');
wajib_post_csrf($halaman);

$simpan = [];
foreach (daftar_pengaturan() as $kunci => [$label, $satuan, $min, $maks]) {
    $mentah = (string) ($_POST[str_replace('.', '__', $kunci)] ?? '');
    $angka = $satuan === 'Rp' ? (int) preg_replace('/\D+/', '', $mentah) : (float) str_replace(',', '.', $mentah);
    if ($mentah === '' || $angka < $min || $angka > $maks) {
        kembali_galat($label . ' harus antara ' . $min . ' dan ' . $maks . ' ' . $satuan . '.', $halaman);
    }
    $simpan[$kunci] = $satuan === 'Rp' ? (int) (round($angka / 500) * 500) : $angka;
}

try {
    simpan_pengaturan($simpan);
    catat_log_admin((int) $_SESSION['pengguna']['id'], 'ubah_pengaturan', json_encode($simpan));
} catch (Throwable $e) {
    kembali_galat(pesan_galat_db($e), $halaman);
}
flash_sukses('Pengaturan disimpan dan langsung berlaku untuk pesanan baru.');
alihkan($halaman);
