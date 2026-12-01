<?php

declare(strict_types=1);

if (pengguna_sudah_masuk()) {
    arahkan_setelah_login();
}
$flash = ambil_pesan();
$judulHalaman = 'Daftar';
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
        <p class="auth-hero-sub">Buat akun sebagai penumpang untuk menawar tarif perjalanan, atau daftar sebagai driver roda 4 dan mulai menerima pesanan sekitar.</p>

        <div class="hero-preview-card">
            <div class="hero-feature-row" style="margin-top:0;">
                <div class="hero-feature">
                    <strong>Penumpang</strong>
                    <span>Tentukan titik &amp; harga</span>
                </div>
                <div class="hero-feature">
                    <strong>Driver</strong>
                    <span>Terima atau tawar balik</span>
                </div>
                <div class="hero-feature">
                    <strong>Roda 4</strong>
                    <span>Data kendaraan jelas</span>
                </div>
            </div>
        </div>
    </section>

    <section class="auth-card">
        <div class="segmented" role="tablist">
            <a class="seg-btn" href="?m=akun&a=masuk">Masuk</a>
            <a class="seg-btn active" href="?m=akun&a=daftar">Daftar</a>
        </div>

        <?php if ($flash !== null): ?>
            <p class="notice notice-<?= e($flash['jenis']) ?>" role="alert"><?= e($flash['isi']) ?></p>
        <?php endif; ?>

        <form id="register-form" class="stack-form" method="post" action="?m=akun&a=aksi_daftar">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <label>Nama lengkap
                <input name="name" autocomplete="name" maxlength="120" required>
            </label>
            <label>Email
                <input type="email" name="email" autocomplete="email" maxlength="190" required>
            </label>
            <label>Kata sandi (min. 8 karakter)
                <input type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required>
            </label>
            <div>
                <label for="account-role">Daftar sebagai</label>
                <div class="role-grid" style="margin-top:6px;">
                    <button class="role-btn active" type="button" data-role-choice="passenger">Penumpang</button>
                    <button class="role-btn" type="button" data-role-choice="driver">Driver</button>
                </div>
                <select id="account-role" name="role" class="hidden" required>
                    <option value="passenger" selected>Penumpang</option>
                    <option value="driver">Driver</option>
                </select>
            </div>
            <fieldset id="vehicle-fields" class="vehicle-box stack-form" hidden>
                <legend>Informasi kendaraan</legend>
                <div class="grid-2">
                    <label>Merek <input name="vehicle_brand" maxlength="80" placeholder="Toyota"></label>
                    <label>Model <input name="vehicle_model" maxlength="80" placeholder="Avanza"></label>
                    <label>Nomor polisi <input name="plate_number" maxlength="20" placeholder="L 4821 XA"></label>
                    <label>Warna <input name="vehicle_color" maxlength="40" placeholder="Putih"></label>
                </div>
            </fieldset>
            <button class="button button-primary button-full" type="submit">Daftar</button>
        </form>
        <p class="auth-footer-text">Sudah punya akun? <a href="?m=akun&a=masuk">Masuk sekarang</a></p>
    </section>
</main>
<script>
    (function () {
        var role = document.getElementById('account-role');
        var fields = document.getElementById('vehicle-fields');
        var buttons = document.querySelectorAll('[data-role-choice]');

        function toggleVehicleFields() {
            var isDriver = role.value === 'driver';
            fields.hidden = !isDriver;
            fields.querySelectorAll('input').forEach(function (input) {
                input.required = isDriver;
            });
            buttons.forEach(function (btn) {
                btn.classList.toggle('active', btn.dataset.roleChoice === role.value);
            });
        }

        buttons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                role.value = btn.dataset.roleChoice;
                toggleVehicleFields();
            });
        });
        toggleVehicleFields();
    })();
</script>
<?php require dirname(__DIR__, 3) . '/templates/kaki.php'; ?>
