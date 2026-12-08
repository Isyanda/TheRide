<?php

declare(strict_types=1);

/**
 * Merender satu kartu tawaran driver pada sisi server (server-side fallback / referensi komponen).
 */
function render_kartu_tawaran(array $tawaran, string $statusPesanan): void
{
    $kendaraan = implode(' · ', array_filter([
        $tawaran['brand'] ?? '',
        $tawaran['model'] ?? '',
        $tawaran['color'] ?? '',
        $tawaran['plate_number'] ?? '',
    ]));
    $rating = isset($tawaran['rating']) ? number_format((float) $tawaran['rating'], 1, ',', '.') : '4,8';
    ?>
    <article class="offer-card">
        <header>
            <div>
                <strong><?= e($tawaran['driver_name'] ?? 'Driver') ?></strong>
                <div class="muted" style="font-size:12px;">&#9733; <?= e($rating) ?> &middot; <?= e($kendaraan ?: 'Kendaraan belum diisi') ?></div>
            </div>
            <span class="price tabular">Rp <?= number_format((float) ($tawaran['fare'] ?? 0), 0, ',', '.') ?></span>
        </header>
        <?php if (($tawaran['status'] ?? '') === 'selected'): ?>
            <p class="notice">Driver ini dipilih.</p>
        <?php elseif ($statusPesanan === 'searching' && ($tawaran['status'] ?? '') === 'pending'): ?>
            <form method="post" action="?m=tawaran&a=aksi_pilih" style="margin-top:10px;">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="offer_id" value="<?= (int) ($tawaran['id'] ?? 0) ?>">
                <button class="button button-primary button-full" type="submit">Pilih driver</button>
            </form>
        <?php endif; ?>
    </article>
    <?php
}
