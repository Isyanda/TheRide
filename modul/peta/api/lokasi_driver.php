<?php

declare(strict_types=1);

/** TODO: Endpoint JSON untuk mengambil lokasi driver. */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';

api_wajib_masuk();
kirim_json(['ok' => false, 'pesan' => 'Endpoint belum dipakai.'], 404);
