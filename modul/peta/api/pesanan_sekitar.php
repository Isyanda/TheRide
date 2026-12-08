<?php

declare(strict_types=1);

/** Endpoint JSON untuk daftar pesanan di sekitar driver (dipanggil berkala oleh beranda driver). */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';
require_once dirname(__DIR__, 2) . '/pesanan/data/kueri_pesanan.php';

api_wajib_masuk('driver');

try {
    $d = konteks_driver();
    $aktif = pesanan_aktif($d['id'], 'driver');
    if ($aktif) {
        kirim_json(['ok' => true, 'alihkan' => url('pesanan', 'perjalanan')]);
    }
    $konfig = konfigurasi_aplikasi();
    $batasDetik = (int) ($konfig['batas_waktu_tawaran_detik'] ?? 120);
    $online = $d['status']['online'];
    $daftarOrder = order_untuk_driver($d, $batasDetik);
} catch (Throwable $e) {
    kirim_json(['ok' => false, 'pesan' => pesan_galat_db($e)], 500);
}

$html = render_bagian(dirname(__DIR__, 3) . '/templat/bagian_daftar_order.php', [
    'daftarOrder' => $daftarOrder,
    'online' => $online,
    'batasDetik' => $batasDetik,
    'layananDriver' => $d['layanan'],
]);

kirim_json([
    'ok' => true,
    'jumlah' => count($daftarOrder),
    'tanda' => md5(json_encode(array_map(fn ($o) => [$o['id'], $o['id_tawaran_saya'], $o['harga_tawaran_saya']], $daftarOrder))),
    'titik' => array_map(fn ($o) => ['id' => (int) $o['id'], 'lat' => (float) $o['jemput_lat'], 'lng' => (float) $o['jemput_lng'],
        'label' => format_rupiah((int) $o['harga_tawaran']), 'judul' => $o['jemput'] . ' → ' . $o['tujuan']], $daftarOrder),
    'html' => $html,
]);
