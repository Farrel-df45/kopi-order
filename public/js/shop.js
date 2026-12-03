/**
 * Kopi Kita: interaksi halaman pembeli
 *
 * 1. Ambil menu dari server (fetch) + keadaan memuat/kosong/galat
 * 2. Ubah jumlah → ringkasan & total berubah tanpa reload
 * 3. Validasi formulir di browser sebelum dikirim
 * 4. Kirim pesanan (fetch POST), tampilkan galat dari server kalau ada
 * 5. Cek status pakai kode + perbarui otomatis tiap 15 detik
 */
(function () {
    'use strict';

    const config = window.KOPI;
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    const MAX_QTY = 10;
    const OPEN_TIME = '08:00';
    const CLOSE_TIME = '16:00';
    const PREP_MINUTES = 10;
    const POLL_MS = 15000;
    const REQUEST_TIMEOUT_MS = 10000;
    const STORAGE_KEY = 'kopikita:last-code';

    // Keadaan halaman disimpan di satu tempat: id menu → { menu, qty }
    const cart = new Map();

    const el = {
        form: document.getElementById('order-form'),
        menuState: document.getElementById('menu-state'),
        menuList: document.getElementById('menu-list'),
        itemTemplate: document.getElementById('menu-item-template'),
        itemsError: document.getElementById('items-error'),
        summaryList: document.getElementById('summary-list'),
        summaryEmpty: document.getElementById('summary-empty'),
        summaryTotal: document.getElementById('summary-total'),
        submitBtn: document.getElementById('submit-btn'),
        formMessage: document.getElementById('form-message'),
        success: document.getElementById('order-success'),
        successCode: document.getElementById('success-code'),
        newOrderBtn: document.getElementById('new-order-btn'),
        statusForm: document.getElementById('status-form'),
        codeInput: document.getElementById('order_code'),
        statusResult: document.getElementById('status-result'),
    };

    const fields = {
        customer_name: document.getElementById('customer_name'),
        phone: document.getElementById('phone'),
        pickup_time: document.getElementById('pickup_time'),
        note: document.getElementById('note'),
    };

    /* ---------- Utilitas ---------- */

    function rupiah(n) {
        return 'Rp' + Number(n).toLocaleString('id-ID');
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function storageGet(key) {
        try { return localStorage.getItem(key); } catch (e) { return null; }
    }

    function storageSet(key, value) {
        try { localStorage.setItem(key, value); } catch (e) { /* abaikan */ }
    }

    /** fetch + batas waktu, supaya jaringan lambat berakhir sebagai galat yang jelas. */
    async function request(url, options = {}) {
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), REQUEST_TIMEOUT_MS);

        try {
            const response = await fetch(url, {
                ...options,
                signal: controller.signal,
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    ...(options.body ? { 'Content-Type': 'application/json' } : {}),
                    ...(options.headers || {}),
                },
            });
            let body = null;
            try { body = await response.json(); } catch (e) { /* bukan JSON */ }
            return { ok: response.ok, status: response.status, body };
        } finally {
            clearTimeout(timer);
        }
    }

    function timeToMinutes(hhmm) {
        const [h, m] = hhmm.split(':').map(Number);
        return h * 60 + m;
    }

    function minutesToLabel(total) {
        const h = String(Math.floor(total / 60)).padStart(2, '0');
        const m = String(total % 60).padStart(2, '0');
        return h + '.' + m;
    }

    /* ---------- 1. Menu: memuat / kosong / galat ---------- */

    function showMenuState(type, message) {
        el.menuList.hidden = true;
        if (type === 'loading') {
            el.menuState.innerHTML = '<p class="state__loading">Memuat menu…</p>';
        } else if (type === 'empty') {
            el.menuState.innerHTML =
                '<p class="state__empty">Belum ada menu yang tersedia saat ini. Coba cek lagi nanti ya.</p>';
        } else if (type === 'error') {
            el.menuState.innerHTML =
                '<div class="state__error"><p>' + escapeHtml(message) + '</p>' +
                '<button type="button" class="btn btn--ghost" data-action="retry-menu">Coba lagi</button></div>';
        }
        el.menuState.hidden = false;
        el.submitBtn.disabled = type !== 'ready';
    }

    async function loadMenu() {
        showMenuState('loading');
        cart.clear();
        renderSummary();

        try {
            const res = await request(config.menuUrl);
            if (!res.ok) {
                throw new Error('server');
            }

            const groups = res.body.data || [];
            if (groups.length === 0) {
                showMenuState('empty');
                return;
            }

            renderMenu(groups);
            el.menuState.hidden = true;
            el.menuState.innerHTML = '';
            el.menuList.hidden = false;
            el.submitBtn.disabled = false;
        } catch (err) {
            const message = navigator.onLine === false
                ? 'Kamu sedang offline. Sambungkan internet lalu coba lagi.'
                : 'Menu gagal dimuat. Periksa koneksi internetmu lalu coba lagi.';
            showMenuState('error', message);
        }
    }

    function renderMenu(groups) {
        el.menuList.innerHTML = '';

        groups.forEach((group) => {
            const section = document.createElement('section');
            section.className = 'menu-group';
            section.setAttribute('aria-labelledby', 'kategori-' + group.category);

            const heading = document.createElement('h3');
            heading.id = 'kategori-' + group.category;
            heading.textContent = group.label;

            const list = document.createElement('ul');
            list.className = 'menu-group__list';

            group.items.forEach((menu) => {
                cart.set(menu.id, { menu, qty: 0 });
                list.appendChild(buildMenuItem(menu));
            });

            section.append(heading, list);
            el.menuList.appendChild(section);
        });
    }

    function buildMenuItem(menu) {
        const node = el.itemTemplate.content.firstElementChild.cloneNode(true);
        const inputId = 'qty-' + menu.id;

        node.dataset.menuId = menu.id;
        node.querySelector('.menu-item__name').textContent = menu.name;

        const desc = node.querySelector('.menu-item__desc');
        if (menu.description) {
            desc.textContent = menu.description;
        } else {
            desc.remove();
        }

        const price = node.querySelector('.menu-item__price');
        price.value = menu.price;
        price.textContent = rupiah(menu.price);

        node.querySelector('.qty').setAttribute('aria-label', 'Jumlah ' + menu.name);
        const label = node.querySelector('label');
        label.htmlFor = inputId;
        label.textContent = 'Jumlah ' + menu.name;

        const input = node.querySelector('.qty__input');
        input.id = inputId;
        input.dataset.menuId = menu.id;

        const [minus, plus] = node.querySelectorAll('.qty__btn');
        minus.setAttribute('aria-label', 'Kurangi ' + menu.name);
        plus.setAttribute('aria-label', 'Tambah ' + menu.name);

        return node;
    }

    /* ---------- 2. Jumlah → ringkasan & total ---------- */

    function setQty(menuId, rawValue) {
        const entry = cart.get(menuId);
        if (!entry) return;

        let qty = parseInt(rawValue, 10);
        if (Number.isNaN(qty) || qty < 0) qty = 0;
        if (qty > MAX_QTY) qty = MAX_QTY;

        entry.qty = qty;

        const item = el.menuList.querySelector('[data-menu-id="' + menuId + '"].menu-item');
        item.querySelector('.qty__input').value = qty;
        item.classList.toggle('menu-item--selected', qty > 0);

        renderSummary();
        if (totalQty() > 0) setError('items', null);
    }

    function totalQty() {
        let sum = 0;
        cart.forEach((entry) => { sum += entry.qty; });
        return sum;
    }

    function renderSummary() {
        el.summaryList.innerHTML = '';
        let total = 0;

        cart.forEach(({ menu, qty }) => {
            if (qty === 0) return;
            const subtotal = menu.price * qty;
            total += subtotal;

            const li = document.createElement('li');
            li.innerHTML = '<span>' + qty + '× ' + escapeHtml(menu.name) + '</span><span>' + rupiah(subtotal) + '</span>';
            el.summaryList.appendChild(li);
        });

        el.summaryEmpty.hidden = total > 0;
        el.summaryTotal.textContent = rupiah(total);
    }

    el.menuList.addEventListener('click', (event) => {
        const btn = event.target.closest('.qty__btn');
        if (!btn) return;
        const item = btn.closest('.menu-item');
        const menuId = Number(item.dataset.menuId);
        const current = cart.get(menuId).qty;
        setQty(menuId, current + Number(btn.dataset.step));
    });

    el.menuList.addEventListener('change', (event) => {
        if (!event.target.matches('.qty__input')) return;
        setQty(Number(event.target.dataset.menuId), event.target.value);
    });

    el.menuState.addEventListener('click', (event) => {
        if (event.target.closest('[data-action="retry-menu"]')) loadMenu();
    });

    /* ---------- 3. Validasi di browser ---------- */

    const validators = {
        customer_name(value) {
            const v = value.trim();
            if (v === '') return 'Nama wajib diisi.';
            if (v.length < 3) return 'Nama minimal 3 huruf.';
            if (v.length > 50) return 'Nama maksimal 50 huruf.';
            if (!/^[\p{L}\s.'-]+$/u.test(v)) return 'Nama hanya boleh berisi huruf, spasi, titik, atau tanda petik.';
            return null;
        },

        phone(value) {
            const v = normalizePhone(value);
            if (v === '') return 'Nomor WhatsApp wajib diisi.';
            if (!/^(08|\+628)/.test(v)) return 'Nomor WhatsApp harus diawali 08 atau +628. Contoh: 081234567890.';
            if (!/^(08|\+628)[0-9]+$/.test(v)) return 'Nomor WhatsApp hanya boleh berisi angka.';
            if (!/^(08|\+628)[0-9]{8,11}$/.test(v)) return 'Nomor WhatsApp harus 10–13 angka. Cek lagi, mungkin ada angka yang kurang atau lebih.';
            return null;
        },

        pickup_time(value) {
            if (value === '') return 'Pilih jam ambil.';
            if (!/^\d{2}:\d{2}$/.test(value)) return 'Format jam ambil tidak valid.';

            const pickup = timeToMinutes(value);
            if (pickup < timeToMinutes(OPEN_TIME) || pickup > timeToMinutes(CLOSE_TIME)) {
                return 'Jam ambil hanya antara 08.00 dan 16.00.';
            }

            // Aturan yang tidak bisa dibuat dengan atribut HTML saja:
            // jam ambil harus minimal 10 menit dari sekarang.
            const now = new Date();
            const earliest = now.getHours() * 60 + now.getMinutes() + PREP_MINUTES;
            if (pickup < earliest) {
                if (earliest > timeToMinutes(CLOSE_TIME)) {
                    return 'Pemesanan hari ini sudah tutup. Stand buka lagi besok jam 08.00.';
                }
                return 'Jam ambil terlalu cepat. Pilih jam ' + minutesToLabel(earliest) + ' atau setelahnya.';
            }
            return null;
        },

        note(value) {
            if (value.length > 200) return 'Catatan maksimal 200 karakter.';
            return null;
        },
    };

    function normalizePhone(value) {
        return value.replace(/[\s-]/g, '');
    }

    function setError(name, message) {
        const errorEl = name === 'items' ? el.itemsError : document.getElementById(name + '-error');
        const input = fields[name];

        if (message) {
            errorEl.textContent = message;
            errorEl.hidden = false;
            if (input) input.setAttribute('aria-invalid', 'true');
        } else {
            errorEl.textContent = '';
            errorEl.hidden = true;
            if (input) input.removeAttribute('aria-invalid');
        }
    }

    function validateField(name) {
        const message = validators[name](fields[name].value);
        setError(name, message);
        return message === null;
    }

    function validateItems() {
        if (totalQty() === 0) {
            setError('items', 'Pilih minimal 1 menu.');
            return false;
        }
        setError('items', null);
        return true;
    }

    // Cek saat field ditinggalkan; setelah ada pesan galat, cek ulang tiap mengetik
    Object.keys(fields).forEach((name) => {
        const input = fields[name];
        input.addEventListener('blur', () => {
            if (input.value !== '' || input.dataset.touched) {
                input.dataset.touched = '1';
                validateField(name);
            }
        });
        input.addEventListener('input', () => {
            if (input.getAttribute('aria-invalid') === 'true') validateField(name);
        });
    });

    /* ---------- 4. Kirim pesanan ---------- */

    function showFormMessage(text) {
        el.formMessage.textContent = text || '';
        el.formMessage.hidden = !text;
    }

    function setSubmitting(isSubmitting) {
        el.submitBtn.disabled = isSubmitting;
        el.submitBtn.textContent = isSubmitting ? 'Mengirim…' : 'Kirim Pesanan';
        el.form.setAttribute('aria-busy', String(isSubmitting));
    }

    el.form.addEventListener('submit', async (event) => {
        event.preventDefault();
        showFormMessage(null);

        // Validasi semua field. Kalau ada yang salah, data TIDAK dikirim.
        const results = Object.keys(fields).map((name) => [name, validateField(name)]);
        const itemsOk = validateItems();
        const firstInvalid = results.find(([, ok]) => !ok);

        if (!itemsOk || firstInvalid) {
            showFormMessage('Ada isian yang perlu diperbaiki. Cek pesan berwarna merah.');
            if (!itemsOk) {
                el.itemsError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                const firstQty = el.menuList.querySelector('.qty__input');
                if (firstQty) firstQty.focus({ preventScroll: true });
            } else {
                fields[firstInvalid[0]].focus();
            }
            return;
        }

        const payload = {
            customer_name: fields.customer_name.value.trim(),
            phone: normalizePhone(fields.phone.value),
            pickup_time: fields.pickup_time.value,
            note: fields.note.value.trim() || null,
            items: [],
        };
        cart.forEach(({ menu, qty }) => {
            if (qty > 0) payload.items.push({ menu_id: menu.id, quantity: qty });
        });

        setSubmitting(true);
        try {
            const res = await request(config.orderUrl, {
                method: 'POST',
                body: JSON.stringify(payload),
            });

            if (res.status === 201) {
                onOrderSuccess(res.body.data);
                return;
            }

            if (res.status === 422 && res.body && res.body.errors) {
                applyServerErrors(res.body.errors);
                showFormMessage('Server menolak beberapa isian. Cek pesan berwarna merah.');
                return;
            }

            if (res.status === 419) {
                showFormMessage('Sesi halaman sudah habis. Muat ulang halaman lalu coba lagi.');
            } else if (res.status === 429) {
                showFormMessage('Terlalu banyak percobaan. Tunggu 1 menit lalu coba lagi.');
            } else {
                showFormMessage('Pesanan gagal dikirim karena gangguan server. Coba lagi sebentar lagi.');
            }
        } catch (err) {
            showFormMessage('Pesanan gagal dikirim. Periksa koneksi internetmu lalu coba lagi.');
        } finally {
            setSubmitting(false);
        }
    });

    function applyServerErrors(errors) {
        Object.entries(errors).forEach(([key, messages]) => {
            if (key.startsWith('items')) {
                setError('items', messages[0]);
            } else if (fields[key]) {
                setError(key, messages[0]);
            }
        });
    }

    function onOrderSuccess(order) {
        storageSet(STORAGE_KEY, order.code);

        el.form.reset();
        Object.values(fields).forEach((input) => { delete input.dataset.touched; });
        cart.forEach((entry, id) => setQty(id, 0));

        el.form.hidden = true;
        el.successCode.textContent = order.code;
        el.success.hidden = false;
        el.success.focus();

        el.codeInput.value = order.code;
        showStatus(order);
        startPolling(order.code);
    }

    el.newOrderBtn.addEventListener('click', () => {
        el.success.hidden = true;
        el.form.hidden = false;
        fields.customer_name.focus();
    });

    /* ---------- 5. Cek status + perbarui otomatis ---------- */

    let pollTimer = null;
    let activeCode = null;

    const STEPS = ['baru', 'diproses', 'siap', 'diambil'];
    const STEP_LABELS = {
        baru: 'Masuk',
        diproses: 'Dibuat',
        siap: 'Siap',
        diambil: 'Diambil',
    };

    function showStatusState(type, message) {
        if (type === 'loading') {
            el.statusResult.innerHTML = '<p class="state__loading">Mengecek status pesanan…</p>';
        } else if (type === 'empty') {
            el.statusResult.innerHTML = '<p class="state__empty">' + escapeHtml(message) + '</p>';
        } else if (type === 'error') {
            el.statusResult.innerHTML =
                '<div class="state__error"><p>' + escapeHtml(message) + '</p>' +
                '<button type="button" class="btn btn--ghost" data-action="retry-status">Coba lagi</button></div>';
        }
    }

    function showStatus(order, warning) {
        const isCancelled = order.status === 'dibatalkan';
        const currentIndex = STEPS.indexOf(order.status);

        const steps = isCancelled ? '' :
            '<ol class="steps">' + STEPS.map((step, i) => {
                let cls = 'steps__item';
                if (i < currentIndex) cls += ' steps__item--done';
                if (i === currentIndex) cls += ' steps__item--current';
                const current = i === currentIndex ? ' aria-current="step"' : '';
                return '<li class="' + cls + '"' + current + '>' + STEP_LABELS[step] + '</li>';
            }).join('') + '</ol>';

        const items = order.items.map((item) =>
            '<li><span>' + item.quantity + '× ' + escapeHtml(item.name) + '</span><span>' + rupiah(item.subtotal) + '</span></li>'
        ).join('');

        const updated = order.updated_at
            ? new Date(order.updated_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
            : '-';

        el.statusResult.innerHTML =
            '<article class="panel status-card status-card--' + order.status + '">' +
                '<header class="status-card__head">' +
                    '<h3>Pesanan ' + escapeHtml(order.code) + '</h3>' +
                    '<p class="badge badge--' + order.status + '">' + escapeHtml(order.status_label) + '</p>' +
                '</header>' +
                steps +
                '<ul class="summary__list">' + items + '</ul>' +
                '<p class="summary__total">Total <strong>' + rupiah(order.total) + '</strong></p>' +
                '<p class="status-card__meta">Jam ambil ' + order.pickup_time.replace(':', '.') +
                    ' · Diperbarui ' + updated +
                    (order.is_finished ? '' : ' · Status diperbarui otomatis') + '</p>' +
                (warning ? '<p class="status-card__warning" role="alert">' + escapeHtml(warning) + '</p>' : '') +
            '</article>';
    }

    let lastOrder = null;

    async function fetchStatus(code, { silent = false } = {}) {
        if (!silent) showStatusState('loading');

        try {
            const res = await request(config.statusUrl + '/' + encodeURIComponent(code));

            if (res.status === 404) {
                stopPolling();
                lastOrder = null;
                showStatusState('empty', 'Kode ' + code + ' tidak ditemukan. Pastikan kode sama dengan yang kamu dapat saat memesan.');
                return;
            }
            if (!res.ok) throw new Error('server');

            lastOrder = res.body.data;
            showStatus(lastOrder);

            if (lastOrder.is_finished) stopPolling();
        } catch (err) {
            if (silent && lastOrder) {
                // Saat update otomatis gagal, data lama tetap tampil + peringatan
                showStatus(lastOrder, 'Gagal memperbarui status. Mencoba lagi otomatis…');
            } else {
                showStatusState('error', 'Gagal mengecek status. Periksa koneksi internetmu lalu coba lagi.');
            }
        }
    }

    function startPolling(code) {
        stopPolling();
        activeCode = code;
        pollTimer = setInterval(() => {
            if (document.visibilityState === 'visible') fetchStatus(code, { silent: true });
        }, POLL_MS);
    }

    function stopPolling() {
        if (pollTimer) clearInterval(pollTimer);
        pollTimer = null;
    }

    el.statusForm.addEventListener('submit', (event) => {
        event.preventDefault();
        const code = el.codeInput.value.trim().toUpperCase();
        el.codeInput.value = code;
        const errorEl = document.getElementById('order_code-error');

        if (!/^KK[A-Z0-9]{4}$/.test(code)) {
            errorEl.textContent = 'Kode terdiri dari 6 karakter dan diawali KK, contoh KK7F3Q.';
            errorEl.hidden = false;
            el.codeInput.setAttribute('aria-invalid', 'true');
            el.codeInput.focus();
            return;
        }
        errorEl.hidden = true;
        el.codeInput.removeAttribute('aria-invalid');

        lastOrder = null;
        activeCode = code;
        storageSet(STORAGE_KEY, code);
        fetchStatus(code).then(() => {
            if (lastOrder && !lastOrder.is_finished) startPolling(code);
        });
    });

    el.statusResult.addEventListener('click', (event) => {
        if (event.target.closest('[data-action="retry-status"]') && activeCode) {
            fetchStatus(activeCode).then(() => {
                if (lastOrder && !lastOrder.is_finished) startPolling(activeCode);
            });
        }
    });

    /* ---------- Mulai ---------- */

    loadMenu();

    const savedCode = storageGet(STORAGE_KEY);
    if (savedCode) {
        el.codeInput.value = savedCode;
        activeCode = savedCode;
        fetchStatus(savedCode).then(() => {
            if (lastOrder && !lastOrder.is_finished) startPolling(savedCode);
        });
    }
})();
