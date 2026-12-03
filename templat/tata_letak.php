<?php

declare(strict_types=1);

/**
 * Kerangka tampilan bersama: kepala halaman, navigasi, dan kaki halaman.
 * Dipanggil dari file tampilan di modul/<nama>/tampilan/.
 */

require_once __DIR__ . '/ikon.php';

date_default_timezone_set('Asia/Jakarta');

/** Path dasar folder publik, mis. "/TheRide-main/publik" di Laragon atau "" bila document root = publik/. */
function url_dasar(): string
{
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    return rtrim($dir, '/');
}

/** Buat URL rute aplikasi, mis. url('pesanan', 'buat'). */
function url(string $modul, string $aksi, array $param = []): string
{
    $query = http_build_query(['m' => $modul, 'a' => $aksi] + $param);
    return url_dasar() . '/?' . $query;
}

/** URL file di publik/aset/. */
function aset(string $path): string
{
    $path = ltrim($path, '/');
    $file = dirname(__DIR__) . '/publik/aset/' . $path;
    $versi = is_file($file) ? '?v=' . filemtime($file) : '';
    return url_dasar() . '/aset/' . $path . $versi;
}

/** Ambil lalu hapus pesan sekali-tampil dari sesi. Format: ['jenis' => 'galat|sukses', 'pesan' => '...']. */
function ambil_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($flash) ? $flash : null;
}

/** Ambil nilai input lama (setelah form gagal divalidasi). */
function lama(string $nama): string
{
    return e((string) ($_SESSION['input_lama'][$nama] ?? ''));
}

/** Data contoh untuk tampilan selama backend belum tersedia. */
function data_contoh(string $kunci): array
{
    static $data = null;
    $data ??= require __DIR__ . '/data_contoh.php';
    return $data[$kunci] ?? [];
}

function konfigurasi_aplikasi(): array
{
    static $konfig = null;
    if ($konfig === null) {
        $konfig = require dirname(__DIR__) . '/konfigurasi/aplikasi.php';
        $konfig['persen_minimum_tawaran'] ??= 70;
        // Nilai yang diatur admin (tabel pengaturan) menimpa nilai bawaan file konfigurasi.
        foreach (pengaturan_tersimpan() as $kunci => $nilai) {
            $tujuan = &$konfig;
            foreach (explode('.', $kunci) as $bagian) {
                if (!is_array($tujuan)) {
                    continue 2;
                }
                $tujuan = &$tujuan[$bagian];
            }
            $tujuan = is_numeric($nilai) ? $nilai + 0 : $nilai;
            unset($tujuan);
        }
    }
    return $konfig;
}

/** Daftar kunci pengaturan yang boleh diubah admin, beserta label & batasnya. */
function daftar_pengaturan(): array
{
    return [
        'potongan_aplikasi_persen' => ['Potongan aplikasi', '%', 0, 50],
        'layanan.mobil.tarif_minimum' => ['Tarif mulai Mobil', 'Rp', 5000, 200000],
        'layanan.mobil.tarif_per_km' => ['Tarif per km Mobil', 'Rp', 1000, 50000],
        'layanan.mobil_xl.tarif_minimum' => ['Tarif mulai Mobil XL', 'Rp', 5000, 300000],
        'layanan.mobil_xl.tarif_per_km' => ['Tarif per km Mobil XL', 'Rp', 1000, 80000],
        'persen_minimum_tawaran' => ['Batas minimum tawaran (dari harga wajar)', '%', 30, 100],
        'radius_driver_km' => ['Radius order bawaan driver', 'km', 1, 5],
    ];
}

/** Isi tabel pengaturan (kosong kalau tabel/DB belum siap). */
function pengaturan_tersimpan(): array
{
    static $data = null;
    if ($data !== null) {
        return $data;
    }
    $data = [];
    try {
        require_once dirname(__DIR__) . '/inti/db.php';
        $izin = daftar_pengaturan();
        foreach (db()->query('SELECT kunci, nilai FROM pengaturan')->fetch_all(MYSQLI_ASSOC) as $r) {
            if (isset($izin[$r['kunci']])) {
                $data[$r['kunci']] = $r['nilai'];
            }
        }
    } catch (Throwable $e) {
        $data = [];
    }
    return $data;
}

/** Konfigurasi Google Maps (konfigurasi/google.php). */
function konfigurasi_google(): array
{
    static $konfig = null;
    if ($konfig === null) {
        $file = dirname(__DIR__) . '/konfigurasi/google.php';
        $konfig = is_file($file) ? (array) require $file : [];
    }
    return $konfig;
}

/** Mesin peta yang dipakai: 'google' kalau API key sudah diisi, selain itu 'leaflet' (OpenStreetMap). */
function mesin_peta(): string
{
    return trim((string) (konfigurasi_google()['maps_api_key'] ?? '')) !== '' ? 'google' : 'leaflet';
}

/** Pemuat Maps JavaScript API (dynamic library import, sesuai dokumentasi Google). */
function tag_google_maps(): string
{
    $g = konfigurasi_google();
    $opsi = json_encode([
        'key' => (string) $g['maps_api_key'],
        'v' => 'beta',
        'language' => 'id',
        'region' => 'ID',
    ], JSON_UNESCAPED_SLASHES);
    $mapId = json_encode((string) ($g['map_id'] ?? 'DEMO_MAP_ID'));
    return '<script>window.TJ_MAP_ID = ' . $mapId . ';'
        . '(g=>{var h,a,k,p="The Google Maps JavaScript API",c="google",l="importLibrary",q="__ib__",m=document,b=window;b=b[c]||(b[c]={});var d=b.maps||(b.maps={}),r=new Set,e=new URLSearchParams,u=()=>h||(h=new Promise(async(f,n)=>{await (a=m.createElement("script"));e.set("libraries",[...r]+"");for(k in g)e.set(k.replace(/[A-Z]/g,t=>"_"+t[0].toLowerCase()),g[k]);e.set("callback",c+".maps."+q);a.src=`https://maps.${c}apis.com/maps/api/js?`+e;d[q]=f;a.onerror=()=>h=n(Error(p+" could not load."));a.nonce=m.querySelector("script[nonce]")?.nonce||"";m.head.append(a)}));d[l]?console.warn(p+" only loads once. Ignoring:",g):d[l]=(f,...n)=>r.add(f)&&u().then(()=>d[l](f,...n))})('
        . $opsi . ');</script>' . "\n";
}

/** Tag CSS + JS Leaflet: pakai file lokal bila sudah ada, kalau belum pakai CDN. */
function tag_leaflet(): string
{
    $lokal = dirname(__DIR__) . '/publik/aset/pustaka/leaflet/leaflet.js';
    if (is_file($lokal)) {
        $css = aset('pustaka/leaflet/leaflet.css');
        $js = aset('pustaka/leaflet/leaflet.js');
    } else {
        $css = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
        $js = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
    }
    // Peta vektor (MapLibre GL + jembatan Leaflet) dan lapisan dasar bersama.
    $mapLibre = is_file(dirname(__DIR__) . '/publik/aset/pustaka/maplibre/maplibre-gl.js')
        ? '<link rel="stylesheet" href="' . e(aset('pustaka/maplibre/maplibre-gl.css')) . '">' . "\n"
            . '<script src="' . e(aset('pustaka/maplibre/maplibre-gl.js')) . '" defer></script>' . "\n"
            . '<script src="' . e(aset('pustaka/maplibre/leaflet-maplibre-gl.js')) . '" defer></script>' . "\n"
        : '';
    return '<link rel="stylesheet" href="' . e($css) . '">' . "\n"
        . '<script src="' . e($js) . '" defer></script>' . "\n"
        . $mapLibre
        . '<script src="' . e(aset('js/lapisan_peta.js')) . '" defer></script>' . "\n";
}

/**
 * Cetak bagian atas halaman.
 * $opsi: peran ('penumpang'|'driver'|null), aktif (kunci menu), peta (bool), kelas_body (string)
 */
function mulai_halaman(string $judul, array $opsi = []): void
{
    $namaApp = konfigurasi_aplikasi()['nama_aplikasi'] ?? 'TawarJalan';
    $peran = $opsi['peran'] ?? null;
    $aktif = $opsi['aktif'] ?? '';
    // 'peta' => true memakai mesin_peta() (Google bila ada API key); 'leaflet' memaksa OpenStreetMap.
    $petaOpsi = $opsi['peta'] ?? false;
    $pakaiPeta = $petaOpsi !== false;
    $mesinPeta = $petaOpsi === 'leaflet' ? 'leaflet' : mesin_peta();
    $kelasBody = $opsi['kelas_body'] ?? '';
    $pita = $opsi['pita'] ?? null; // ['judul' => , 'keterangan' => , 'aksi' => html, 'sapaan' => ]
    $flash = ambil_flash();
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?> · <?= e($namaApp) ?></title>
    <meta name="theme-color" content="#0b3532">
    <link rel="preload" href="<?= e(aset('font/plus-jakarta-sans-latin-800-normal.woff2')) ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= e(aset('css/dasar.css')) ?>">
    <link rel="stylesheet" href="<?= e(aset('css/komponen.css')) ?>">
    <?php if ($pakaiPeta): ?>
    <?= $mesinPeta === 'google' ? tag_google_maps() : tag_leaflet() ?>
    <link rel="stylesheet" href="<?= e(aset('css/peta.css')) ?>">
    <?php endif; ?>
</head>
<body class="<?= e($kelasBody) ?>">
<a class="lewati" href="#konten">Lewati ke konten</a>
<?php if ($peran !== null):
    $namaPengguna = (string) ($_SESSION['pengguna']['nama'] ?? ($peran === 'driver' ? 'Budi Santoso' : 'Rina Kartika')); ?>
<header class="bilah">
    <div class="bilah-dalam">
        <a class="merek" href="<?= e(url_beranda($peran)) ?>">
            <span class="merek-tanda"><?= logo_merek(30) ?></span>
            <span class="merek-nama"><?= e($namaApp) ?></span>
            <?php if ($peran === 'driver'): ?><span class="merek-label">Driver</span><?php elseif ($peran === 'admin'): ?><span class="merek-label">Admin</span><?php endif; ?>
        </a>
        <nav class="menu" aria-label="Menu utama">
            <?php $badge = $peran === 'admin' ? badge_admin() : [];
            foreach (menu_untuk($peran) as $kunci => [$label, $href, $ikon]): ?>
            <a href="<?= e($href) ?>" <?= $kunci === $aktif ? 'aria-current="page"' : '' ?>><?= ikon($ikon, 18) ?><span><?= e($label) ?></span><?php if (!empty($badge[$kunci])): ?><span class="badge-order" title="<?= (int) $badge[$kunci] ?> baru"><?= $badge[$kunci] > 9 ? '9+' : (int) $badge[$kunci] ?></span><?php endif; ?></a>
            <?php endforeach; ?>
        </nav>
        <a class="pengguna-chip" href="<?= e(menu_untuk($peran)['profil'][1]) ?>">
            <?= avatar($namaPengguna, $_SESSION['pengguna']['foto'] ?? null, 'avatar-kecil') ?>
            <span class="pengguna-teks">
                <strong><?= e($namaPengguna) ?></strong>
                <small><?= ['driver' => 'Driver', 'admin' => 'Admin'][$peran] ?? 'Penumpang' ?></small>
            </span>
        </a>
    </div>
</header>
<?php endif; ?>
<?php if ($flash): ?>
<div class="flash flash-<?= e($flash['jenis'] ?? 'info') ?>" role="status" data-flash>
    <span class="flash-ikon"><?= ikon(($flash['jenis'] ?? '') === 'galat' ? 'silang' : 'centang', 16) ?></span>
    <span><?= e($flash['pesan'] ?? '') ?></span>
    <button type="button" class="flash-tutup" aria-label="Tutup pesan" onclick="this.parentElement.remove()"><?= ikon('silang', 14) ?></button>
</div>
<?php endif; ?>
<?php foreach (ambil_pemberitahuan() as $info): ?>
<div class="pemberitahuan pemberitahuan-<?= e($info['jenis']) ?>" role="alert">
    <div class="wadah"><?= ikon($info['jenis'] === 'peringatan' ? 'perisai' : 'label', 18) ?>
        <span><strong><?= $info['jenis'] === 'peringatan' ? 'Peringatan dari admin' : 'Info dari admin' ?>:</strong> <?= e($info['pesan']) ?></span>
        <button type="button" class="flash-tutup" aria-label="Tutup" onclick="this.closest('.pemberitahuan').remove()"><?= ikon('silang', 14) ?></button></div>
</div>
<?php endforeach; ?>
<?php if (is_array($pita)): ?>
<section class="pita">
    <div class="pita-dalam">
        <div class="pita-teks">
            <?php if (!empty($pita['sapaan'])): ?><span class="pita-sapaan"><?= e($pita['sapaan']) ?></span><?php endif; ?>
            <h1><?= e($pita['judul'] ?? $judul) ?></h1>
            <?php if (!empty($pita['keterangan'])): ?><p><?= e($pita['keterangan']) ?></p><?php endif; ?>
        </div>
        <?php if (!empty($pita['aksi'])): ?><div class="pita-aksi"><?= $pita['aksi'] ?></div><?php endif; ?>
    </div>
</section>
<?php endif; ?>
<main id="konten"<?= is_array($pita) ? ' class="ada-pita"' : '' ?>>
    <?php
}

/** Cetak bagian bawah halaman. $skrip: daftar file di aset/js/. */
function selesai_halaman(array $skrip = []): void
{
    ?>
</main>
<?php foreach ($skrip as $file): ?>
<script src="<?= e(aset('js/' . $file)) ?>" defer></script>
<?php endforeach; ?>
</body>
</html>
    <?php
}

/** @return array<string, array{0:string,1:string,2:string}> label, href, ikon */
function menu_untuk(string $peran): array
{
    if ($peran === 'driver') {
        // Pratinjau driver motor: bawa ?jenis=motor ke semua menu.
        $j = ($_GET['jenis'] ?? '') === 'motor' ? ['jenis' => 'motor'] : [];
        return [
            'beranda' => ['Beranda', url('driver', 'beranda', $j), 'beranda'],
            'peta' => ['Peta order', url('peta', 'driver', $j), 'peta'],
            'riwayat' => ['Riwayat', url('pesanan', 'riwayat', ['sebagai' => 'driver'] + $j), 'jam'],
            'profil' => ['Profil', url('akun', 'profil', ['sebagai' => 'driver'] + $j), 'pengguna'],
        ];
    }
    if ($peran === 'admin') {
        return [
            'beranda' => ['Beranda', url('admin', 'beranda'), 'beranda'],
            'verifikasi' => ['Verifikasi', url('admin', 'verifikasi'), 'perisai'],
            'laporan' => ['Laporan', url('admin', 'laporan'), 'label'],
            'pengguna' => ['Pengguna', url('admin', 'pengguna'), 'penumpang'],
            'pesanan' => ['Pesanan', url('admin', 'pesanan'), 'rute'],
            'pengaturan' => ['Pengaturan', url('admin', 'pengaturan'), 'dompet'],
            'profil' => ['Profil', url('akun', 'profil'), 'pengguna'],
        ];
    }
    return [
        'pesan' => ['Pesan', url('pesanan', 'buat'), 'navigasi'],
        'tawaran' => ['Tawaran', url('tawaran', 'masuk'), 'label'],
        'riwayat' => ['Riwayat', url('pesanan', 'riwayat'), 'jam'],
        'profil' => ['Profil', url('akun', 'profil'), 'pengguna'],
    ];
}

/** Format tanggal berbahasa Indonesia, mis. "30 Nov 2026, 19.12". */
function tanggal_id(int $waktu, bool $denganJam = true, bool $bulanPanjang = false): string
{
    $pendek = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $panjang = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $bulan = ($bulanPanjang ? $panjang : $pendek)[(int) date('n', $waktu)];
    $teks = date('j', $waktu) . ' ' . $bulan . ' ' . date('Y', $waktu);
    return $denganJam ? $teks . ', ' . date('H.i', $waktu) : $teks;
}

/** Kepala halaman: judul, keterangan, dan tombol aksi opsional (HTML). */
function kepala_halaman(string $judul, string $keterangan = '', string $aksiHtml = ''): void
{
    ?>
    <div class="kepala-halaman">
        <div>
            <h1><?= e($judul) ?></h1>
            <?php if ($keterangan !== ''): ?><p><?= e($keterangan) ?></p><?php endif; ?>
        </div>
        <?php if ($aksiHtml !== ''): ?><div class="kepala-aksi"><?= $aksiHtml ?></div><?php endif; ?>
    </div>
    <?php
}

function inisial(string $nama): string
{
    $kata = preg_split('/\s+/', trim($nama)) ?: [];
    $huruf = '';
    foreach (array_slice($kata, 0, 2) as $k) {
        $huruf .= mb_strtoupper(mb_substr($k, 0, 1));
    }
    return $huruf !== '' ? $huruf : '?';
}

/** Peran untuk tampilan: dari sesi; kalau belum login boleh dipaksa lewat ?sebagai= untuk pratinjau. */
function peran_tampilan(string $bawaan = 'penumpang'): string
{
    $peran = $_SESSION['pengguna']['peran'] ?? ($_GET['sebagai'] ?? $bawaan);
    return in_array($peran, ['driver', 'admin'], true) ? $peran : 'penumpang';
}

/** Token CSRF sederhana untuk form. */
function token_csrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function input_csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . e(token_csrf()) . '">';
}

/** Kendaraan contoh untuk pratinjau; ?jenis=motor menampilkan driver motor. */
function kendaraan_contoh(): array
{
    return ($_GET['jenis'] ?? '') === 'motor' ? data_contoh('kendaraan_motor') : data_contoh('kendaraan');
}

/** Daftar layanan dari konfigurasi: ['motor' => [...], 'mobil' => [...]]. */
function daftar_layanan(): array
{
    $layanan = konfigurasi_aplikasi()['layanan'] ?? [];
    if ($layanan === []) {
        $layanan = ['mobil' => ['nama' => 'Mobil', 'keterangan' => '', 'tarif_per_km' => (int) (konfigurasi_aplikasi()['tarif_per_km'] ?? 5000), 'tarif_minimum' => 15000, 'kapasitas' => 4]];
    }
    return $layanan;
}

/** Info satu layanan; kode tidak dikenal dianggap mobil. */
function info_layanan(?string $kode): array
{
    $semua = daftar_layanan();
    $kode = isset($semua[(string) $kode]) ? (string) $kode : 'mobil';
    return ['kode' => $kode] + $semua[$kode];
}

/** Lencana kecil berisi ikon + nama layanan. */
function lencana_layanan(?string $kode): string
{
    $info = info_layanan($kode);
    return '<span class="lencana-layanan lencana-layanan-' . e($info['kode']) . '">' . ikon($info['kode'], 14) . e($info['nama']) . '</span>';
}

/** Label + warna status pesanan. */
function label_status(string $status): array
{
    return match ($status) {
        'menunggu' => ['Menunggu tawaran', 'kuning'],
        'diterima', 'menuju_jemput' => ['Driver menuju lokasi', 'biru'],
        'tiba' => ['Driver sudah sampai', 'biru'],
        'berjalan' => ['Dalam perjalanan', 'biru'],
        'selesai' => ['Selesai', 'hijau'],
        'dibatalkan' => ['Dibatalkan', 'abu'],
        default => [ucfirst($status), 'abu'],
    };
}

/* =========================================================
   Autentikasi & aksi form
   ========================================================= */

/** URL beranda sesuai peran. */
function url_beranda(?string $peran = null): string
{
    $peran ??= $_SESSION['pengguna']['peran'] ?? null;
    return match ($peran) {
        'driver' => url('driver', 'beranda'),
        'admin' => url('admin', 'beranda'),
        default => url('pesanan', 'buat'),
    };
}

/** Wajib login (dan opsional peran tertentu); kalau tidak, alihkan. */
function wajib_masuk(?string $peran = null): void
{
    if (!pengguna_sudah_masuk()) {
        $_SESSION['flash'] = ['jenis' => 'info', 'pesan' => 'Silakan masuk dulu untuk melanjutkan.'];
        alihkan(url('akun', 'masuk'));
    }
    // Segarkan data akun di sesi (nama, rating, dll.) paling lama tiap 60 detik.
    if (($_SESSION['pengguna_disegarkan'] ?? 0) < time() - 60) {
        try {
            require_once dirname(__DIR__) . '/modul/akun/data/kueri_pengguna.php';
            $baru = cari_pengguna_id((int) $_SESSION['pengguna']['id']);
            if ($baru === null) {
                $_SESSION = [];
                alihkan(url('akun', 'masuk'));
            }
            simpan_sesi_pengguna($baru);
            $_SESSION['pengguna_disegarkan'] = time();
        } catch (Throwable $e) {
            // database sedang bermasalah: pakai data sesi yang ada
        }
    }
    cek_akun_nonaktif(false);
    if ($peran !== null && !pengguna_memiliki_peran($peran)) {
        alihkan(url_beranda());
    }
}

/** Status akun langsung dari database (nonaktif oleh admin). */
function akun_dinonaktifkan(int $id): ?string
{
    require_once dirname(__DIR__) . '/inti/db.php';
    $stmt = db()->prepare('SELECT nonaktif, alasan_nonaktif FROM pengguna WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    return $r && (int) $r['nonaktif'] === 1 ? ((string) ($r['alasan_nonaktif'] ?? '') ?: 'tanpa alasan') : null;
}

/** Akun yang dinonaktifkan admin langsung dikeluarkan (atau dibalas 403 untuk API). */
function cek_akun_nonaktif(bool $api): void
{
    try {
        $alasan = akun_dinonaktifkan((int) $_SESSION['pengguna']['id']);
    } catch (Throwable $e) {
        return;
    }
    if ($alasan === null) {
        return;
    }
    if ($api) {
        kirim_json(['ok' => false, 'pesan' => 'Akunmu dinonaktifkan admin.'], 403);
    }
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['flash'] = ['jenis' => 'galat', 'pesan' => 'Akunmu dinonaktifkan admin. Alasan: ' . $alasan . '. Hubungi admin TawarJalan bila ini keliru.'];
    alihkan(url('akun', 'masuk'));
}

/** Catat tindakan admin terhadap pengguna. */
function catat_log_admin(int $idPengguna, string $aksi, ?string $alasan): void
{
    $idAdmin = (int) ($_SESSION['pengguna']['id'] ?? 0);
    $stmt = db()->prepare('INSERT INTO log_admin (id_admin, id_pengguna, aksi, alasan) VALUES (?, ?, ?, ?)');
    $stmt->bind_param('iiss', $idAdmin, $idPengguna, $aksi, $alasan);
    $stmt->execute();
}

/** Kirim pemberitahuan ke pengguna (muncul sekali di halaman berikutnya yang dibuka). */
function kirim_pemberitahuan(int $idPengguna, string $pesan, string $jenis = 'info'): void
{
    $stmt = db()->prepare('INSERT INTO pemberitahuan (id_pengguna, jenis, pesan) VALUES (?, ?, ?)');
    $stmt->bind_param('iss', $idPengguna, $jenis, $pesan);
    $stmt->execute();
}

/** Ambil pemberitahuan yang belum dibaca lalu tandai sudah dibaca. */
function ambil_pemberitahuan(): array
{
    if (!pengguna_sudah_masuk()) {
        return [];
    }
    try {
        require_once dirname(__DIR__) . '/inti/db.php';
        $id = (int) $_SESSION['pengguna']['id'];
        $stmt = db()->prepare('SELECT id, jenis, pesan, dibuat FROM pemberitahuan WHERE id_pengguna = ? AND dibaca = 0 ORDER BY id ASC LIMIT 5');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        if ($data) {
            $u = db()->prepare('UPDATE pemberitahuan SET dibaca = 1 WHERE id_pengguna = ? AND dibaca = 0');
            $u->bind_param('i', $id);
            $u->execute();
        }
        return $data;
    } catch (Throwable $e) {
        return [];
    }
}

/** Keempat dokumen verifikasi driver sudah ada? */
function dokumen_lengkap(array $v): bool
{
    foreach (['sim', 'stnk', 'foto_kendaraan', 'foto_wajah'] as $k) {
        if (empty($v[$k])) {
            return false;
        }
    }
    return true;
}

/** Hentikan aksi kalau bukan POST atau token CSRF tidak cocok. */
function wajib_post_csrf(string $kembaliKe): void
{
    $token = (string) ($_POST['csrf'] ?? '');
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || $token === '' || !hash_equals((string) ($_SESSION['csrf'] ?? ''), $token)) {
        $_SESSION['flash'] = ['jenis' => 'galat', 'pesan' => 'Sesi formulir kedaluwarsa. Silakan coba lagi.'];
        alihkan($kembaliKe);
    }
}

/** Simpan pesan galat + isian lama lalu kembali ke form. */
function kembali_galat(string $pesan, string $url, array $inputLama = []): never
{
    $_SESSION['flash'] = ['jenis' => 'galat', 'pesan' => $pesan];
    $_SESSION['input_lama'] = $inputLama;
    alihkan($url);
}

function flash_sukses(string $pesan): void
{
    $_SESSION['flash'] = ['jenis' => 'sukses', 'pesan' => $pesan];
}

/** Pesan ramah kalau MySQL belum jalan / gagal. */
function pesan_galat_db(Throwable $e): string
{
    $kode = $e instanceof mysqli_sql_exception ? $e->getCode() : 0;
    if (in_array($kode, [2002, 2003, 2005, 2006], true)) {
        return 'Database belum tersambung. Pastikan MySQL di Laragon sudah di-Start, lalu coba lagi.';
    }
    if ($kode === 1045) {
        return 'Username/password MySQL salah. Periksa konfigurasi/basisdata.php.';
    }
    return 'Terjadi kesalahan database: ' . $e->getMessage();
}

/** Kendaraan untuk tampilan: dari database kalau driver sudah login, kalau belum pakai data contoh. */
function kendaraan_aktif(): array
{
    if (pengguna_sudah_masuk() && pengguna_memiliki_peran('driver')) {
        require_once dirname(__DIR__) . '/modul/driver/data/kueri_kendaraan.php';
        $k = ambil_kendaraan_driver((int) $_SESSION['pengguna']['id']);
        return $k ?? ['jenis' => 'mobil', 'merek' => '', 'warna' => '', 'plat' => '', 'kursi' => 4];
    }
    return kendaraan_contoh();
}

/** Kirim respons JSON lalu hentikan eksekusi (untuk endpoint api_*). */
function kirim_json(array $data, int $kode = 200): never
{
    http_response_code($kode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Untuk endpoint JSON: wajib login (dan peran), kalau tidak balas 401/403. */
function api_wajib_masuk(?string $peran = null): array
{
    if (!pengguna_sudah_masuk()) {
        kirim_json(['ok' => false, 'pesan' => 'Sesi habis, silakan masuk lagi.'], 401);
    }
    if ($peran !== null && !pengguna_memiliki_peran($peran)) {
        kirim_json(['ok' => false, 'pesan' => 'Tidak diizinkan.'], 403);
    }
    cek_akun_nonaktif(true);
    return $_SESSION['pengguna'];
}

/** Untuk endpoint JSON yang mengubah data: wajib POST + token CSRF. */
function api_wajib_post_csrf(): void
{
    $token = (string) ($_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || $token === '' || !hash_equals((string) ($_SESSION['csrf'] ?? ''), $token)) {
        kirim_json(['ok' => false, 'pesan' => 'Token formulir tidak valid. Muat ulang halaman.'], 419);
    }
}

/** Render potongan tampilan (partial) menjadi string HTML. */
function render_bagian(string $file, array $variabel): string
{
    extract($variabel, EXTR_SKIP);
    ob_start();
    require $file;
    return (string) ob_get_clean();
}

/** Perkiraan menit tiba driver dari jarak garis lurus (km). */
function perkiraan_menit(?float $km, string $layanan = 'mobil'): ?int
{
    if ($km === null) {
        return null;
    }
    $kecepatan = $layanan === 'motor' ? 25 : 20; // km/jam rata-rata dalam kota
    return max(1, (int) round($km * 1.3 / $kecepatan * 60));
}

/** Jarak garis lurus (km) dua titik. */
function jarak_km(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $r = 6371;
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
    return 2 * $r * asin(sqrt($a));
}

/** Nomor HP Indonesia -> format wa.me (62...). */
function nomor_wa(string $hp): string
{
    $angka = preg_replace('/\D+/', '', $hp);
    return str_starts_with($angka, '0') ? '62' . substr($angka, 1) : $angka;
}


/** Permintaan dari fetch() yang meminta jawaban JSON. */
function ingin_json(): bool
{
    return str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
}

/** Balas aksi form: JSON untuk fetch(), atau flash + redirect untuk form biasa. */
function balas_aksi(bool $ok, string $pesan, string $kembaliKe, array $tambahan = []): never
{
    if (ingin_json()) {
        kirim_json(['ok' => $ok, 'pesan' => $pesan] + $tambahan, $ok ? 200 : 422);
    }
    $_SESSION['flash'] = ['jenis' => $ok ? 'sukses' : 'galat', 'pesan' => $pesan];
    alihkan($kembaliKe);
}

/** Kode layanan utama driver: mobil berkursi 6+ = Mobil XL (kalau layanannya tersedia). */
function layanan_driver(array $kendaraan): string
{
    $jenis = (string) ($kendaraan['jenis'] ?? 'mobil');
    if ($jenis === 'mobil' && (int) ($kendaraan['kursi'] ?? 4) >= 6 && isset(daftar_layanan()['mobil_xl'])) {
        return 'mobil_xl';
    }
    return info_layanan($jenis)['kode'];
}

/** Semua layanan yang boleh diambil driver: driver Mobil XL juga boleh ambil order Mobil biasa. */
function layanan_dilayani(string $kodeDriver): array
{
    return $kodeDriver === 'mobil_xl' ? ['mobil_xl', 'mobil'] : [$kodeDriver];
}

/** Data kerja driver yang sedang login: kendaraan, layanan, status, kelengkapan. */
function konteks_driver(): array
{
    require_once dirname(__DIR__) . '/modul/driver/data/kueri_kendaraan.php';
    require_once dirname(__DIR__) . '/modul/driver/data/kueri_driver.php';
    $id = (int) $_SESSION['pengguna']['id'];
    $kendaraan = ambil_kendaraan_driver($id) ?? ['jenis' => 'mobil', 'merek' => '', 'warna' => '', 'plat' => '', 'kursi' => 4];
    return [
        'id' => $id,
        'kendaraan' => $kendaraan,
        'layanan' => info_layanan(layanan_driver($kendaraan)),
        'dilayani' => layanan_dilayani(layanan_driver($kendaraan)),
        'status' => $status = ambil_status_driver($id),
        'lengkap' => trim((string) $kendaraan['merek']) !== '' && trim((string) $kendaraan['plat']) !== '',
        'verifikasi' => $verifikasi = verifikasi_driver($id),
        'aktif' => $verifikasi['status'] === 'aktif' && dokumen_lengkap($verifikasi),
        'radius' => (float) ($status['radius_km'] ?? null ?: (konfigurasi_aplikasi()['radius_driver_km'] ?? 3)),
        'arah_pulang' => !empty($status['arah_pulang']),
        'rumah' => ($_SESSION['pengguna']['alamat_lat'] ?? null) !== null
            ? [(float) $_SESSION['pengguna']['alamat_lat'], (float) $_SESSION['pengguna']['alamat_lng']] : null,
    ];
}


/* =========================================================
   Foto profil, unggahan aman, verifikasi driver
   ========================================================= */

const MAKS_UNGGAH_BYTE = 2 * 1024 * 1024;

/** Folder unggahan. Foto profil bisa dilihat publik; dokumen driver (SIM, STNK, dll.) privat di luar publik/. */
function folder_unggah(bool $publik): string
{
    $akar = dirname(__DIR__);
    $folder = $publik ? $akar . '/publik/unggah/foto' : $akar . '/unggah_privat/dokumen';
    if (!is_dir($folder)) {
        mkdir($folder, 0775, true);
    }
    // Cegah eksekusi skrip & akses langsung (Apache/Laragon).
    $ht = dirname($folder) . '/.htaccess';
    if (!is_file($ht)) {
        file_put_contents($ht, $publik
            ? "Options -Indexes\n<FilesMatch \"\\.(?i:php\\d?|phtml|phar|cgi|pl|py|sh)$\">\n    Require all denied\n</FilesMatch>\n<IfModule mod_php.c>\n    php_flag engine off\n</IfModule>\n"
            : "Require all denied\n");
    }
    return $folder;
}

/**
 * Validasi lalu simpan satu file gambar (JPG/PNG, maks 2 MB) dengan nama acak.
 * @return string nama file tersimpan
 * @throws RuntimeException pesan galat untuk pengguna
 */
function simpan_unggahan(array $file, bool $publik, string $label = 'File'): string
{
    $kode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($kode === UPLOAD_ERR_INI_SIZE || $kode === UPLOAD_ERR_FORM_SIZE) {
        throw new RuntimeException($label . ' terlalu besar. Maksimal 2 MB.');
    }
    if ($kode !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
        throw new RuntimeException($label . ' gagal diunggah. Coba lagi.');
    }
    if ((int) $file['size'] > MAKS_UNGGAH_BYTE) {
        throw new RuntimeException($label . ' terlalu besar. Maksimal 2 MB.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) ?: '';
    $ekstensi = ['image/jpeg' => 'jpg', 'image/png' => 'png'][$mime] ?? null;
    if ($ekstensi === null || @getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException($label . ' harus berupa gambar JPG atau PNG.');
    }
    $nama = bin2hex(random_bytes(16)) . '.' . $ekstensi;
    if (!move_uploaded_file($file['tmp_name'], folder_unggah($publik) . '/' . $nama)) {
        throw new RuntimeException($label . ' gagal disimpan di server.');
    }
    return $nama;
}

/** Hapus file unggahan lama (nama sudah divalidasi pola acak, jadi aman dari path traversal). */
function hapus_unggahan(?string $nama, bool $publik): void
{
    if ($nama && preg_match('/^[a-f0-9]{32}\.(jpg|png)$/', $nama)) {
        $f = folder_unggah($publik) . '/' . $nama;
        if (is_file($f)) {
            @unlink($f);
        }
    }
}

function url_foto(?string $foto): ?string
{
    return $foto && preg_match('/^[a-f0-9]{32}\.(jpg|png)$/', $foto) && is_file(dirname(__DIR__) . '/publik/unggah/foto/' . $foto)
        ? url_dasar() . '/unggah/foto/' . $foto
        : null;
}

/** Avatar: foto profil kalau ada, kalau tidak inisial nama. */
function avatar(string $nama, ?string $foto = null, string $kelas = ''): string
{
    $src = url_foto($foto);
    $kelasAkhir = trim('avatar ' . $kelas . ($src ? ' avatar-foto' : ''));
    return $src
        ? '<span class="' . e($kelasAkhir) . '"><img src="' . e($src) . '" alt="Foto ' . e($nama) . '" loading="lazy"></span>'
        : '<span class="' . e($kelasAkhir) . '">' . e(inisial($nama)) . '</span>';
}

/** Status verifikasi driver: ['status' => belum|menunggu|aktif|ditolak, ...]. */
function verifikasi_driver(int $idDriver): array
{
    require_once dirname(__DIR__) . '/inti/db.php';
    $stmt = db()->prepare('SELECT * FROM verifikasi_driver WHERE id_driver = ? LIMIT 1');
    $stmt->bind_param('i', $idDriver);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: ['id_driver' => $idDriver, 'status' => 'belum', 'alasan' => null, 'catatan' => null,
        'sim' => null, 'stnk' => null, 'foto_kendaraan' => null, 'foto_wajah' => null, 'diajukan' => null, 'diperiksa' => null];
}

function label_verifikasi(string $status): array
{
    return [
        'belum' => ['Belum diverifikasi', 'abu'],
        'menunggu' => ['Menunggu verifikasi admin', 'kuning'],
        'aktif' => ['Terverifikasi', 'hijau'],
        'ditolak' => ['Verifikasi ditolak', 'merah'],
    ][$status] ?? ['Belum diverifikasi', 'abu'];
}

/** Order untuk driver sesuai status, radius pilihan, dan mode arah pulang. */
function order_untuk_driver(array $d, int $batasDetik): array
{
    if (!$d['aktif'] || !$d['status']['online']) {
        return [];
    }
    $daftar = pesanan_sekitar($d['id'], $d['layanan']['kode'], $d['status']['lat'], $d['status']['lng'], $d['radius'], $batasDetik);
    if ($d['arah_pulang'] && $d['rumah'] && $d['status']['lat'] !== null) {
        [$rLat, $rLng] = $d['rumah'];
        $kini = jarak_km((float) $d['status']['lat'], (float) $d['status']['lng'], $rLat, $rLng);
        // Searah pulang: tujuan order lebih dekat ke rumah daripada posisi driver sekarang (toleransi 1 km).
        $daftar = array_values(array_filter($daftar, fn ($o) =>
            jarak_km((float) $o['tujuan_lat'], (float) $o['tujuan_lng'], $rLat, $rLng) < $kini - 1));
    }
    return $daftar;
}

/** Nama layanan untuk di tengah kalimat: "mobil", "mobil XL" (singkatan tetap kapital). */
function nama_layanan_kecil(string $nama): string
{
    return preg_replace('/\bxl\b/', 'XL', mb_strtolower($nama));
}

/** Jumlah item yang perlu ditangani admin, untuk badge menu. */
function badge_admin(): array
{
    try {
        require_once dirname(__DIR__) . '/inti/db.php';
        return [
            'verifikasi' => (int) db()->query("SELECT COUNT(*) FROM verifikasi_driver WHERE status = 'menunggu'")->fetch_row()[0],
            'laporan' => (int) db()->query("SELECT COUNT(*) FROM laporan WHERE status = 'baru'")->fetch_row()[0],
        ];
    } catch (Throwable $e) {
        return [];
    }
}
