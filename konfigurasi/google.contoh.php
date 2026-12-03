<?php

declare(strict_types=1);

/**
 * Salin file ini menjadi google.php lalu isi API key Google Maps.
 * google.php masuk .gitignore dan tidak boleh diunggah ke GitHub.
 *
 * API yang harus diaktifkan di Google Cloud Console (satu project):
 *   - Maps JavaScript API
 *   - Routes API
 *   - Places API (New)
 *   - Geocoding API
 * Batasi key: Application restrictions = Websites, isi http://localhost/*
 *
 * Kalau maps_api_key kosong, aplikasi otomatis memakai peta OpenStreetMap (Leaflet + OSRM).
 */

return [
    'maps_api_key' => '',
    // Map ID dibutuhkan untuk penanda (Advanced Marker). 'DEMO_MAP_ID' boleh dipakai saat pengembangan.
    'map_id' => 'DEMO_MAP_ID',
];
