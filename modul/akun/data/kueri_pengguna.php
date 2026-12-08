<?php

declare(strict_types=1);

/** Kumpulan query database untuk data pengguna. */

require_once dirname(__DIR__, 3) . '/inti/db.php';

/** Cari pengguna lewat email atau nomor HP (untuk login). */
function cari_pengguna_login(string $emailAtauHp): ?array
{
    $stmt = db()->prepare('SELECT * FROM pengguna WHERE email = ? OR no_hp = ? LIMIT 1');
    $stmt->bind_param('ss', $emailAtauHp, $emailAtauHp);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

function cari_pengguna_id(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM pengguna WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

/** Apakah email/no HP sudah dipakai akun lain. $kecualiId untuk ubah profil. */
function kontak_terpakai(string $email, string $noHp, int $kecualiId = 0): array
{
    $stmt = db()->prepare('SELECT email, no_hp FROM pengguna WHERE (email = ? OR no_hp = ?) AND id <> ?');
    $stmt->bind_param('ssi', $email, $noHp, $kecualiId);
    $stmt->execute();
    $hasil = ['email' => false, 'no_hp' => false];
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $baris) {
        $hasil['email'] = $hasil['email'] || strcasecmp($baris['email'], $email) === 0;
        $hasil['no_hp'] = $hasil['no_hp'] || $baris['no_hp'] === $noHp;
    }
    return $hasil;
}

function buat_pengguna(string $nama, string $email, string $noHp, string $kataSandi, string $peran): int
{
    $hash = password_hash($kataSandi, PASSWORD_DEFAULT);
    $stmt = db()->prepare('INSERT INTO pengguna (nama, email, no_hp, kata_sandi, peran) VALUES (?, ?, ?, ?, ?)');
    $stmt->bind_param('sssss', $nama, $email, $noHp, $hash, $peran);
    $stmt->execute();
    return (int) db()->insert_id;
}

function ubah_data_pengguna(int $id, string $nama, string $email, string $noHp, ?string $alamat = null, ?float $lat = null, ?float $lng = null): void
{
    $stmt = db()->prepare('UPDATE pengguna SET nama = ?, email = ?, no_hp = ?, alamat = ?, alamat_lat = ?, alamat_lng = ? WHERE id = ?');
    $stmt->bind_param('ssssddi', $nama, $email, $noHp, $alamat, $lat, $lng, $id);
    $stmt->execute();
}

function ubah_kata_sandi(int $id, string $kataSandiBaru): void
{
    $hash = password_hash($kataSandiBaru, PASSWORD_DEFAULT);
    $stmt = db()->prepare('UPDATE pengguna SET kata_sandi = ? WHERE id = ?');
    $stmt->bind_param('si', $hash, $id);
    $stmt->execute();
}

/** Simpan data pengguna ke sesi (tanpa hash kata sandi). */
function simpan_sesi_pengguna(array $p): void
{
    $_SESSION['pengguna'] = [
        'id' => (int) $p['id'],
        'nama' => $p['nama'],
        'email' => $p['email'],
        'no_hp' => $p['no_hp'],
        'peran' => $p['peran'],
        'rating' => (float) $p['rating'],
        'bergabung' => $p['dibuat'],
        'foto' => $p['foto'] ?? null,
        'kontak_darurat' => $p['kontak_darurat'] ?? null,
        'alamat' => $p['alamat'] ?? null,
        'alamat_lat' => isset($p['alamat_lat']) ? (float) $p['alamat_lat'] : null,
        'alamat_lng' => isset($p['alamat_lng']) ? (float) $p['alamat_lng'] : null,
    ];
}

function ubah_foto_pengguna(int $id, ?string $foto): void
{
    $stmt = db()->prepare('UPDATE pengguna SET foto = ? WHERE id = ?');
    $stmt->bind_param('si', $foto, $id);
    $stmt->execute();
}

function ubah_kontak_darurat(int $id, ?string $nomor): void
{
    $stmt = db()->prepare('UPDATE pengguna SET kontak_darurat = ? WHERE id = ?');
    $stmt->bind_param('si', $nomor, $id);
    $stmt->execute();
}
