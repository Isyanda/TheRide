<?php

declare(strict_types=1);

/** Lokasi tersimpan milik penumpang (Kantor, Kampus, Kos, dll.) dan lokasi yang terakhir dipakai. */

require_once dirname(__DIR__, 3) . '/inti/db.php';

const BATAS_LOKASI_TERSIMPAN = 10;

function daftar_lokasi_tersimpan(int $idPengguna): array
{
    $stmt = db()->prepare('SELECT id, nama, alamat, lat, lng FROM lokasi_tersimpan WHERE id_pengguna = ? ORDER BY nama ASC');
    $stmt->bind_param('i', $idPengguna);
    $stmt->execute();
    return array_map(fn ($r) => [
        'id' => (int) $r['id'],
        'nama' => $r['nama'],
        'alamat' => $r['alamat'],
        'lat' => (float) $r['lat'],
        'lng' => (float) $r['lng'],
    ], $stmt->get_result()->fetch_all(MYSQLI_ASSOC));
}

/** Simpan lokasi; nama yang sama menimpa lokasi lama. Mengembalikan pesan galat atau null. */
function simpan_lokasi_tersimpan(int $idPengguna, string $nama, string $alamat, float $lat, float $lng): ?string
{
    $cek = db()->prepare('SELECT COUNT(*) FROM lokasi_tersimpan WHERE id_pengguna = ? AND nama <> ?');
    $cek->bind_param('is', $idPengguna, $nama);
    $cek->execute();
    if ((int) $cek->get_result()->fetch_row()[0] >= BATAS_LOKASI_TERSIMPAN) {
        return 'Maksimal ' . BATAS_LOKASI_TERSIMPAN . ' lokasi tersimpan. Hapus salah satu di Profil.';
    }
    $stmt = db()->prepare('INSERT INTO lokasi_tersimpan (id_pengguna, nama, alamat, lat, lng) VALUES (?, ?, ?, ?, ?)
                           ON DUPLICATE KEY UPDATE alamat = VALUES(alamat), lat = VALUES(lat), lng = VALUES(lng)');
    $stmt->bind_param('issdd', $idPengguna, $nama, $alamat, $lat, $lng);
    $stmt->execute();
    return null;
}

function hapus_lokasi_tersimpan(int $idPengguna, int $id): bool
{
    $stmt = db()->prepare('DELETE FROM lokasi_tersimpan WHERE id = ? AND id_pengguna = ?');
    $stmt->bind_param('ii', $id, $idPengguna);
    $stmt->execute();
    return $stmt->affected_rows > 0;
}

/** Lokasi jemput/tujuan yang terakhir dipakai penumpang (tanpa duplikat), terbaru dulu. */
function lokasi_terakhir(int $idPengguna, int $batas = 4): array
{
    $stmt = db()->prepare(
        "SELECT alamat, lat, lng FROM (
            SELECT jemput AS alamat, jemput_lat AS lat, jemput_lng AS lng, dibuat FROM pesanan WHERE id_penumpang = ?
            UNION ALL
            SELECT tujuan, tujuan_lat, tujuan_lng, dibuat FROM pesanan WHERE id_penumpang = ?
         ) x WHERE alamat <> '' ORDER BY dibuat DESC LIMIT 40"
    );
    $stmt->bind_param('ii', $idPengguna, $idPengguna);
    $stmt->execute();
    $hasil = [];
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
        $kunci = mb_strtolower(trim((string) $r['alamat']));
        if (isset($hasil[$kunci]) || $r['lat'] === null) {
            continue;
        }
        $hasil[$kunci] = ['alamat' => $r['alamat'], 'lat' => (float) $r['lat'], 'lng' => (float) $r['lng']];
        if (count($hasil) >= $batas) {
            break;
        }
    }
    return array_values($hasil);
}
