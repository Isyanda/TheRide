<?php

declare(strict_types=1);

$driverId = require_page_user('driver');
require_once dirname(__DIR__, 3) . '/modules/driver/data/kueri_driver.php';
require_once dirname(__DIR__, 3) . '/modules/map/views/bagian_peta.php';
/** @var mysqli $db */
$db = require dirname(__DIR__, 3) . '/core/koneksi.php';
$statusDriver = ambil_status_driver($db, $driverId);
$isOnline = $statusDriver['is_online'];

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
            <button id="driver-online-toggle" class="online-pill <?= $isOnline ? '' : 'offline' ?>" type="button" data-online="<?= $isOnline ? '1' : '0' ?>">
                <span id="driver-online-label"><?= $isOnline ? 'Online' : 'Offline' ?></span>
                <span class="switch-track"><span class="switch-knob"></span></span>
            </button>
        </div>

        <div class="gps-bar">
            <span id="location-status" role="status"><?= $isOnline ? 'Aktifkan lokasi agar pesanan terdekat muncul.' : 'Status Anda sedang Offline.' ?></span>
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

    <?php render_wadah_peta('driver-map', 'Radius 3 km · Pesanan sekitar', 'map-large'); ?>
</main>
<script>
    window.TAWARJALAN = {
        driverMap: 'driver-map',
        nearbyOrders: 'nearby-orders',
        assignedOrders: 'assigned-orders',
        isOnline: <?= $isOnline ? 'true' : 'false' ?>,
        csrf: <?= json_encode(csrf_token(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>
    };
</script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="assets/js/polling_lokasi.js"></script>
<?php require dirname(__DIR__, 3) . '/templates/kaki.php'; ?>
