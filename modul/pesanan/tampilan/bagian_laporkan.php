<?php

declare(strict_types=1);

/** Form laporkan lawan perjalanan. Butuh: $p (pesanan), $saya (bool, driver). */
?>
<details class="kartu-isi laporkan">
    <summary><?= ikon('label', 15) ?> Laporkan <?= $saya ? 'penumpang' : 'driver' ?></summary>
    <form method="post" action="<?= e(url('pesanan', 'aksi_laporkan')) ?>">
        <?= input_csrf() ?><input type="hidden" name="id_pesanan" value="<?= (int) $p['id'] ?>">
        <div class="isian">
            <label for="kategori-laporan">Alasan</label>
            <select class="masukan" id="kategori-laporan" name="kategori" required>
                <option value="">Pilih alasan…</option>
                <?php foreach (kategori_laporan() as $k): ?><option><?= e($k) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="isian">
            <label for="catatan-laporan">Ceritakan singkat <span class="redup">(opsional)</span></label>
            <textarea class="masukan" id="catatan-laporan" name="catatan" rows="3" maxlength="500"></textarea>
        </div>
        <button class="tombol tombol-bahaya" type="submit">Kirim laporan</button>
    </form>
</details>
