<?php

declare(strict_types=1);

/** Endpoint JSON untuk daftar tawaran pesanan aktif penumpang (dipanggil berkala). */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__, 2) . '/pesanan/data/kueri_pesanan.php';
require_once dirname(__DIR__) . '/data/kueri_tawaran.php';

$pengguna = api_wajib_masuk('penumpang');

try {
    $pesanan = pesanan_aktif((int) $pengguna['id'], 'penumpang');
    if (!$pesanan) {
        kirim_json(['ok' => true, 'alihkan' => url('pesanan', 'riwayat')]);
    }
    if ($pesanan['status'] !== 'menunggu') {
        kirim_json(['ok' => true, 'alihkan' => url('pesanan', 'perjalanan')]);
    }
    $batasDetik = (int) (konfigurasi_aplikasi()['batas_waktu_tawaran_detik'] ?? 120);
    $daftar = daftar_tawaran_pesanan((int) $pesanan['id'], $batasDetik);
} catch (Throwable $e) {
    kirim_json(['ok' => false, 'pesan' => pesan_galat_db($e)], 500);
}

kirim_json([
    'ok' => true,
    'jumlah' => count($daftar),
    'tanda' => md5(json_encode(array_map(fn ($t) => [$t['id'], $t['harga'], $t['dibuat']], $daftar))),
    'html' => render_bagian(dirname(__DIR__) . '/tampilan/bagian_daftar_tawaran.php', [
        'daftarTawaran' => $daftar, 'pesanan' => $pesanan, 'batasDetik' => $batasDetik,
    ]),
]);
