export function initializeDealMap(element, deals) {
    if (!element) return null;

    const status = document.querySelector(`[data-map-status="${element.id}"]`);
    let map = null;
    let markerLayer = null;
    let currentDeals = Array.isArray(deals) ? deals : [];

    const renderMarkers = () => {
        if (!map || !markerLayer) return;
        markerLayer.clearLayers();

        const markers = currentDeals.map((deal) => {
            const marker = window.L.marker([deal.lat, deal.lng], {
                title: `${deal.product} — ${deal.merchant}`,
                alt: `${deal.product} dari ${deal.merchant}`,
            });
            const card = document.createElement('article');
            const product = document.createElement('strong');
            const merchant = document.createElement('p');
            const address = document.createElement('small');
            const price = document.createElement('p');
            const link = document.createElement('a');

            product.textContent = deal.product;
            merchant.textContent = deal.merchant;
            address.textContent = deal.address;
            price.textContent = `Rp${Number(deal.price).toLocaleString('id-ID')}`;
            link.href = `/katalog?q=${encodeURIComponent(deal.product)}`;
            link.textContent = 'Buka deal di katalog';
            card.append(product, merchant, address, price, link);
            marker.bindPopup(card);
            markerLayer.addLayer(marker);

            return marker;
        });

        if (markers.length) {
            map.fitBounds(window.L.featureGroup(markers).getBounds().pad(0.15), { maxZoom: 14 });
            if (status) status.textContent = `${markers.length} lokasi mitra dengan deal aktif.`;
        } else if (status) {
            status.textContent = 'Belum ada mitra dengan koordinat terdaftar.';
        }
    };

    const initialize = () => {
        if (!window.L) {
            if (status) status.textContent = 'Peta tidak dapat dimuat. Silakan coba lagi nanti.';
            return;
        }

        map = window.L.map(element, { scrollWheelZoom: false }).setView([0.5071, 101.4478], 12);
        window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        }).addTo(map);
        markerLayer = window.L.featureGroup().addTo(map);
        renderMarkers();
    };

    if (document.readyState === 'complete') initialize();
    else window.addEventListener('load', initialize, { once: true });

    return {
        update(nextDeals) {
            currentDeals = Array.isArray(nextDeals) ? nextDeals : [];
            renderMarkers();
        },
    };
}
