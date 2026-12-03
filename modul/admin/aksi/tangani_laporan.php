<?php

declare(strict_types=1);

/** Admin menindaklanjuti laporan: abaikan, beri peringatan, atau nonaktifkan akun terlapor. */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__) . '/data/kueri_admin.php';

wajib_masuk('admin');
$id = (int) ($_POST['id'] ?? 0);
$halaman = url('admin', 'laporan_detail', ['id' => $id]);
wajib_post_csrf($halaman);

$tindakan = (string) ($_POST['tindakan'] ?? '');
$catatan = mb_substr(trim((string) ($_POST['catatan_admin'] ?? '')), 0, 500);
if (!in_array($tindakan, ['abaikan', 'peringatan', 'nonaktifkan'], true)) {
    kembali_galat('Pilih tindakan.', $halaman);
}
if ($tindakan !== 'abaikan' && $catatan === '') {
    kembali_galat('Tulis catatan admin. Catatan dipakai sebagai alasan yang dilihat pengguna.', $halaman);
}

try {
    $l = ambil_laporan($id);
    if (!$l) {
        kembali_galat('Laporan tidak ditemukan.', url('admin', 'laporan'));
    }
    $terlapor = (int) $l['id_terlapor'];
    if ($tindakan === 'peringatan') {
        kirim_pemberitahuan($terlapor, 'Kamu dilaporkan karena "' . $l['kategori'] . '". ' . $catatan . ' Pelanggaran berulang bisa membuat akunmu dinonaktifkan.', 'peringatan');
        catat_log_admin($terlapor, 'peringatan', $catatan);
    } elseif ($tindakan === 'nonaktifkan') {
        if ((int) $l['terlapor_nonaktif'] !== 1) {
            atur_akun_nonaktif($terlapor, true, 'Laporan #' . $id . ': ' . $catatan);
        }
        catat_log_admin($terlapor, 'nonaktifkan', 'Laporan #' . $id . ': ' . $catatan);
    }
    tangani_laporan($id, (int) $_SESSION['pengguna']['id'], $tindakan, $catatan !== '' ? $catatan : null);
} catch (Throwable $e) {
    kembali_galat(pesan_galat_db($e), $halaman);
}

flash_sukses(['abaikan' => 'Laporan ditutup tanpa tindakan.', 'peringatan' => 'Peringatan terkirim ke ' . $l['terlapor'] . '.',
    'nonaktifkan' => 'Akun ' . $l['terlapor'] . ' dinonaktifkan.'][$tindakan]);
alihkan($halaman);
