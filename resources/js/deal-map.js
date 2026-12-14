export function initializeDealMap(element, deals) {
    if (!element) return;

    const status = document.querySelector(`[data-map-status="${element.id}"]`);
    const initialize = () => {
        if (!window.L) {
            if (status) status.textContent = 'Peta tidak dapat dimuat. Silakan coba lagi nanti.';
            return;
        }

        const map = window.L.map(element, { scrollWheelZoom: false })
            .setView([0.5071, 101.4478], 12);
        window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        }).addTo(map);

        const markers = deals.map((deal) => {
            const marker = window.L.marker([deal.lat, deal.lng], {
                title: `${deal.product} — ${deal.merchant}`,
                alt: `${deal.product} dari ${deal.merchant}`,
            }).addTo(map);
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

            return marker;
        });

        if (markers.length) {
            map.fitBounds(window.L.featureGroup(markers).getBounds().pad(0.15), { maxZoom: 14 });
            if (status) status.textContent = `${markers.length} lokasi mitra dengan deal aktif.`;
        } else if (status) {
            status.textContent = 'Belum ada mitra dengan koordinat terdaftar.';
        }
    };

    if (document.readyState === 'complete') initialize();
    else window.addEventListener('load', initialize, { once: true });
}
