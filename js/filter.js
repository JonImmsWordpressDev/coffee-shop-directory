// 📁 js/filter.js
let map = null;
let markers = [];

function initMap() {
    map = L.map('coffee-map').setView([41.2565, -95.9345], 12);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);
}

function updateMapMarkers(markerData) {
    markers.forEach(marker => marker.remove());
    markers = [];

    markerData.forEach(item => {
        if (item.lat && item.lng) {
            const link = document.createElement('a');
            link.href = item.url;
            link.textContent = item.title;
            const marker = L.marker([item.lat, item.lng])
                .addTo(map)
                .bindPopup(link);
            markers.push(marker);
        }
    });

    // Bring the results into view. maxZoom stops a single shop zooming to street level.
    if (markers.length) {
        map.fitBounds(L.featureGroup(markers).getBounds(), { padding: [30, 30], maxZoom: 15 });
    }
}

jQuery(document).ready(function ($) {
    if (!document.getElementById('coffee-map')) {
        return;
    }

    initMap();

    let latestRequest = 0;

    function fetchShops(page = 1) {
        const form = $('#ocd-filters');
        const data = form.find(':input').serializeArray();
        data.push({ name: 'page', value: page });
        data.push({ name: 'action', value: 'ocd_filter_coffee_shops' });

        // A filter change while a request is in flight makes older responses stale.
        const requestId = ++latestRequest;

        $.post(ocd_ajax_obj.ajax_url, data, function (response) {
            if (requestId !== latestRequest) {
                return;
            }

            const results = $('#ocd-results');

            if (page > 1) {
                // Load More: add the next cards below the ones already shown.
                const next = $('<div>').html(response.html);
                results.find('.load-more').remove();
                results.find('.coffee-grid').append(next.find('.coffee-grid').children());
                results.append(next.find('.load-more'));
                return;
            }

            results.html(response.html);
            updateMapMarkers(response.markers);
        });

    }

    $('#clear-filters').on('click', function () {
        $('#ocd-filters')[0].reset();
        fetchShops();
    });

    $('#ocd-filters').on('change input', 'select, input[type=checkbox]', function () {
        fetchShops();
    });

    // Wait for a pause in typing, and skip partial ZIPs like "681" on the way to a full one.
    let zipTimer = null;
    $('#ocd-filters').on('change input', 'input[type=text]', function () {
        const zip = $(this).val().trim();
        clearTimeout(zipTimer);
        zipTimer = setTimeout(function () {
            if (zip === '' || /^\d{5}(-\d{4})?$/.test(zip)) {
                fetchShops();
            }
        }, 300);
    });

    // Enter in the ZIP field would submit the form as a page reload and clear every filter.
    $('#ocd-filters').on('submit', function (e) {
        e.preventDefault();
        clearTimeout(zipTimer);
        fetchShops();
    });

    $('#ocd-results').on('click', '.load-more', function () {
        const nextPage = $(this).data('next-page');
        $(this).prop('disabled', true);
        fetchShops(nextPage);
    });

    fetchShops(); // Initial load
});
