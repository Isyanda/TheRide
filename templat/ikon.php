<?php

declare(strict_types=1);

/**
 * Ikon SVG garis (gaya Lucide, lisensi ISC) yang dipakai di seluruh tampilan.
 * Contoh: <?= ikon('mobil') ?> atau <?= ikon('bintang', 14, 'ikon-isi') ?>
 */
function ikon(string $nama, int $ukuran = 18, string $kelas = ''): string
{
    static $jalur = [
        'beranda' => '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/>',
        'peta' => '<path d="M3 6l6-3 6 3 6-3v15l-6 3-6-3-6 3z"/><path d="M9 3v15M15 6v15"/>',
        'jam' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'pengguna' => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'penumpang' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'mobil' => '<path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/><circle cx="7" cy="17" r="2"/><path d="M9 17h6"/><circle cx="17" cy="17" r="2"/>',
        'motor' => '<circle cx="5.5" cy="17" r="3.5"/><circle cx="18.5" cy="17" r="3.5"/><path d="M5.5 17 9 11h5.5l4 6"/><path d="M14.5 11 13 6h3l1.5 3"/><path d="M9 11 7.5 8H5"/>',
        'bintang' => '<path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01z"/>',
        'surel' => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
        'gembok' => '<rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'telepon' => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/>',
        'mata' => '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
        'keluar' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/>',
        'dompet' => '<path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/>',
        'rute' => '<circle cx="6" cy="19" r="3"/><path d="M9 19h8.5a3.5 3.5 0 0 0 0-7h-11a3.5 3.5 0 0 1 0-7H15"/><circle cx="18" cy="5" r="3"/>',
        'label' => '<path d="M12 2H2v10l9.29 9.29a2.41 2.41 0 0 0 3.42 0l6.58-6.58a2.41 2.41 0 0 0 0-3.42z"/><path d="M7 7h.01"/>',
        'lokasi-saya' => '<path d="M2 12h3M19 12h3M12 2v3M12 19v3"/><circle cx="12" cy="12" r="7"/><circle cx="12" cy="12" r="3"/>',
        'centang' => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="M22 4 12 14.01l-3-3"/>',
        'navigasi' => '<path d="M3 11l19-9-9 19-2-8z"/>',
        'perisai' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
        'cari' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'kanan' => '<path d="m9 18 6-6-6-6"/>',
        'silang' => '<path d="M18 6 6 18M6 6l12 12"/>',
        'kotak-masuk' => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>',
        'kalender' => '<rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'tukar' => '<path d="m21 16-4 4-4-4M17 20V4M3 8l4-4 4 4M7 4v16"/>',
        'grafik' => '<path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/>',
        'sinyal' => '<path d="M2 20h.01M7 20v-4M12 20v-8M17 20V8M22 4v16"/>',
        'simpan' => '<path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><path d="M17 21v-8H7v8M7 3v5h8"/>',
        'kartu-id' => '<rect width="20" height="14" x="2" y="5" rx="2"/><circle cx="8" cy="12" r="2"/><path d="M14 10h4M14 14h4"/>',
        'palet' => '<circle cx="13.5" cy="6.5" r=".5"/><circle cx="17.5" cy="10.5" r=".5"/><circle cx="8.5" cy="7.5" r=".5"/><circle cx="6.5" cy="12.5" r=".5"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.93 0 1.65-.75 1.65-1.69 0-.44-.18-.84-.44-1.13-.29-.29-.44-.65-.44-1.13a1.64 1.64 0 0 1 1.67-1.67h2c3.05 0 5.56-2.5 5.56-5.56C22 6.04 17.5 2 12 2z"/>',
        'tambah' => '<path d="M12 5v14M5 12h14"/>',
        'kurang' => '<path d="M5 12h14"/>',
    ];
    $isi = $jalur[$nama] ?? ($nama === 'mobil_xl' ? $jalur['mobil'] : '');
    $kelasAkhir = trim('ikon ' . $kelas);
    return '<svg class="' . $kelasAkhir . '" width="' . $ukuran . '" height="' . $ukuran . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $isi . '</svg>';
}

/** Logo merek TawarJalan. */
function logo_merek(int $ukuran = 32): string
{
    return '<svg class="logo" width="' . $ukuran . '" height="' . $ukuran . '" viewBox="0 0 32 32" aria-hidden="true">'
        . '<rect width="32" height="32" rx="9" fill="currentColor"/>'
        . '<path d="M8 21.5c3-0 4.5-2 6-5s3-5 6-5h4" stroke="#fff" stroke-width="2.4" fill="none" stroke-linecap="round"/>'
        . '<circle cx="8" cy="21.5" r="2.6" fill="#fff"/>'
        . '<path d="M22 8.5l3 3-3 3" stroke="#f2b43a" stroke-width="2.4" fill="none" stroke-linecap="round" stroke-linejoin="round"/>'
        . '</svg>';
}

/**
 * Ilustrasi kendaraan tampak samping (gaya datar) untuk kartu layanan.
 * $warna: warna bodi kendaraan.
 */
function ilustrasi_kendaraan(string $jenis, int $lebar = 96, string $warna = '#12756e'): string
{
    if ($jenis === 'mobil_xl') {
        return ilustrasi_mpv($lebar, $warna);
    }
    $tinggi = (int) round($lebar * 0.5);
    $w = e($warna);
    if ($jenis === 'motor') {
        $isi = '<ellipse cx="60" cy="55" rx="46" ry="3" fill="#0f1f1d" opacity=".10"/>'
            // bodi belakang + dek
            . '<path d="M18 40c0-9 7-15 17-15h18c5 0 7 3 7 7v6h16l6-4h6l-5 12H24c-3.5 0-6-2.5-6-6Z" fill="' . $w . '"/>'
            // jok
            . '<rect x="28" y="19" width="27" height="7" rx="3.5" fill="#0f1f1d"/>'
            // tiang depan & stang
            . '<path d="M86 36 96 12" stroke="#0f1f1d" stroke-width="4" stroke-linecap="round"/>'
            . '<path d="M90 12h12" stroke="#0f1f1d" stroke-width="4" stroke-linecap="round"/>'
            // tameng depan
            . '<path d="M84 38 92 18c2-4 6-4 7 0l-5 22Z" fill="' . $w . '"/>'
            . '<circle cx="98" cy="22" r="2.6" fill="#ffc533"/>'
            // roda
            . '<circle cx="30" cy="46" r="10" fill="#0f1f1d"/><circle cx="30" cy="46" r="4" fill="#cfd6d4"/>'
            . '<circle cx="92" cy="46" r="10" fill="#0f1f1d"/><circle cx="92" cy="46" r="4" fill="#cfd6d4"/>';
    } else {
        $isi = '<ellipse cx="60" cy="55" rx="54" ry="3" fill="#0f1f1d" opacity=".10"/>'
            // bodi
            . '<path d="M8 38c0-6 3-9 9-10l17-2 12-12c2-2 5-3 8-3h27c4 0 7 1 9 4l9 11 10 2c5 1 8 4 8 9v5c0 2-1 3-3 3H11c-2 0-3-1-3-3Z" fill="' . $w . '"/>'
            // kaca
            . '<path d="M40 26 50 16c1-1 2-2 4-2h9v12Z" fill="#dff1ee"/>'
            . '<path d="M67 14h14c2 0 3 1 4 2l8 10H67Z" fill="#dff1ee"/>'
            // garis pintu & lampu
            . '<path d="M65 28v16" stroke="#0f1f1d" stroke-opacity=".18" stroke-width="1.5"/>'
            . '<rect x="104" y="31" width="7" height="4" rx="2" fill="#ffc533"/>'
            . '<rect x="9" y="31" width="5" height="4" rx="2" fill="#e4572e"/>'
            // roda
            . '<circle cx="31" cy="46" r="10" fill="#0f1f1d"/><circle cx="31" cy="46" r="4" fill="#cfd6d4"/>'
            . '<circle cx="91" cy="46" r="10" fill="#0f1f1d"/><circle cx="91" cy="46" r="4" fill="#cfd6d4"/>';
    }
    return '<svg class="ilustrasi" width="' . $lebar . '" height="' . $tinggi . '" viewBox="0 0 120 60" aria-hidden="true" focusable="false">' . $isi . '</svg>';
}

/** Ilustrasi MPV 6 kursi (lebih panjang & tinggi dari mobil biasa), gaya datar. */
function ilustrasi_mpv(int $lebar = 96, string $warna = '#e4572e'): string
{
    $tinggi = (int) round($lebar * 0.5);
    $w = e($warna);
    $isi = '<ellipse cx="60" cy="55" rx="52" ry="3" fill="#0f1f1d" opacity=".10"/>'
        . '<path d="M8 44V30c0-3 1.5-5 4-6.5L26 15c2-1.2 4-2 7-2h44c4 0 6 1 9 4l12 12c6 1 14 3 14 9v6c0 2-1.5 3.5-3.5 3.5H11.5C9.5 47.5 8 46 8 44Z" fill="' . $w . '"/>'
        . '<path d="M28 18h18v12H17l6-8c1.4-2 3-4 5-4Z" fill="#dff1ee"/>'
        . '<path d="M50 18h18v12H50Z" fill="#dff1ee"/>'
        . '<path d="M72 18h6c2 0 3.5 .8 5 2.3l8 9.7H72Z" fill="#dff1ee"/>'
        . '<path d="M8 38h104" stroke="#0f1f1d" stroke-opacity=".12" stroke-width="2"/>'
        . '<circle cx="30" cy="48" r="8" fill="#0f1f1d"/><circle cx="30" cy="48" r="3.4" fill="#e9ecea"/>'
        . '<circle cx="90" cy="48" r="8" fill="#0f1f1d"/><circle cx="90" cy="48" r="3.4" fill="#e9ecea"/>'
        . '<rect x="104" y="33" width="6" height="4" rx="2" fill="#ffc533"/>';
    return '<svg class="ilustrasi" width="' . $lebar . '" height="' . $tinggi . '" viewBox="0 0 120 60" aria-hidden="true">' . $isi . '</svg>';
}
