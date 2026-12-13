import { initializeDealMap } from '../deal-map.js';
import { haversineKm } from '../haversine.js';

(() => {
    const $ = (selector, root = document) => root.querySelector(selector);
    const pad = (value) => String(value).padStart(2, '0');
    const data = JSON.parse($('#catalog-data').textContent);
    initializeDealMap($('#catalog-map'), data.mapDeals);
    const categories = {
        nasi: ['Nasi & Lauk', '🍛'],
        roti_kue: ['Roti & Kue', '🥐'],
        seafood: ['Seafood', '🍤'],
        minuman: ['Minuman', '☕'],
        mie: ['Mie & Pasta', '🍜'],
        lainnya: ['Lainnya', '🍱'],
    };
    const now = Date.now();
    const products = data.products.map((product) => ({
        merchant: product.m,
        name: product.nama,
        category: product.kategori,
        stock: product.stok,
        originalPrice: product.asli,
        discountPrice: product.diskon,
        pickup: product.jemput,
        id: product.id,
        photo: product.foto,
        end: now + product.menit * 60000,
        discount: Math.round((1 - product.diskon / product.asli) * 100),
    }));
    const stats = data.stats;
    const position = data.position;
    const state = data.filters;
    const rupiah = (value) => `Rp${Number(value).toLocaleString('id-ID')}`;
    const escapeHtml = (value) => String(value).replace(/[&<>"']/g, (character) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;',
    })[character]);
    const distance = (merchant) => Math.round(
        haversineKm(position[0], position[1], merchant[2], merchant[3]) * 10,
    ) / 10;
    const secondsLeft = (end) => Math.max(0, Math.round((end - Date.now()) / 1000));
    const formatTime = (seconds) => `⏱ ${pad(seconds / 3600 | 0)}:${pad(seconds % 3600 / 60 | 0)}:${pad(seconds % 60)}`;

    $('#stats').innerHTML = `<li><b>${stats.deals}</b> deal aktif</li><li><b>${stats.max_discount}%</b> diskon tertinggi</li><li><b>${stats.mitra_count}</b> mitra dengan deal</li>`;

    function tick() {
        document.querySelectorAll('.k-timer[data-e]').forEach((element) => {
            const seconds = secondsLeft(Number(element.dataset.e));
            element.textContent = seconds > 0 ? formatTime(seconds) : 'Berakhir';
            element.classList.toggle('urgent', seconds > 0 && seconds < 1800);
            const bar = element.closest('.k-card')?.querySelector('.k-meter i');
            if (bar) bar.style.width = `${Math.min(100, seconds / 144)}%`;
            if (seconds <= 0) element.closest('.k-card')?.classList.add('is-end');
        });
    }

    function render() {
        $('#kico').textContent = state.k ? categories[state.k][1] : '🍽️';
        $('#active').innerHTML = [
            state.q && ['q', `“${escapeHtml(state.q)}”`],
            state.k && ['k', `${categories[state.k][1]} ${categories[state.k][0]}`],
            state.pos && ['pos', '📍 Lokasi aktif'],
        ].filter(Boolean).map(([key, label]) => `<a class="pill" href="#" data-x="${key}">${label} <i aria-hidden="true">✕</i><span class="sr-only">hapus</span></a>`).join('');

        $('#grid').innerHTML = products.filter((product) => product.end > Date.now()).map((product, index) => {
            const nearby = state.pos ? `${distance(product.merchant).toFixed(1).replace('.', ',')} km` : '';
            const photo = product.photo
                ? `<img src="${product.photo}" alt="${escapeHtml(product.name)}" width="1200" height="750" loading="lazy" decoding="async">`
                : `<span class="k-emoji" aria-hidden="true">${(categories[product.category] || ['Surplus', '🍱'])[1]}</span>`;

            return `<article class="k-card" data-index="${index}"><div class="k-card__img">${photo}<span class="tag k-badge">-${product.discount}%</span>${nearby ? `<span class="k-dist">📍 ${nearby}</span>` : ''}<div class="k-meter" aria-hidden="true"><i></i></div></div><div class="k-card__body"><small class="k-kat">${(categories[product.category] || ['Surplus'])[0]}</small><h2>${escapeHtml(product.name)}</h2><p class="k-mitra">${escapeHtml(product.merchant[0])}</p><p class="k-pick">🏪 ${escapeHtml(product.pickup)}</p><div class="k-price"><s>${rupiah(product.originalPrice)}</s><b>${rupiah(product.discountPrice)}</b><span class="k-save">Hemat ${rupiah(product.originalPrice - product.discountPrice)}</span></div><div class="k-foot"><span class="k-timer" data-e="${product.end}">--</span><span class="k-stok${product.stock <= 3 ? ' low' : ''}">Sisa ${product.stock} porsi</span></div><button type="button" class="btn g k-detail" data-i="${index}">Lihat detail</button></div></article>`;
        }).join('');
        $('#grid').querySelectorAll('.k-card').forEach((element, index) => {
            element.style.setProperty('--i', index);
        });
        $('#empty').hidden = products.some((product) => product.end > Date.now());
        tick();
    }

    setInterval(tick, 1000);
    $('#urut').addEventListener('change', () => $('#filter').requestSubmit());
    $('#kat').addEventListener('change', () => $('#filter').requestSubmit());
    $('#lok').addEventListener('click', () => {
        const status = $('#st');
        if (!navigator.geolocation) {
            status.textContent = 'Browser tidak mendukung akses lokasi.';
            return;
        }

        status.textContent = 'Mencari lokasimu…';
        navigator.geolocation.getCurrentPosition(({ coords }) => {
            $('#lat').value = coords.latitude.toFixed(3);
            $('#lng').value = coords.longitude.toFixed(3);
            $('#urut').value = 'terdekat';
            $('#filter').requestSubmit();
        }, () => {
            status.textContent = 'Lokasi tidak tersedia. Periksa izin lokasi lalu coba lagi.';
        }, { timeout: 8000, maximumAge: 60000 });
    });

    $('#active').addEventListener('click', (event) => {
        const link = event.target.closest('[data-x]');
        if (!link) return;
        event.preventDefault();
        if (link.dataset.x === 'q') $('#q').value = '';
        if (link.dataset.x === 'k') $('#kat').value = '';
        if (link.dataset.x === 'pos') {
            $('#lat').value = '';
            $('#lng').value = '';
            if ($('#urut').value === 'terdekat') $('#urut').value = 'berakhir';
        }
        $('#filter').requestSubmit();
    });

    $('#reset').addEventListener('click', () => {
        window.location.href = data.catalogUrl;
    });

    const dialog = $('#detail');
    const quantity = $('#d-jumlah');
    $('#grid').addEventListener('click', (event) => {
        const button = event.target.closest('.k-detail');
        if (!button) return;

        const product = products[Number(button.dataset.i)];
        const setText = (name, value) => {
            $(`#d-${name}`).textContent = value;
        };
        setText('nama', product.name);
        setText('mitra', product.merchant[0]);
        setText('alamat', `${product.merchant[1]}, Pekanbaru`);
        setText('jemput', product.pickup);
        setText('jarak', state.pos ? `${distance(product.merchant).toFixed(1).replace('.', ',')} km` : 'Aktifkan “Dekat saya”');
        setText('stok', `${product.stock} porsi`);
        setText('asli', rupiah(product.originalPrice));
        setText('diskon', rupiah(product.discountPrice));
        setText('persen', `-${product.discount}%`);
        $('#d-timer').dataset.e = product.end;

        const productId = $('#d-product-id');
        if (productId) productId.value = product.id;
        if (quantity) {
            quantity.max = product.stock;
            quantity.value = '1';
        }

        tick();
        dialog.showModal();
    });
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });

    render();
})();
