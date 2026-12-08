<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/modules/orders/data/kueri_pesanan.php';
require_once dirname(__DIR__, 3) . '/modules/map/views/bagian_peta.php';
require_once dirname(__DIR__, 3) . '/modules/offers/views/bagian_kartu_tawaran.php';

$passengerId = require_page_user('passenger');
$orderId = filter_var($_GET['order_id'] ?? null, FILTER_VALIDATE_INT);
if ($orderId === false || $orderId < 1) {
    http_response_code(400);
    exit('ID pesanan tidak valid.');
}
/** @var mysqli $db */
$db = require dirname(__DIR__, 3) . '/core/koneksi.php';
$order = status_pesanan_penumpang($db, (int) $orderId, $passengerId);
if ($order === null) {
    http_response_code(404);
    exit('Pesanan tidak ditemukan.');
}

$appConfig = require dirname(__DIR__, 3) . '/config/aplikasi.php';
$batasWaktuDetik = (int) ($appConfig['batas_waktu_tawaran_detik'] ?? 120);

$judulHalaman = 'Tawaran Driver';
$butuhPeta = true;
$halamanAktif = 'tawaran';
require dirname(__DIR__, 3) . '/templates/kepala.php';
?>
<main class="split-workspace">
    <aside class="sidebar-panel">
        <div class="sidebar-title-row">
            <div style="display:flex;align-items:center;gap:10px;">
                <a class="button button-secondary" style="padding:7px 11px;font-size:13px;" href="?m=pesanan&a=riwayat" aria-label="Kembali ke riwayat">&larr;</a>
                <h1>Tawaran dari driver</h1>
            </div>
        </div>

        <div class="dark-summary">
            <div class="dark-route"><?= e($order['pickup_address'] ?? '') ?> &rarr; <?= e($order['destination_address'] ?? '') ?></div>
            <div class="dark-bottom">
                <div>
                    <span class="dark-label">Tawaranmu</span>
                    <strong class="dark-price tabular">Rp <?= number_format((float) ($order['offered_fare'] ?? 0), 0, ',', '.') ?></strong>
                </div>
                <div style="text-align:right;">
                    <span class="dark-label" id="offer-timer-label">Sisa waktu</span>
                    <strong id="offer-countdown" class="dark-price tabular" style="color:var(--warna-aksi);">02:00</strong>
                    <span id="order-status" class="dark-label" style="margin-top:2px;" role="status"><?= e($order['status']) ?></span>
                </div>
            </div>
        </div>

        <div id="offers" class="offer-list" data-order-id="<?= (int) $orderId ?>"></div>
        <p id="offers-message" class="form-message" role="status"></p>

        <form id="cancel-order-form" method="post" action="?m=pesanan&a=aksi_batalkan" style="margin-top:auto;">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="order_id" value="<?= (int) $orderId ?>">
            <button class="link-button button-full" type="submit">Batalkan pesanan</button>
        </form>
    </aside>

    <?php render_wadah_peta('driver-map', 'Peta titik jemput, tujuan & posisi driver', 'map-large'); ?>
</main>
<script>
    window.TAWARJALAN = {
        orderId: <?= (int) $orderId ?>,
        offerTimeoutSeconds: <?= $batasWaktuDetik ?>,
        orderCreatedAt: <?= json_encode($order['created_at'] ?? null, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
        csrf: <?= json_encode(csrf_token(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>
    };
</script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="assets/js/tawar.js"></script>
<?php require dirname(__DIR__, 3) . '/templates/kaki.php'; ?>
