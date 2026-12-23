(() => {
    'use strict';

    const header = document.querySelector('.site-header');
    const button = header.querySelector('.nav-toggle');

    // Tanpa JavaScript, menu tetap tampil biasa; kelas ini yang mengaktifkan hamburger.
    header.classList.add('site-header--js');

    function setOpen(open) {
        header.classList.toggle('site-header--open', open);
        button.setAttribute('aria-expanded', String(open));
    }

    button.addEventListener('click', () => setOpen(button.getAttribute('aria-expanded') !== 'true'));

    // Tutup setelah memilih link, klik di luar, atau tekan Escape
    header.querySelector('.site-nav').addEventListener('click', (e) => {
        if (e.target.closest('a')) setOpen(false);
    });
    document.addEventListener('click', (e) => {
        if (!header.contains(e.target)) setOpen(false);
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && button.getAttribute('aria-expanded') === 'true') {
            setOpen(false);
            button.focus();
        }
    });
})();
