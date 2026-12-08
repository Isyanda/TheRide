<?php

declare(strict_types=1);

/**
 * Merender wadah peta Leaflet yang dapat digunakan ulang di berbagai halaman.
 */
function render_wadah_peta(string $idPeta, string $teksChip, string $kelasTambahan = ''): void
{
    ?>
    <section class="map-workspace">
        <div class="map-floating-chip"><?= e($teksChip) ?></div>
        <div id="<?= e($idPeta) ?>" class="map <?= e($kelasTambahan) ?>"></div>
    </section>
    <?php
}
