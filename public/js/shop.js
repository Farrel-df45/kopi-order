/**
 * Kopi Kita: interaksi halaman pembeli
 *
 * 1. Ambil menu dari server (fetch) + keadaan memuat/kosong/galat
 * 2. Klik "Pilih" → jendela pilihan ukuran cup, gula, jumlah → masuk keranjang
 * 3. Keranjang: ubah jumlah/hapus → total berubah tanpa reload
 * 4. Validasi formulir di browser sebelum dikirim
 * 5. Kirim pesanan (fetch POST), tampilkan galat dari server kalau ada
 * 6. Cek status pakai kode + perbarui otomatis tiap 15 detik
 */
(function () {
    'use strict';

    const config = window.KOPI;
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    const MAX_QTY = 10;
    const MAX_LINES = 20;
    const OPEN_TIME = '08:00';
    const CLOSE_TIME = '16:00';
    const PREP_MINUTES = 10;
    const POLL_MS = 15000;
    const REQUEST_TIMEOUT_MS = 10000;
    const STORAGE_KEY = 'kopikita:last-code';

    // ===== Keadaan halaman disimpan di sini =====
    const menus = new Map();   // id menu → data menu dari server
    let sugars = [];           // pilihan gula dari server
    let cart = [];             // [{ key, menuId, size, sugar, qty }]
    let memberPercent = 0;     // > 0 kalau nomor WhatsApp milik member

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
        // jendela pilihan
        dialog: document.getElementById('option-dialog'),
        optionForm: document.getElementById('option-form'),
        optionImage: document.getElementById('option-image'),
        optionTitle: document.getElementById('option-title'),
        optionDesc: document.getElementById('option-desc'),
        sizeChoices: document.getElementById('size-choices'),
        sugarChoices: document.getElementById('sugar-choices'),
        optionQty: document.getElementById('option-qty'),
        optionSubtotal: document.getElementById('option-subtotal'),
        optionCancel: document.getElementById('option-cancel'),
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
        div.textContent = text == null ? '' : String(text);
        return div.innerHTML;
    }

    function storageGet(key) {
        try { return localStorage.getItem(key); } catch (e) { return null; }
    }

    function storageSet(key, value) {
        try { localStorage.setItem(key, value); } catch (e) { /* abaikan */ }
    }

    function clampQty(value, min) {
        let qty = parseInt(value, 10);
        if (Number.isNaN(qty)) qty = min;
        return Math.min(MAX_QTY, Math.max(min, qty));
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

    function sizeOf(menu, sizeKey) {
        return menu.sizes.find((s) => s.key === sizeKey) || menu.sizes[0];
    }

    function sugarLabel(key) {
        const found = sugars.find((s) => s.key === key);
        return found ? found.label : key;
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
        el.submitBtn.disabled = true;
    }

    async function loadMenu() {
        showMenuState('loading');
        menus.clear();
        cart = [];
        renderCart();

        try {
            const res = await request(config.menuUrl);
            if (!res.ok) throw new Error('server');

            const groups = res.body.data || [];
            sugars = res.body.sugars || [];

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
            list.className = 'menu-grid';

            group.items.forEach((menu) => {
                menus.set(menu.id, menu);
                list.appendChild(buildMenuCard(menu));
            });

            section.append(heading, list);
            el.menuList.appendChild(section);
        });
    }

    function buildMenuCard(menu) {
        const node = el.itemTemplate.content.firstElementChild.cloneNode(true);
        node.dataset.menuId = menu.id;

        const img = node.querySelector('.menu-card__img');
        if (menu.image_url) {
            img.src = menu.image_url;
            img.alt = menu.name;
            // Kalau file gambar hilang, sembunyikan gambar → ikon ☕ di belakangnya terlihat
            img.addEventListener('error', () => node.classList.add('menu-card--no-image'), { once: true });
        } else {
            img.remove();
            node.classList.add('menu-card--no-image');
        }

        node.querySelector('.menu-card__name').textContent = menu.name;

        const desc = node.querySelector('.menu-card__desc');
        if (menu.description) desc.textContent = menu.description;
        else desc.remove();

        const price = node.querySelector('.menu-card__price data');
        price.value = menu.price;
        price.textContent = rupiah(menu.price);

        const btn = node.querySelector('.menu-card__btn');
        btn.dataset.menuId = menu.id;
        btn.setAttribute('aria-label', 'Pilih ' + menu.name);

        return node;
    }

    el.menuState.addEventListener('click', (event) => {
        if (event.target.closest('[data-action="retry-menu"]')) loadMenu();
    });

    /* ---------- 2. Jendela pilihan ukuran, gula, jumlah ---------- */

    let dialogMenu = null;

    function openOptions(menuId) {
        dialogMenu = menus.get(menuId);
        if (!dialogMenu) return;

        el.optionTitle.textContent = dialogMenu.name;
        el.optionDesc.textContent = dialogMenu.description || '';
        el.optionDesc.hidden = !dialogMenu.description;

        if (dialogMenu.image_url) {
            el.optionImage.src = dialogMenu.image_url;
            el.optionImage.alt = dialogMenu.name;
            el.optionImage.hidden = false;
        } else {
            el.optionImage.hidden = true;
        }

        el.sizeChoices.innerHTML = dialogMenu.sizes.map((size, i) =>
            '<label class="choice">' +
                '<input type="radio" name="size" value="' + size.key + '"' + (i === 0 ? ' checked' : '') + '>' +
                '<span class="choice__text">' +
                    '<span class="choice__name">' + escapeHtml(size.label) + '</span>' +
                    '<span class="choice__price">' + (size.extra > 0 ? '+' + rupiah(size.extra) : rupiah(size.price)) + '</span>' +
                '</span>' +
            '</label>'
        ).join('');

        el.sugarChoices.innerHTML = sugars.map((sugar) =>
            '<label class="choice">' +
                '<input type="radio" name="sugar" value="' + sugar.key + '"' + (sugar.key === 'normal' ? ' checked' : '') + '>' +
                '<span class="choice__text"><span class="choice__name">' + escapeHtml(sugar.label) + '</span></span>' +
            '</label>'
        ).join('');

        el.optionQty.value = 1;
        updateDialogSubtotal();

        el.dialog.showModal();
    }

    function selectedOptions() {
        const size = el.optionForm.querySelector('input[name="size"]:checked');
        const sugar = el.optionForm.querySelector('input[name="sugar"]:checked');
        return {
            size: size ? size.value : 'small',
            sugar: sugar ? sugar.value : 'normal',
            qty: clampQty(el.optionQty.value, 1),
        };
    }

    function updateDialogSubtotal() {
        if (!dialogMenu) return;
        const { size, qty } = selectedOptions();
        el.optionSubtotal.textContent = rupiah(sizeOf(dialogMenu, size).price * qty);
    }

    el.menuList.addEventListener('click', (event) => {
        const btn = event.target.closest('.menu-card__btn');
        if (btn) openOptions(Number(btn.dataset.menuId));
    });

    el.optionForm.addEventListener('change', (event) => {
        if (event.target === el.optionQty) el.optionQty.value = clampQty(el.optionQty.value, 1);
        updateDialogSubtotal();
    });

    el.optionForm.addEventListener('click', (event) => {
        const step = event.target.closest('[data-dialog-step]');
        if (!step) return;
        el.optionQty.value = clampQty(Number(el.optionQty.value) + Number(step.dataset.dialogStep), 1);
        updateDialogSubtotal();
    });

    el.optionCancel.addEventListener('click', () => el.dialog.close());

    // Klik di luar kotak jendela = tutup
    el.dialog.addEventListener('click', (event) => {
        if (event.target === el.dialog) el.dialog.close();
    });

    el.optionForm.addEventListener('submit', (event) => {
        event.preventDefault();
        const { size, sugar, qty } = selectedOptions();
        const added = addToCart(dialogMenu.id, size, sugar, qty);
        el.dialog.close();

        if (added) {
            const btn = el.menuList.querySelector('.menu-card__btn[data-menu-id="' + dialogMenu.id + '"]');
            if (btn) btn.focus();
        }
    });

    /* ---------- 3. Keranjang ---------- */

    function addToCart(menuId, size, sugar, qty) {
        const key = menuId + '|' + size + '|' + sugar;
        const existing = cart.find((line) => line.key === key);

        if (existing) {
            // Menu + ukuran + gula yang sama digabung jadi satu baris
            existing.qty = clampQty(existing.qty + qty, 1);
        } else {
            if (cart.length >= MAX_LINES) {
                setError('items', 'Maksimal ' + MAX_LINES + ' jenis item dalam satu pesanan.');
                return false;
            }
            cart.push({ key, menuId, size, sugar, qty });
        }

        renderCart();
        setError('items', null);
        return true;
    }

    function changeLineQty(key, delta) {
        const line = cart.find((l) => l.key === key);
        if (!line) return;
        line.qty += delta;
        if (line.qty <= 0) {
            cart = cart.filter((l) => l.key !== key);
        } else {
            line.qty = clampQty(line.qty, 1);
        }
        renderCart();
    }

    function cartTotal() {
        return cart.reduce((sum, line) => {
            const menu = menus.get(line.menuId);
            return sum + sizeOf(menu, line.size).price * line.qty;
        }, 0);
    }

    function renderCart() {
        el.summaryList.innerHTML = '';

        cart.forEach((line) => {
            const menu = menus.get(line.menuId);
            const size = sizeOf(menu, line.size);
            const li = document.createElement('li');
            li.className = 'cart-line';
            li.innerHTML =
                '<div class="cart-line__info">' +
                    '<span class="cart-line__name">' + escapeHtml(menu.name) + '</span>' +
                    '<span class="cart-line__opt">' + escapeHtml(size.label) + ' · ' + escapeHtml(sugarLabel(line.sugar)) + '</span>' +
                    '<span class="cart-line__price">' + rupiah(size.price * line.qty) + '</span>' +
                '</div>' +
                '<div class="qty qty--small" role="group" aria-label="Jumlah ' + escapeHtml(menu.name) + ' ' + escapeHtml(size.label) + '">' +
                    '<button type="button" class="qty__btn" data-line="' + line.key + '" data-step="-1" aria-label="' +
                        (line.qty === 1 ? 'Hapus' : 'Kurangi') + ' ' + escapeHtml(menu.name) + '">' + (line.qty === 1 ? '×' : '−') + '</button>' +
                    '<span class="qty__value" aria-live="polite">' + line.qty + '</span>' +
                    '<button type="button" class="qty__btn" data-line="' + line.key + '" data-step="1" aria-label="Tambah ' + escapeHtml(menu.name) + '"' +
                        (line.qty >= MAX_QTY ? ' disabled' : '') + '>+</button>' +
                '</div>';
            el.summaryList.appendChild(li);
        });

        el.summaryEmpty.hidden = cart.length > 0;
        // Hanya tampilan; angka yang dipakai tetap dihitung ulang di server
        const subtotal = cartTotal();
        const cut = Math.floor(subtotal * memberPercent / 100);
        document.getElementById('summary-discount').hidden = cut === 0;
        document.getElementById('summary-subtotal').textContent = rupiah(subtotal);
        document.getElementById('summary-cut').textContent = '−' + rupiah(cut);
        el.summaryTotal.textContent = rupiah(subtotal - cut);

        // Tandai kartu menu yang sudah ada di keranjang
        el.menuList.querySelectorAll('.menu-card').forEach((card) => {
            const count = cart
                .filter((l) => l.menuId === Number(card.dataset.menuId))
                .reduce((sum, l) => sum + l.qty, 0);
            card.classList.toggle('menu-card--selected', count > 0);
            const btn = card.querySelector('.menu-card__btn');
            btn.textContent = count > 0 ? 'Tambah lagi (' + count + ')' : 'Pilih';
        });
    }

    el.summaryList.addEventListener('click', (event) => {
        const btn = event.target.closest('[data-line]');
        if (btn) changeLineQty(btn.dataset.line, Number(btn.dataset.step));
    });

    /* ---------- Diskon member ---------- */

    let memberTimer = null;

    function setMember(percent) {
        memberPercent = percent;
        document.getElementById('member-note').textContent =
            percent ? 'Nomor member terdaftar, diskon ' + percent + '% dipakai.' : '';
        renderCart();
    }

    fields.phone.addEventListener('input', () => {
        clearTimeout(memberTimer);
        if (memberPercent) setMember(0);
        const phone = normalizePhone(fields.phone.value);
        if (!/^(08|\+628)[0-9]{8,11}$/.test(phone)) return;

        // tunggu sebentar supaya tidak mengirim permintaan tiap ketikan
        memberTimer = setTimeout(async () => {
            try {
                const res = await request(config.memberUrl, { method: 'POST', body: JSON.stringify({ phone }) });
                // abaikan jawaban lama kalau nomornya sudah diganti
                if (res.ok && phone === normalizePhone(fields.phone.value)) {
                    setMember(res.body.member ? res.body.percent : 0);
                }
            } catch (e) { /* diskon tetap dihitung server saat pesanan dikirim */ }
        }, 600);
    });

    /* ---------- 4. Validasi di browser ---------- */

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
        if (cart.length === 0) {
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

    /* ---------- 5. Kirim pesanan ---------- */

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
                const firstBtn = el.menuList.querySelector('.menu-card__btn');
                if (firstBtn) firstBtn.focus({ preventScroll: true });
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
            items: cart.map((line) => ({
                menu_id: line.menuId,
                size: line.size,
                sugar: line.sugar,
                quantity: line.qty,
            })),
        };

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
        clearTimeout(memberTimer);
        setMember(0);
        Object.values(fields).forEach((input) => { delete input.dataset.touched; });
        cart = [];
        renderCart();

        el.form.hidden = true;
        el.successCode.textContent = order.code;
        el.success.hidden = false;
        el.success.focus();

        el.codeInput.value = order.code;
        activeCode = order.code;
        lastOrder = order;
        showStatus(order);
        startPolling(order.code);
    }

    el.newOrderBtn.addEventListener('click', () => {
        el.success.hidden = true;
        el.form.hidden = false;
        fields.customer_name.focus();
    });

    /* ---------- 6. Cek status + perbarui otomatis ---------- */

    let pollTimer = null;
    let activeCode = null;
    let lastOrder = null;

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
            '<li><span>' + item.quantity + '× ' + escapeHtml(item.name) +
                (item.options ? '<small class="item-options">' + escapeHtml(item.options) + '</small>' : '') +
            '</span><span>' + rupiah(item.subtotal) + '</span></li>'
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
                (order.discount ? '<p class="discount-line"><span>Diskon member</span><span>−' + rupiah(order.discount) + '</span></p>' : '') +
                '<p class="summary__total">Total <strong>' + rupiah(order.total) + '</strong></p>' +
                '<p class="status-card__meta">Jam ambil ' + order.pickup_time.replace(':', '.') +
                    ' · Diperbarui ' + updated +
                    (order.is_finished ? '' : ' · Status diperbarui otomatis') + '</p>' +
                (warning ? '<p class="status-card__warning" role="alert">' + escapeHtml(warning) + '</p>' : '') +
            '</article>';
    }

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

    function checkCode(code) {
        lastOrder = null;
        activeCode = code;
        fetchStatus(code).then(() => {
            if (lastOrder && !lastOrder.is_finished) startPolling(code);
        });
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

        storageSet(STORAGE_KEY, code);
        checkCode(code);
    });

    el.statusResult.addEventListener('click', (event) => {
        if (event.target.closest('[data-action="retry-status"]') && activeCode) {
            checkCode(activeCode);
        }
    });

    /* ---------- Mulai ---------- */

    loadMenu();

    const savedCode = storageGet(STORAGE_KEY);
    if (savedCode) {
        el.codeInput.value = savedCode;
        checkCode(savedCode);
    }
})();
