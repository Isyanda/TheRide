<?php

declare(strict_types=1);

/** Mengakhiri sesi pengguna. */

require_once dirname(__DIR__, 3) . '/templat/tata_letak.php';

wajib_post_csrf(url_beranda());

// Kosongkan data sesi dan ganti ID sesi supaya sesi lama tidak bisa dipakai lagi.
$_SESSION = [];
session_regenerate_id(true);

flash_sukses('Kamu sudah keluar. Sampai jumpa lagi!');
alihkan(url('akun', 'masuk'));
