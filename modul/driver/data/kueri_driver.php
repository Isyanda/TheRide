<?php

declare(strict_types=1);

/** Kumpulan query database untuk data driver (status online, lokasi, statistik). */

require_once dirname(__DIR__, 3) . '/inti/db.php';

function ambil_status_driver(int $idDriver): array
{
    $stmt = db()->prepare('SELECT online, lat, lng, diperbarui, radius_km, arah_pulang FROM status_driver WHERE id_driver = ? LIMIT 1');
    $stmt->bind_param('i', $idDriver);
    $stmt->execute();
    $s = $stmt->get_result()->fetch_assoc();
    return [
        'online' => (bool) ($s['online'] ?? false),
        'lat' => isset($s['lat']) ? (float) $s['lat'] : null,
        'lng' => isset($s['lng']) ? (float) $s['lng'] : null,
        'diperbarui' => $s['diperbarui'] ?? null,
        'radius_km' => isset($s['radius_km']) ? (float) $s['radius_km'] : null,
        'arah_pulang' => (bool) ($s['arah_pulang'] ?? false),
    ];
}

function atur_online_driver(int $idDriver, bool $online): void
{
    $nilai = $online ? 1 : 0;
    $stmt = db()->prepare('INSERT INTO status_driver (id_driver, online) VALUES (?, ?) ON DUPLICATE KEY UPDATE online = VALUES(online)');
    $stmt->bind_param('ii', $idDriver, $nilai);
    $stmt->execute();
}

function simpan_lokasi_driver(int $idDriver, float $lat, float $lng, bool $manual = false): void
{
    $m = $manual ? 1 : 0;
    $stmt = db()->prepare('INSERT INTO status_driver (id_driver, lat, lng, posisi_manual) VALUES (?, ?, ?, ?)
                           ON DUPLICATE KEY UPDATE lat = VALUES(lat), lng = VALUES(lng), posisi_manual = VALUES(posisi_manual), diperbarui = NOW()');
    $stmt->bind_param('iddi', $idDriver, $lat, $lng, $m);
    $stmt->execute();
}

/**
 * D5: driver harus benar-benar dekat titik (jemput/tujuan) untuk menandai tiba/selesai.
 * GPS: wajib <= batas meter. Posisi manual: diizinkan tapi pesanan ditandai posisi_manual untuk diaudit admin.
 * @return array{ok:bool, manual:bool, pesan:?string, jarak_m:?int}
 */
function cek_posisi_driver(int $idDriver, float $lat, float $lng, int $batasMeter = 300): array
{
    $stmt = db()->prepare('SELECT lat, lng, posisi_manual, TIMESTAMPDIFF(SECOND, diperbarui, NOW()) AS umur FROM status_driver WHERE id_driver = ? LIMIT 1');
    $stmt->bind_param('i', $idDriver);
    $stmt->execute();
    $s = $stmt->get_result()->fetch_assoc();
    if (!$s || $s['lat'] === null) {
        return ['ok' => false, 'manual' => false, 'jarak_m' => null,
            'pesan' => 'Posisimu belum diketahui. Aktifkan GPS, atau tekan "Tandai posisiku" lalu klik posisimu di peta.'];
    }
    if ((int) $s['posisi_manual'] === 1) {
        return ['ok' => true, 'manual' => true, 'jarak_m' => null, 'pesan' => null];
    }
    if ((int) $s['umur'] > 300) {
        return ['ok' => false, 'manual' => false, 'jarak_m' => null,
            'pesan' => 'Posisi GPS-mu belum diperbarui lebih dari 5 menit. Pastikan GPS aktif lalu coba lagi.'];
    }
    $jarak = (int) round(jarak_km((float) $s['lat'], (float) $s['lng'], $lat, $lng) * 1000);
    return $jarak <= $batasMeter
        ? ['ok' => true, 'manual' => false, 'jarak_m' => $jarak, 'pesan' => null]
        : ['ok' => false, 'manual' => false, 'jarak_m' => $jarak,
            'pesan' => 'Kamu masih ' . ($jarak >= 1000 ? number_format($jarak / 1000, 1, ',', '') . ' km' : $jarak . ' m') . ' dari titiknya. Tombol aktif kalau jaraknya di bawah ' . $batasMeter . ' m.'];
}

function tandai_posisi_manual(int $idPesanan): void
{
    $stmt = db()->prepare('UPDATE pesanan SET posisi_manual = 1 WHERE id = ?');
    $stmt->bind_param('i', $idPesanan);
    $stmt->execute();
}

/** Statistik hari ini dan 7 hari terakhir untuk beranda driver. */
function statistik_driver(int $idDriver): array
{
    $stmt = db()->prepare(
        "SELECT COALESCE(SUM(CASE WHEN DATE(selesai_pada) = CURDATE() THEN harga_akhir END), 0) AS pendapatan_hari_ini,
                COALESCE(SUM(DATE(selesai_pada) = CURDATE()), 0) AS perjalanan_hari_ini,
                COUNT(*) AS perjalanan_total
         FROM pesanan WHERE id_driver = ? AND status = 'selesai'"
    );
    $stmt->bind_param('i', $idDriver);
    $stmt->execute();
    $s = $stmt->get_result()->fetch_assoc();

    // Pendapatan per hari, 7 hari terakhir (untuk grafik kecil)
    $stmt = db()->prepare(
        "SELECT DATE(selesai_pada) AS tgl, SUM(harga_akhir) AS total FROM pesanan
         WHERE id_driver = ? AND status = 'selesai' AND selesai_pada >= CURDATE() - INTERVAL 6 DAY
         GROUP BY DATE(selesai_pada)"
    );
    $stmt->bind_param('i', $idDriver);
    $stmt->execute();
    $perHari = [];
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
        $perHari[$r['tgl']] = (int) $r['total'];
    }
    $grafik = [];
    for ($i = 6; $i >= 0; $i--) {
        $grafik[] = $perHari[date('Y-m-d', strtotime("-$i day"))] ?? 0;
    }

    return [
        'pendapatan_hari_ini' => (int) $s['pendapatan_hari_ini'],
        'perjalanan_hari_ini' => (int) $s['perjalanan_hari_ini'],
        'perjalanan_total' => (int) $s['perjalanan_total'],
        'grafik' => $grafik,
    ];
}

/** Pengaturan kerja driver: radius order (1–5 km) dan mode arah pulang. */
function simpan_pengaturan_driver(int $idDriver, float $radiusKm, bool $arahPulang): void
{
    $arah = $arahPulang ? 1 : 0;
    $stmt = db()->prepare('INSERT INTO status_driver (id_driver, online, radius_km, arah_pulang) VALUES (?, 0, ?, ?)
                           ON DUPLICATE KEY UPDATE radius_km = VALUES(radius_km), arah_pulang = VALUES(arah_pulang)');
    $stmt->bind_param('idi', $idDriver, $radiusKm, $arah);
    $stmt->execute();
}

/**
 * Rekap pendapatan driver per periode: hari (hari ini), minggu (7 hari), bulan (30 hari).
 * Kotor = total harga akhir; bersih = kotor dikurangi potongan aplikasi.
 */
function rekap_pendapatan(int $idDriver, string $periode, float $potonganPersen): array
{
    $hari = ['hari' => 0, 'minggu' => 6, 'bulan' => 29, 'semua' => 36500][$periode] ?? 0;
    $stmt = db()->prepare(
        "SELECT COALESCE(SUM(harga_akhir), 0) AS kotor, COUNT(*) AS jumlah, COALESCE(SUM(jarak_km), 0) AS km
         FROM pesanan WHERE id_driver = ? AND status = 'selesai' AND selesai_pada >= CURDATE() - INTERVAL ? DAY"
    );
    $stmt->bind_param('ii', $idDriver, $hari);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    $kotor = (int) $r['kotor'];
    $potongan = (int) round($kotor * $potonganPersen / 100);
    return [
        'kotor' => $kotor,
        'potongan' => $potongan,
        'bersih' => $kotor - $potongan,
        'jumlah' => (int) $r['jumlah'],
        'km' => (float) $r['km'],
    ];
}

/** Ulasan dari penumpang untuk driver (bintang, komentar, tanggal). */
function ulasan_driver(int $idDriver, int $batas = 20): array
{
    $stmt = db()->prepare(
        "SELECT p.id, p.rating_driver AS nilai, p.komentar_driver AS komentar, COALESCE(p.ulasan_pada, p.selesai_pada) AS tanggal,
                u.nama AS penumpang, u.foto
         FROM pesanan p JOIN pengguna u ON u.id = p.id_penumpang
         WHERE p.id_driver = ? AND p.rating_driver IS NOT NULL
         ORDER BY tanggal DESC LIMIT ?"
    );
    $stmt->bind_param('ii', $idDriver, $batas);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
