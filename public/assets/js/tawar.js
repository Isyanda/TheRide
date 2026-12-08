(function () {
    'use strict';

    var config = window.TAWARJALAN || {};
    var csrfHeaders = { Accept: 'application/json', 'X-CSRF-Token': config.csrf || '' };

    function apiUrl(module, action) {
        return '?m=' + encodeURIComponent(module) + '&a=' + encodeURIComponent(action);
    }

    function parseResponse(response) {
        return response.json().then(function (data) {
            if (!response.ok) throw new Error(data.error || 'Permintaan gagal.');
            return data;
        });
    }

    function showMessage(element, message, isError) {
        element.textContent = message;
        element.classList.toggle('notice-error', Boolean(isError));
    }

    var orderForm = document.getElementById(config.orderForm);
    if (orderForm) {
        orderForm.addEventListener('submit', function (event) {
            event.preventDefault();
            var message = document.getElementById('order-message');
            showMessage(message, 'Membuat pesanan...', false);
            fetch(apiUrl('pesanan', 'aksi_buat'), {
                method: 'POST',
                body: new FormData(orderForm),
                headers: csrfHeaders,
                credentials: 'same-origin'
            }).then(parseResponse).then(function (data) {
                window.location.href = '?m=tawaran&a=masuk&order_id=' + encodeURIComponent(data.order_id);
            }).catch(function (error) {
                showMessage(message, error.message, true);
            });
        });
    }

    var offersElement = document.getElementById('offers');
    if (!offersElement || !config.orderId) return;

    var statusElement = document.getElementById('order-status');
    var countdownElement = document.getElementById('offer-countdown');
    var timerLabelElement = document.getElementById('offer-timer-label');
    var messageElement = document.getElementById('offers-message');
    var cancelForm = document.getElementById('cancel-order-form');
    var map = null;
    var driverMarker = null;
    var pickupMarker = null;
    var destinationMarker = null;
    var routeLine = null;
    var offerMarkers = {};
    var currentOrderStatus = 'searching';
    var createdAtMs = config.orderCreatedAt ? Date.parse(String(config.orderCreatedAt).replace(' ', 'T')) : Date.now();
    var timeoutSeconds = Number(config.offerTimeoutSeconds || 120);

    function updateCountdown() {
        if (!countdownElement) return;
        if (currentOrderStatus !== 'searching') {
            if (timerLabelElement) timerLabelElement.textContent = 'Status';
            countdownElement.textContent = currentOrderStatus === 'cancelled' ? 'Batal' : 'Aktif';
            return;
        }
        var elapsed = Math.max(0, Math.floor((Date.now() - createdAtMs) / 1000));
        var remaining = Math.max(0, timeoutSeconds - elapsed);
        var mins = String(Math.floor(remaining / 60)).padStart(2, '0');
        var secs = String(remaining % 60).padStart(2, '0');
        countdownElement.textContent = mins + ':' + secs;
    }
    updateCountdown();
    window.setInterval(updateCountdown, 1000);
    if (window.L && document.getElementById('driver-map')) {
        map = L.map('driver-map').setView([-6.2, 106.816666], 12);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);
    }

    var statusLabels = {
        searching: 'Mencari tawaran driver',
        accepted: 'Driver sudah dipilih',
        in_progress: 'Perjalanan sedang berlangsung',
        completed: 'Perjalanan selesai',
        cancelled: 'Pesanan dibatalkan'
    };

    function addText(parent, tag, className, text) {
        var element = document.createElement(tag);
        if (className) element.className = className;
        element.textContent = text == null ? '' : String(text);
        parent.appendChild(element);
        return element;
    }

    function distanceKm(lat1, lng1, lat2, lng2) {
        var radians = Math.PI / 180;
        var dLat = (lat2 - lat1) * radians;
        var dLng = (lng2 - lng1) * radians;
        var a = Math.sin(dLat / 2) ** 2
            + Math.cos(lat1 * radians) * Math.cos(lat2 * radians)
            * Math.sin(dLng / 2) ** 2;
        return 6371 * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    }

    function render(data) {
        var order = data.order;
        currentOrderStatus = order.status;
        if (order.created_at) {
            createdAtMs = Date.parse(String(order.created_at).replace(' ', 'T'));
        }
        updateCountdown();
        statusElement.textContent = statusLabels[order.status] || order.status;
        cancelForm.hidden = !['searching', 'accepted'].includes(order.status);

        if (map && order.pickup_lat && order.pickup_lng) {
            var pickup = [Number(order.pickup_lat), Number(order.pickup_lng)];
            if (!pickupMarker) {
                pickupMarker = L.marker(pickup).addTo(map).bindPopup('Lokasi jemput');
                map.setView(pickup, 13);
            } else {
                pickupMarker.setLatLng(pickup);
            }
            if (order.destination_lat && order.destination_lng) {
                var destination = [Number(order.destination_lat), Number(order.destination_lng)];
                if (!destinationMarker) {
                    destinationMarker = L.marker(destination).addTo(map).bindPopup('Lokasi tujuan');
                } else {
                    destinationMarker.setLatLng(destination);
                }
                if (routeLine) map.removeLayer(routeLine);
                routeLine = L.polyline([pickup, destination], { color: '#12756e', weight: 4 }).addTo(map);
            }
            if (order.driver_latitude && order.driver_longitude) {
                var driver = [Number(order.driver_latitude), Number(order.driver_longitude)];
                if (!driverMarker) driverMarker = L.marker(driver).addTo(map).bindPopup('Driver');
                else driverMarker.setLatLng(driver);
            }
        }

        offersElement.replaceChildren();
        if (order.status === 'accepted' || order.status === 'in_progress') {
            var driverDetails = order.driver_name || 'Driver';
            var vehicle = [order.brand, order.model, order.color, order.plate_number]
                .filter(Boolean).join(' · ');
            addText(offersElement, 'h2', '', driverDetails);
            addText(offersElement, 'p', '', vehicle || 'Informasi kendaraan tidak tersedia.');
            addText(offersElement, 'p', 'price', 'Harga: Rp ' + Number(order.offered_fare).toLocaleString('id-ID'));
        }

        if (order.status === 'searching' && data.offers.length === 0) {
            addText(offersElement, 'p', 'muted', 'Belum ada driver yang mengirim tawaran. Halaman akan memperbarui otomatis.');
        }
        Object.keys(offerMarkers).forEach(function (id) {
            if (map) map.removeLayer(offerMarkers[id]);
        });
        offerMarkers = {};

        data.offers.forEach(function (offer) {
            var card = document.createElement('article');
            card.className = 'offer-card';
            var heading = document.createElement('header');
            var infoWrap = document.createElement('div');
            addText(infoWrap, 'strong', '', offer.driver_name);
            var ratingText = offer.rating ? Number(offer.rating).toFixed(1).replace('.', ',') : '4,8';
            var vehicle = [offer.brand, offer.model, offer.color, offer.plate_number]
                .filter(Boolean).join(' · ');
            addText(infoWrap, 'div', 'muted', '★ ' + ratingText + ' · ' + (vehicle || 'Kendaraan belum diisi'));
            heading.appendChild(infoWrap);

            var priceWrap = document.createElement('div');
            priceWrap.style.textAlign = 'right';
            addText(priceWrap, 'span', 'price tabular', 'Rp ' + Number(offer.fare).toLocaleString('id-ID'));
            if (offer.latitude && offer.longitude) {
                var km = distanceKm(
                    Number(order.pickup_lat), Number(order.pickup_lng),
                    Number(offer.latitude), Number(offer.longitude)
                );
                var etaMin = Math.max(1, Math.round((km / 30) * 60));
                addText(priceWrap, 'div', 'muted', 'jemput ' + etaMin + ' menit (' + km.toFixed(1) + ' km)');
                if (map) {
                    var marker = L.marker([Number(offer.latitude), Number(offer.longitude)])
                        .addTo(map)
                        .bindPopup(offer.driver_name + ' · Rp ' + Number(offer.fare).toLocaleString('id-ID'));
                    offerMarkers[String(offer.id)] = marker;
                }
            }
            heading.appendChild(priceWrap);
            card.appendChild(heading);

            if (offer.status === 'selected') {
                addText(card, 'p', 'notice', 'Driver ini dipilih.');
            } else if (order.status === 'searching' && offer.status === 'pending') {
                var btnRow = document.createElement('div');
                btnRow.className = 'grid-2';
                btnRow.style.marginTop = '10px';

                var locate = addText(btnRow, 'button', 'button button-secondary', 'Lihat di peta');
                locate.type = 'button';
                locate.addEventListener('click', function () {
                    var targetMarker = offerMarkers[String(offer.id)];
                    if (map && targetMarker) {
                        map.setView(targetMarker.getLatLng(), 15);
                        targetMarker.openPopup();
                    } else {
                        showMessage(messageElement, 'Lokasi driver ini belum tersedia di peta.', true);
                    }
                });

                var choose = addText(btnRow, 'button', 'button button-primary', 'Pilih driver');
                choose.type = 'button';
                choose.addEventListener('click', function () {
                    var body = new FormData();
                    body.append('offer_id', offer.id);
                    fetch(apiUrl('tawaran', 'aksi_pilih'), {
                        method: 'POST',
                        body: body,
                        headers: csrfHeaders,
                        credentials: 'same-origin'
                    }).then(parseResponse).then(function (result) {
                        showMessage(messageElement, result.message, false);
                        return loadStatus();
                    }).catch(function (error) {
                        showMessage(messageElement, error.message, true);
                    });
                });
                card.appendChild(btnRow);
            }
            offersElement.appendChild(card);
        });
    }

    function loadStatus() {
        return fetch(apiUrl('pesanan', 'api_status') + '&order_id=' + encodeURIComponent(config.orderId), {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        }).then(parseResponse).then(render).catch(function (error) {
            showMessage(messageElement, error.message, true);
        });
    }

    cancelForm.addEventListener('submit', function (event) {
        event.preventDefault();
        if (!window.confirm('Yakin ingin membatalkan pesanan?')) return;
        fetch(cancelForm.action, {
            method: 'POST',
            body: new FormData(cancelForm),
            headers: csrfHeaders,
            credentials: 'same-origin'
        }).then(parseResponse).then(function (result) {
            showMessage(messageElement, result.message, false);
            return loadStatus();
        }).catch(function (error) {
            showMessage(messageElement, error.message, true);
        });
    });

    loadStatus();
    window.setInterval(loadStatus, 5000);
})();
