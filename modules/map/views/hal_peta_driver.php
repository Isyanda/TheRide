<?php

declare(strict_types=1);

require_page_user('driver');
$judulHalaman = 'Peta Pesanan';
$butuhPeta = true;
$halamanAktif = 'driver';
require dirname(__DIR__, 3) . '/templates/kepala.php';
?>
<main class="split-workspace">
    <aside class="sidebar-panel">
        <div class="sidebar-title-row">
            <div>
                <span class="loc-kicker">Halo, <?= e($_SESSION['pengguna']['nama'] ?? '') ?></span>
                <h1>Peta pesanan</h1>
            </div>
            <span class="dist-pill">Radius 3 km</span>
        </div>

        <div class="gps-bar">
            <span id="location-status" role="status">Aktifkan lokasi agar pesanan terdekat muncul.</span>
            <div class="location-actions">
                <button id="driver-location" class="button button-teal" style="padding:8px 12px;font-size:12.5px;" type="button">Aktifkan GPS</button>
                <button id="choose-driver-location" class="button button-secondary" style="padding:8px 12px;font-size:12.5px;" type="button">Pilih lokasi di peta</button>
            </div>
        </div>

        <div>
            <h2 style="margin:0 0 10px;font-size:15px;">Pesanan sekitar</h2>
            <div id="nearby-orders" class="order-list"></div>
        </div>

        <div>
            <h2 style="margin:0 0 10px;font-size:15px;">Pesanan diterima</h2>
            <div id="assigned-orders" class="order-list"></div>
        </div>
    </aside>

    <section class="map-workspace">
        <div class="map-floating-chip">Radius 3 km · Pesanan sekitar</div>
        <div id="driver-map" class="map map-large"></div>
    </section>
</main>
<script>
    window.TAWARJALAN = {
        driverMap: 'driver-map',
        nearbyOrders: 'nearby-orders',
        assignedOrders: 'assigned-orders',
        csrf: <?= json_encode(csrf_token(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>
    };
</script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="assets/js/polling_lokasi.js"></script>
<?php require dirname(__DIR__, 3) . '/templates/kaki.php'; ?>
