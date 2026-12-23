'use strict';

(() => {
    const form = document.getElementById('member-form');
    const button = document.getElementById('member-btn');
    const message = document.getElementById('member-message');
    const success = document.getElementById('member-success');
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const fields = {
        name: document.getElementById('name'),
        phone: document.getElementById('phone'),
    };

    // Setiap aturan mengembalikan pesan galat, atau '' kalau benar.
    const validators = {
        name(value) {
            if (!value) return 'Nama wajib diisi.';
            if (value.length < 3) return 'Nama minimal 3 huruf.';
            if (!/^[\p{L}\s.'-]+$/u.test(value)) return 'Nama hanya boleh berisi huruf, spasi, titik, atau tanda petik.';
            return '';
        },
        phone(value) {
            if (!value) return 'Nomor WhatsApp wajib diisi.';
            if (!/^(08|\+628)[0-9]{8,11}$/.test(value)) {
                return 'Nomor WhatsApp harus diawali 08 atau +628. Contoh: 081234567890.';
            }
            return '';
        },
    };

    function showError(name, text) {
        const box = document.getElementById(name + '-error');
        box.textContent = text;
        box.hidden = !text;
        fields[name].setAttribute('aria-invalid', text ? 'true' : 'false');
    }

    function validate(name) {
        const text = validators[name](fields[name].value.trim());
        showError(name, text);
        return !text;
    }

    function showMessage(text) {
        message.textContent = text;
        message.hidden = !text;
    }

    Object.keys(fields).forEach((name) => {
        fields[name].addEventListener('blur', () => validate(name));
        fields[name].addEventListener('input', () => showError(name, ''));
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        showMessage('');

        const invalid = Object.keys(fields).filter((name) => !validate(name));
        if (invalid.length) {
            fields[invalid[0]].focus();
            return; // isian salah: tidak ada permintaan ke server
        }

        button.disabled = true;
        button.textContent = 'Mengirim…';

        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), 10000);

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ name: fields.name.value.trim(), phone: fields.phone.value.trim() }),
                signal: controller.signal,
            });
            const body = await response.json().catch(() => ({}));

            if (response.status === 201) {
                document.getElementById('member-success-text').textContent = body.message;
                form.hidden = true;
                success.hidden = false;
                success.focus();
            } else if (response.status === 422) {
                Object.entries(body.errors || {}).forEach(([name, list]) => {
                    if (fields[name]) showError(name, list[0]);
                });
            } else if (response.status === 419) {
                showMessage('Sesi halaman habis. Muat ulang halaman lalu coba lagi.');
            } else if (response.status === 429) {
                showMessage('Terlalu banyak percobaan. Tunggu 1 menit.');
            } else {
                showMessage('Server sedang bermasalah. Coba lagi sebentar.');
            }
        } catch (error) {
            showMessage('Gagal terhubung. Periksa internetmu lalu coba lagi.');
        } finally {
            clearTimeout(timer);
            button.disabled = false;
            button.textContent = 'Daftar';
        }
    });
})();