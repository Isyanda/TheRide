<?php

declare(strict_types=1);

if (pengguna_sudah_masuk()) {
    arahkan_setelah_login();
}
$flash = ambil_pesan();
$judulHalaman = 'Masuk';
$butuhPeta = false;
require dirname(__DIR__, 3) . '/templates/kepala.php';
?>
<main class="auth-desktop">
    <section>
        <div class="brand-lockup">
            <span class="brand-icon lg" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 28 28" fill="none">
                    <path d="M6 21C6 15 11 15 14 14C17 13 22 13 22 7" stroke="#FFFFFF" stroke-width="2.6" stroke-linecap="round"/>
                    <circle cx="6" cy="21" r="3" fill="#A6E3DA" stroke="#FFFFFF" stroke-width="1.5"/>
                    <circle cx="22" cy="7" r="3.4" fill="#E4572E" stroke="#FFFFFF" stroke-width="1.5"/>
                </svg>
            </span>
            <span class="brand-name lg">TheRide</span>
        </div>

        <h1 class="auth-hero-title">Finding a ride anywhere never been easier</h1>
        <p class="auth-hero-sub">Masuk untuk memesan mobil dengan tarif pilihanmu sendiri, atau mulai menerima penumpang di sekitarmu.</p>

        <div class="hero-preview-card">
            <div class="hero-mini-map">
                <svg viewBox="0 0 460 150" width="100%" height="100%" preserveAspectRatio="xMidYMid slice">
                    <rect width="460" height="150" fill="#EFECE2"/>
                    <rect x="20" y="14" width="90" height="50" rx="8" fill="#D8E3C6"/>
                    <rect x="132" y="14" width="104" height="50" rx="8" fill="#E6E1D3"/>
                    <rect x="258" y="14" width="84" height="50" rx="8" fill="#D8E3C6"/>
                    <rect x="364" y="14" width="76" height="50" rx="8" fill="#E6E1D3"/>
                    <rect x="20" y="88" width="120" height="50" rx="8" fill="#E6E1D3"/>
                    <rect x="160" y="88" width="120" height="50" rx="8" fill="#D8E3C6"/>
                    <rect x="302" y="88" width="138" height="50" rx="8" fill="#E6E1D3"/>
                    <path d="M-10 130 C120 108, 220 68, 470 28" stroke="#C1DFEE" stroke-width="15" fill="none"/>
                    <path d="M0 76 H460 M122 0 V150 M248 0 V150 M354 0 V150" stroke="#FFFFFF" stroke-width="10"/>
                    <path d="M122 118 V76 H248 V36 H354" stroke="#12756E" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
                    <circle cx="122" cy="118" r="7.5" fill="#12756E" stroke="#FFFFFF" stroke-width="2.5"/>
                    <circle cx="354" cy="36" r="7.5" fill="#E4572E" stroke="#FFFFFF" stroke-width="2.5"/>
                </svg>
            </div>
            <div class="hero-feature-row">
                <div class="hero-feature">
                    <strong>Tawar Harga</strong>
                    <span>Ajukan tarif sesuai budget</span>
                </div>
                <div class="hero-feature">
                    <strong>Pilih Driver</strong>
                    <span>Lihat jarak &amp; kendaraan</span>
                </div>
                <div class="hero-feature">
                    <strong>Radius 3 km</strong>
                    <span>Pantau langsung di peta</span>
                </div>
            </div>
        </div>
    </section>

    <section class="auth-card">
        <div class="segmented" role="tablist">
            <a class="seg-btn active" href="?m=akun&a=masuk">Masuk</a>
            <a class="seg-btn" href="?m=akun&a=daftar">Daftar</a>
        </div>

        <?php if ($flash !== null): ?>
            <p class="notice notice-<?= e($flash['jenis']) ?>" role="alert"><?= e($flash['isi']) ?></p>
        <?php endif; ?>

        <form class="stack-form" method="post" action="?m=akun&a=aksi_masuk">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <label>Email
                <input type="email" name="email" autocomplete="email" placeholder="andi@email.com" required maxlength="190">
            </label>
            <label>Kata sandi
                <span class="input-wrap">
                    <input id="login-password" type="password" name="password" autocomplete="current-password" required>
                    <button id="toggle-login-password" class="input-peek" type="button">Lihat</button>
                </span>
            </label>
            <button class="button button-primary button-full" type="submit">Masuk</button>
        </form>
        <p class="auth-footer-text">Belum punya akun? <a href="?m=akun&a=daftar">Daftar sekarang</a></p>
    </section>
</main>
<script>
    (function () {
        var input = document.getElementById('login-password');
        var btn = document.getElementById('toggle-login-password');
        if (!input || !btn) return;
        btn.addEventListener('click', function () {
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.textContent = show ? 'Sembunyi' : 'Lihat';
        });
    })();
</script>
<?php require dirname(__DIR__, 3) . '/templates/kaki.php'; ?>
