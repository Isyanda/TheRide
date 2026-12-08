<?php

declare(strict_types=1);

/** Admin menandai laporan sudah ditinjau. */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__) . '/data/kueri_admin.php';

wajib_masuk('admin');
$halaman = url('admin', 'laporan');
wajib_post_csrf($halaman);

try {
    tinjau_laporan((int) ($_POST['id'] ?? 0));
} catch (Throwable $e) {
    kembali_galat(pesan_galat_db($e), $halaman);
}
flash_sukses('Laporan ditandai sudah ditinjau.');
alihkan($halaman);
