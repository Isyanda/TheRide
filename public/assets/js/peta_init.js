(function () {
    'use strict';

    if (!window.L || !window.TAWARJALAN) return;

    var defaultCenter = [-6.2, 106.816666];
    var mapElement = document.getElementById(window.TAWARJALAN.orderMap);
    if (!mapElement) return;

    var map = L.map(mapElement).setView(defaultCenter, 13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    var pickupMarker;
    var destinationMarker;
    var routeLine;
    var routeEstimate = document.getElementById('route-estimate');
    var referenceBox = document.getElementById('reference-fare-box');
    var referenceText = document.getElementById('reference-fare-text');
    var fareInput = form ? form.querySelector('[name="offered_fare"]') : null;
    var fareEdited = false;
    if (fareInput) {
        fareInput.addEventListener('input', function () { fareEdited = true; });
    }
    function setEstimateText(text) {
        if (routeEstimate) routeEstimate.textContent = text;
    }
    var form = document.getElementById(window.TAWARJALAN.orderForm);
    var fields = {
        pickupLat: form.querySelector('[name="pickup_lat"]'),
        pickupLng: form.querySelector('[name="pickup_lng"]'),
        destinationLat: form.querySelector('[name="destination_lat"]'),
        destinationLng: form.querySelector('[name="destination_lng"]')
    };

    function setPickupPoint(lat, lng, label) {
        fields.pickupLat.value = Number(lat).toFixed(7);
        fields.pickupLng.value = Number(lng).toFixed(7);
        if (pickupMarker) map.removeLayer(pickupMarker);
        pickupMarker = L.marker([lat, lng]).addTo(map).bindPopup(label || 'Lokasi jemput').openPopup();
    }

    var gpsBtn = document.getElementById('passenger-location');
    if (gpsBtn) {
        gpsBtn.addEventListener('click', function () {
            if (!navigator.geolocation) {
                setEstimateText('Browser ini tidak mendukung geolocation.');
                return;
            }
            setEstimateText('Mengambil lokasi terkini...');
            navigator.geolocation.getCurrentPosition(function (pos) {
                var lat = pos.coords.latitude;
                var lng = pos.coords.longitude;
                setPickupPoint(lat, lng, 'Lokasi jemput (GPS)');
                map.setView([lat, lng], 15);
                setEstimateText('Titik jemput dari GPS terpasang. Klik peta untuk memilih tujuan.');
            }, function () {
                setEstimateText('Gagal mengambil lokasi GPS. Izinkan akses lokasi atau klik peta secara manual.');
            }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 10000 });
        });
    }

    map.on('click', function (event) {
        if (!fields.pickupLat.value || fields.destinationLat.value) {
            fields.pickupLat.value = event.latlng.lat.toFixed(7);
            fields.pickupLng.value = event.latlng.lng.toFixed(7);
            if (pickupMarker) map.removeLayer(pickupMarker);
            pickupMarker = L.marker(event.latlng).addTo(map).bindPopup('Lokasi jemput').openPopup();
            if (fields.destinationLat.value) {
                fields.destinationLat.value = '';
                fields.destinationLng.value = '';
            }
            if (destinationMarker) {
                map.removeLayer(destinationMarker);
                destinationMarker = null;
            }
            if (routeLine) {
                map.removeLayer(routeLine);
                routeLine = null;
            }
        } else {
            fields.destinationLat.value = event.latlng.lat.toFixed(7);
            fields.destinationLng.value = event.latlng.lng.toFixed(7);
            if (destinationMarker) map.removeLayer(destinationMarker);
            destinationMarker = L.marker(event.latlng).addTo(map).bindPopup('Lokasi tujuan').openPopup();
            if (routeLine) map.removeLayer(routeLine);
            var params = new URLSearchParams({
                from_lat: fields.pickupLat.value,
                from_lng: fields.pickupLng.value,
                to_lat: fields.destinationLat.value,
                to_lng: fields.destinationLng.value
            });
            fetch('?m=peta&a=api_hitung_rute&' + params.toString(), {
                headers: { Accept: 'application/json' }
            }).then(function (response) {
                return response.json().then(function (data) {
                    if (!response.ok) throw new Error(data.error || 'Gagal menghitung rute.');
                    return data;
                });
            }).then(function (data) {
                routeLine = L.polyline(data.coordinates, {
                    color: '#12756e', weight: 4
                }).addTo(map);
                if (referenceBox && referenceText && data.reference_fare) {
                    referenceText.textContent = 'Rp ' + Number(data.reference_fare).toLocaleString('id-ID');
                    referenceBox.classList.remove('hidden');
                }
                if (fareInput && !fareEdited && data.reference_fare) {
                    fareInput.value = data.reference_fare;
                }
                setEstimateText(data.distance_km + ' km · ± ' + data.duration_minutes + ' menit');
            }).catch(function () {
                routeLine = L.polyline([
                    [Number(fields.pickupLat.value), Number(fields.pickupLng.value)],
                    [event.latlng.lat, event.latlng.lng]
                ], { color: '#12756e', weight: 4 }).addTo(map);
                setEstimateText('Rute perkiraan ditampilkan.');
            });
        }
    });
})();
