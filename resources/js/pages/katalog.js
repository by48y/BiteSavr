import { initializeDealMap } from '../deal-map.js';
import { haversineKm } from '../haversine.js';

(() => {
    const $ = (selector, root = document) => root.querySelector(selector);
    const pad = (value) => String(value).padStart(2, '0');
    const data = JSON.parse($('#catalog-data').textContent);
    const nav = $('#nav');
    const updateNav = () => nav?.classList.toggle('sc', window.scrollY > 40);
    addEventListener('scroll', updateNav, { passive: true });
    updateNav();
    const mapController = initializeDealMap($('#catalog-map'), data.mapDeals);
    const categories = {
        nasi: ['Nasi & Lauk', '🍛'],
        roti_kue: ['Roti & Kue', '🥐'],
        seafood: ['Seafood', '🍤'],
        minuman: ['Minuman', '☕'],
        mie: ['Mie & Pasta', '🍜'],
        lainnya: ['Lainnya', '🍱'],
    };
    const normalizeProducts = (records) => records.map((product) => ({
        merchant: product.m,
        name: product.nama,
        category: product.kategori,
        stock: product.stok,
        originalPrice: product.asli,
        discountPrice: product.diskon,
        pickup: product.jemput,
        id: product.id,
        photo: product.foto,
        end: Date.now() + product.menit * 60000,
        discount: Math.round((1 - product.diskon / product.asli) * 100),
    }));
    let products = normalizeProducts(data.products);
    const stats = data.stats;
    let position = data.position;
    const state = data.filters;
    data.pagination ??= { total: products.length, currentPage: 1, lastPage: 1 };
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

    const customSelects = [
        { select: $('#kat'), trigger: $('#kat-trigger'), menu: $('#kat-options'), value: $('#kat-value') },
        { select: $('#urut'), trigger: $('#urut-trigger'), menu: $('#urut-options'), value: $('#urut-value') },
    ];

    function syncCustomSelect(control) {
        const current = [...control.menu.querySelectorAll('[role="option"]')]
            .find((option) => option.dataset.value === control.select.value);
        control.menu.querySelectorAll('[role="option"]').forEach((option) => {
            option.setAttribute('aria-selected', String(option === current));
        });
        if (current) control.value.textContent = current.querySelector('.k-option-label').textContent;
    }

    function closeCustomSelect(control, returnFocus = false) {
        control.menu.hidden = true;
        control.trigger.setAttribute('aria-expanded', 'false');
        control.trigger.classList.remove('is-open');
        if (returnFocus) control.trigger.focus();
    }

    function openCustomSelect(control) {
        customSelects.forEach((other) => {
            if (other !== control) closeCustomSelect(other);
        });
        control.menu.hidden = false;
        control.trigger.setAttribute('aria-expanded', 'true');
        control.trigger.classList.add('is-open');
        syncCustomSelect(control);
        const selected = control.menu.querySelector('[aria-selected="true"]:not(:disabled)');
        (selected || control.menu.querySelector('[role="option"]:not(:disabled)'))?.focus();
    }

    function setCustomValue(control, value, dispatch = true) {
        control.select.value = value;
        syncCustomSelect(control);
        closeCustomSelect(control);
        if (dispatch) control.select.dispatchEvent(new Event('change', { bubbles: true }));
    }

    customSelects.forEach((control) => {
        syncCustomSelect(control);
        control.trigger.addEventListener('click', () => {
            if (control.menu.hidden) openCustomSelect(control);
            else closeCustomSelect(control);
        });
        control.trigger.addEventListener('keydown', (event) => {
            if (!['ArrowDown', 'ArrowUp'].includes(event.key)) return;
            event.preventDefault();
            openCustomSelect(control);
        });
        control.menu.addEventListener('click', (event) => {
            const option = event.target.closest('[role="option"]');
            if (!option || option.disabled) return;
            setCustomValue(control, option.dataset.value);
        });
        control.menu.addEventListener('keydown', (event) => {
            const options = [...control.menu.querySelectorAll('[role="option"]:not(:disabled)')];
            const index = options.indexOf(document.activeElement);
            if (event.key === 'Escape') {
                event.preventDefault();
                closeCustomSelect(control, true);
                return;
            }
            let next = null;
            if (event.key === 'ArrowDown') next = options[Math.min(index + 1, options.length - 1)];
            if (event.key === 'ArrowUp') next = options[Math.max(index - 1, 0)];
            if (event.key === 'Home') next = options[0];
            if (event.key === 'End') next = options.at(-1);
            if (next) {
                event.preventDefault();
                next.focus();
            }
        });
        control.select.addEventListener('change', () => {
            syncCustomSelect(control);
            applyFilters();
        });
    });

    document.addEventListener('click', (event) => {
        customSelects.forEach((control) => {
            if (!control.select.closest('.k-select').contains(event.target)) closeCustomSelect(control);
        });
    });

    function updateCategoryCounts(counts) {
        const allCount = Object.values(counts).reduce((sum, count) => sum + Number(count), 0);
        $('#kat-options [data-value=""] .k-option-count').textContent = allCount;
        Object.entries(categories).forEach(([key]) => {
            const option = [...$('#kat-options').querySelectorAll('[role="option"]')]
                .find((item) => item.dataset.value === key);
            if (option) option.querySelector('.k-option-count').textContent = counts[key] || 0;
        });
    }

    function renderPager() {
        const pager = $('#pager');
        const { currentPage, lastPage } = data.pagination;
        pager.hidden = lastPage <= 1;
        if (pager.hidden) return;

        const firstPage = Math.max(1, currentPage - 2);
        const finalPage = Math.min(lastPage, currentPage + 2);
        const pages = Array.from({ length: finalPage - firstPage + 1 }, (_, index) => firstPage + index);
        const link = (page, label, ariaLabel = '') => `<a class="pg" href="${escapeHtml(pageUrl(page))}" data-page="${page}"${ariaLabel ? ` aria-label="${ariaLabel}"` : ''}>${label}</a>`;
        pager.innerHTML = [
            currentPage <= 1 ? '<span class="pg off" aria-hidden="true">‹</span>' : link(currentPage - 1, '‹', 'Halaman sebelumnya'),
            ...pages.map((page) => `<a class="pg${page === currentPage ? ' on' : ''}" href="${escapeHtml(pageUrl(page))}" data-page="${page}"${page === currentPage ? ' aria-current="page"' : ''}>${page}</a>`),
            currentPage >= lastPage ? '<span class="pg off" aria-hidden="true">›</span>' : link(currentPage + 1, '›', 'Halaman berikutnya'),
        ].join('');
    }

    function pageUrl(page = 1) {
        const params = new URLSearchParams(new FormData($('#filter')));
        params.delete('page');
        for (const [key, value] of [...params.entries()]) {
            if (!value || (key === 'urut' && value === 'berakhir')) params.delete(key);
        }
        if (page > 1) params.set('page', page);
        const url = new URL($('#filter').action, window.location.href);
        url.search = params.toString();
        return url;
    }

    function render() {
        $('#kico').classList.toggle('is-active', Boolean(state.k));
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
        $('#grid').querySelectorAll('.k-card').forEach((element, index) => element.style.setProperty('--i', index));
        $('#empty').hidden = products.some((product) => product.end > Date.now());
        const categoryLabel = state.k ? ` di kategori ${categories[state.k][0]}` : '';
        const queryLabel = state.q ? ` untuk “${escapeHtml(state.q)}”` : '';
        $('#cnt').innerHTML = `<b>${data.pagination.total}</b> deal tersedia${queryLabel}${categoryLabel}`;
        const nearbyOption = $('#urut-options [data-value="terdekat"]');
        nearbyOption.disabled = !state.pos;
        nearbyOption.querySelector('.k-option-hint').hidden = Boolean(state.pos);
        updateCategoryCounts(data.categoryCounts || {});
        renderPager();
        tick();
    }

    let activeRequest = null;
    async function applyFilters(page = 1, updateHistory = true) {
        const form = $('#filter');
        activeRequest?.abort();
        const request = new AbortController();
        activeRequest = request;
        const url = pageUrl(page);
        form.setAttribute('aria-busy', 'true');
        $('#st').textContent = 'Memperbarui daftar deal…';

        try {
            const response = await fetch(url, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: request.signal,
            });
            if (!response.ok) throw new Error('Gagal memuat deal. Coba lagi sebentar.');
            const result = await response.json();
            data.products = result.products;
            data.mapDeals = result.mapDeals;
            data.categoryCounts = result.categoryCounts;
            data.pagination = result.pagination;
            Object.assign(state, result.filters);
            position = result.position;
            products = normalizeProducts(result.products);
            mapController?.update(result.mapDeals);
            render();
            if (updateHistory) window.history.pushState({ catalog: true }, '', `${url.pathname}${url.search}`);
            $('#st').textContent = `${result.pagination.total} deal ditemukan.`;
        } catch (error) {
            if (error.name !== 'AbortError') $('#st').textContent = error.message || 'Koneksi bermasalah. Coba lagi.';
        } finally {
            if (activeRequest === request) {
                activeRequest = null;
                form.removeAttribute('aria-busy');
            }
        }
    }

    setInterval(tick, 1000);
    $('#filter').addEventListener('submit', (event) => {
        event.preventDefault();
        event.stopPropagation();
        applyFilters();
    });
    $('#lok').addEventListener('click', () => {
        const status = $('#st');
        const button = $('#lok');
        const finish = () => button.removeAttribute('aria-busy');
        if (!navigator.geolocation) {
            status.textContent = 'Browser tidak mendukung akses lokasi.';
            return;
        }

        button.setAttribute('aria-busy', 'true');
        status.textContent = 'Mencari lokasimu…';
        navigator.geolocation.getCurrentPosition(({ coords }) => {
            $('#lat').value = coords.latitude.toFixed(3);
            $('#lng').value = coords.longitude.toFixed(3);
            setCustomValue(customSelects[1], 'terdekat', false);
            applyFilters().finally(finish);
        }, () => {
            status.textContent = 'Lokasi tidak tersedia. Periksa izin lokasi lalu coba lagi.';
            finish();
        }, { timeout: 8000, maximumAge: 60000 });
    });

    $('#active').addEventListener('click', (event) => {
        const link = event.target.closest('[data-x]');
        if (!link) return;
        event.preventDefault();
        if (link.dataset.x === 'q') $('#q').value = '';
        if (link.dataset.x === 'k') setCustomValue(customSelects[0], '', false);
        if (link.dataset.x === 'pos') {
            $('#lat').value = '';
            $('#lng').value = '';
            if ($('#urut').value === 'terdekat') setCustomValue(customSelects[1], 'berakhir', false);
        }
        applyFilters();
    });

    $('#reset').addEventListener('click', () => {
        $('#q').value = '';
        $('#lat').value = '';
        $('#lng').value = '';
        setCustomValue(customSelects[0], '', false);
        setCustomValue(customSelects[1], 'berakhir', false);
        applyFilters();
    });

    $('#pager').addEventListener('click', (event) => {
        const link = event.target.closest('a[data-page]');
        if (!link) return;
        event.preventDefault();
        applyFilters(Number(link.dataset.page));
    });

    window.addEventListener('popstate', () => {
        const params = new URLSearchParams(window.location.search);
        $('#q').value = params.get('q') || '';
        $('#lat').value = params.get('lat') || '';
        $('#lng').value = params.get('lng') || '';
        setCustomValue(customSelects[0], params.get('kat') || '', false);
        setCustomValue(customSelects[1], params.get('urut') || 'berakhir', false);
        applyFilters(Number(params.get('page') || 1), false);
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
