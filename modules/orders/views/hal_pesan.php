<?php

declare(strict_types=1);

require_page_user('passenger');
$judulHalaman = 'Buat Pesanan';
$butuhPeta = true;
$halamanAktif = 'pesan';
require dirname(__DIR__, 3) . '/templates/kepala.php';
?>
<main class="split-workspace">
    <aside class="sidebar-panel">
        <div class="sidebar-title-row">
            <h1>Pesan perjalanan</h1>
            <span class="dist-pill">Roda 4</span>
        </div>

        <form id="order-form" class="stack-form" style="margin-top:0;">
            <div class="loc-card">
                <div class="loc-left">
                    <span class="dot-teal"></span>
                    <div style="flex:1;min-width:0;">
                        <span class="loc-kicker">Jemput</span>
                        <input class="loc-inline-input" name="pickup_address" placeholder="Contoh: Jl. Merdeka No. 12" required maxlength="255">
                    </div>
                </div>
            </div>

            <div class="loc-card">
                <div class="loc-left">
                    <span class="dot-orange"></span>
                    <div style="flex:1;min-width:0;">
                        <span class="loc-kicker">Tujuan</span>
                        <input class="loc-inline-input" name="destination_address" placeholder="Contoh: Terminal Kota" required maxlength="255">
                    </div>
                </div>
            </div>

            <details>
                <summary class="muted" style="font-size:12px;cursor:pointer;font-weight:600;">Koordinat titik jemput &amp; tujuan (otomatis dari peta)</summary>
                <div class="grid-2" style="margin-top:8px;">
                    <label>Lat jemput <input name="pickup_lat" type="number" step="any" required></label>
                    <label>Lng jemput <input name="pickup_lng" type="number" step="any" required></label>
                    <label>Lat tujuan <input name="destination_lat" type="number" step="any" required></label>
                    <label>Lng tujuan <input name="destination_lng" type="number" step="any" required></label>
                </div>
            </details>

            <div class="estimate-strip">
                <span id="route-estimate" class="muted" role="status">Klik peta untuk memilih titik jemput dan tujuan.</span>
            </div>

            <div>
                <label for="offered-fare-input">Berikan tawaran untuk driver (Rp)</label>
                <div class="fare-stepper" style="margin-top:6px;">
                    <button id="fare-minus" class="step-btn" type="button" aria-label="Kurangi tarif">−</button>
                    <input id="offered-fare-input" class="fare-input-big tabular" name="offered_fare" type="number" min="1" step="500" value="55000" required>
                    <button id="fare-plus" class="step-btn" type="button" aria-label="Tambah tarif">+</button>
                </div>
            </div>

            <label>Catatan untuk driver (opsional)
                <textarea name="note" maxlength="500" placeholder="Contoh: Tunggu di depan lobi utama"></textarea>
            </label>

            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <button class="button button-primary button-full" type="submit">Cari driver</button>
            <p id="order-message" class="form-message" role="status"></p>
        </form>
    </aside>

    <section class="map-workspace">
        <div class="map-floating-chip">Klik peta untuk memilih titik jemput (A) lalu tujuan (B)</div>
        <div id="order-map" class="map"></div>
    </section>
</main>
<script>
    window.TAWARJALAN = {
        orderMap: 'order-map',
        orderForm: 'order-form',
        csrf: <?= json_encode(csrf_token(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>
    };
    (function () {
        var fareInput = document.getElementById('offered-fare-input');
        var minus = document.getElementById('fare-minus');
        var plus = document.getElementById('fare-plus');
        if (!fareInput || !minus || !plus) return;
        minus.addEventListener('click', function () {
            var current = Number(fareInput.value || 0);
            fareInput.value = Math.max(1000, current - 2000);
        });
        plus.addEventListener('click', function () {
            var current = Number(fareInput.value || 0);
            fareInput.value = current + 2000;
        });
    })();
</script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="assets/js/peta_init.js"></script>
<script src="assets/js/tawar.js"></script>
<?php require dirname(__DIR__, 3) . '/templates/kaki.php'; ?>
