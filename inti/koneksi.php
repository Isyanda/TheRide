<?php

declare(strict_types=1);

/** Membuat koneksi MySQLi dari konfigurasi lokal (lihat inti/db.php). */

require_once __DIR__ . '/db.php';

return db();
