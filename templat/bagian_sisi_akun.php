<?php

declare(strict_types=1);

/** Panel kiri halaman masuk/daftar: ilustrasi kota + tawaran yang melayang. Variabel opsional: $sloganAkun, $teksAkun. */
$namaApp = konfigurasi_aplikasi()['nama_aplikasi'] ?? 'TawarJalan';
?>
<section class="akun-sisi" aria-label="Tentang <?= e($namaApp) ?>">
    <svg class="akun-kota" viewBox="0 0 600 800" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
        <defs>
            <radialGradient id="cahaya" cx="78%" cy="18%" r="70%"><stop offset="0" stop-color="#1b8a81" stop-opacity=".55"/><stop offset="1" stop-color="#0b3532" stop-opacity="0"/></radialGradient>
        </defs>
        <rect width="600" height="800" fill="url(#cahaya)"/>
        <g stroke="#ffffff" stroke-opacity=".07" stroke-width="14" fill="none">
            <path d="M-20 140 H620"/><path d="M-20 330 H620"/><path d="M-20 560 H620"/><path d="M-20 720 H620"/>
            <path d="M90 -20 V820"/><path d="M260 -20 V820"/><path d="M430 -20 V820"/><path d="M560 -20 V820"/>
        </g>
        <g stroke="#ffffff" stroke-opacity=".05" stroke-width="5" fill="none">
            <path d="M-20 240 H620"/><path d="M-20 450 H620"/><path d="M175 -20 V820"/><path d="M345 -20 V820"/><path d="M-20 820 L620 260"/>
        </g>
        <rect x="282" y="350" width="126" height="84" rx="10" fill="#1b8a81" fill-opacity=".18"/>
        <rect x="112" y="580" width="128" height="120" rx="10" fill="#1b8a81" fill-opacity=".12"/>
        <g class="rute-kota">
            <path d="M90 240 H260 V140 H560" stroke="#ffc533" stroke-width="5" fill="none" stroke-linecap="round" stroke-linejoin="round" stroke-dasharray="2 14"/>
            <circle cx="90" cy="240" r="13" fill="#0b3532" stroke="#12a197" stroke-width="7"/>
            <rect x="548" y="128" width="24" height="24" rx="6" fill="#0b3532" stroke="#e4572e" stroke-width="7"/>
        </g>
    </svg>

    <a class="merek" href="<?= e(url('akun', 'masuk')) ?>">
        <span class="merek-tanda"><?= logo_merek(34) ?></span>
        <span><?= e($namaApp) ?></span>
    </a>

    <span class="akun-gelembung" style="top:9%;right:12%"><span class="avatar">WN</span>Rp17.000</span>
    <span class="akun-gelembung dipilih" style="top:20%;left:44%"><span class="avatar">AP</span>Rp15.000</span>
    <span class="akun-gelembung" style="top:21%;right:4%"><span class="avatar">BS</span>Rp18.000</span>

    <div class="akun-judul">
        <h2 class="akun-slogan"><?= $sloganAkun ?? 'Kamu tawar, <em>driver pilih.</em>' ?></h2>
        <p class="akun-teks"><?= e($teksAkun ?? 'Naik mobil dengan harga yang kamu ajukan sendiri. Driver di sekitar memberi tawaran, kamu yang menentukan.') ?></p>
    </div>

    <div class="akun-struk" aria-hidden="true">
        <div class="akun-struk-kepala">
            <span class="avatar avatar-kecil">AP</span>
            <div><strong>Agus menerima tawaranmu</strong><span>Honda Brio · AB 8812 KC · tiba 2 menit</span></div>
        </div>
        <div class="akun-struk-baris"><span>Tarif rekomendasi</span><s>Rp17.000</s></div>
        <div class="akun-struk-baris"><span>Kamu bayar <span class="akun-struk-hemat">Hemat Rp2.000</span></span><strong>Rp15.000</strong></div>
    </div>
</section>
