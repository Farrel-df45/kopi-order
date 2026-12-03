<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Kopi Kita | Pesan Kopi Tanpa Antre</title>
    <meta name="description" content="Pesan kopi Kopi Kita dari HP, ambil di stand tanpa antre.">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="{{ asset('js/shop.js') }}" defer></script>
</head>
<body>
    <a class="skip-link" href="#konten">Lewati ke konten utama</a>

    <header class="site-header">
        <div class="container site-header__inner">
            <p class="brand"><a href="{{ route('shop') }}">Kopi Kita</a></p>
            <nav aria-label="Navigasi utama">
                <ul class="nav-list">
                    <li><a href="#pesan">Pesan</a></li>
                    <li><a href="#status">Cek Status</a></li>
                    <li><a href="#info">Info</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main id="konten">
        <section class="hero" aria-labelledby="judul-utama">
            <div class="container">
                <h1 id="judul-utama">Pesan kopi dari HP, ambil tanpa antre.</h1>
                <p class="hero__lead">Pilih menu, isi nama dan nomor WhatsApp, lalu tunjukkan kode pesanan di stand.</p>
            </div>
        </section>

        {{-- ========== PESAN ========== --}}
        <section id="pesan" class="section" aria-labelledby="judul-pesan">
            <div class="container">
                <h2 id="judul-pesan">Pesan Sekarang</h2>

                <form id="order-form" class="order-form" action="{{ route('shop.store') }}" method="post" novalidate>
                    @csrf

                    <fieldset class="panel order-form__menu">
                        <legend>1. Pilih menu</legend>

                        {{-- Keadaan memuat / kosong / galat untuk daftar menu --}}
                        <div id="menu-state" class="state" role="status" aria-live="polite">
                            <p class="state__loading">Memuat menu…</p>
                        </div>

                        <div id="menu-list" class="menu-list" hidden></div>

                        <p id="items-error" class="field-error" hidden></p>
                    </fieldset>

                    <div class="order-form__side">
                        <fieldset class="panel">
                            <legend>2. Data pemesan</legend>

                            <div class="field">
                                <label for="customer_name">Nama</label>
                                <input type="text" id="customer_name" name="customer_name"
                                       autocomplete="name" maxlength="50" required
                                       aria-describedby="customer_name-error">
                                <p id="customer_name-error" class="field-error" hidden></p>
                            </div>

                            <div class="field">
                                <label for="phone">Nomor WhatsApp</label>
                                <input type="tel" id="phone" name="phone" inputmode="tel"
                                       autocomplete="tel" maxlength="16" placeholder="081234567890" required
                                       aria-describedby="phone-hint phone-error">
                                <p id="phone-hint" class="field-hint">Dipakai panitia untuk menghubungi kalau ada kendala.</p>
                                <p id="phone-error" class="field-error" hidden></p>
                            </div>

                            <div class="field">
                                <label for="pickup_time">Jam ambil</label>
                                <input type="time" id="pickup_time" name="pickup_time"
                                       min="08:00" max="16:00" step="300" required
                                       aria-describedby="pickup_time-hint pickup_time-error">
                                <p id="pickup_time-hint" class="field-hint">Stand buka 08.00–16.00. Siapkan minimal 10 menit dari sekarang.</p>
                                <p id="pickup_time-error" class="field-error" hidden></p>
                            </div>

                            <div class="field">
                                <label for="note">Catatan <span class="optional">(opsional)</span></label>
                                <textarea id="note" name="note" rows="2" maxlength="200"
                                          placeholder="Contoh: less sugar, es dipisah"
                                          aria-describedby="note-error"></textarea>
                                <p id="note-error" class="field-error" hidden></p>
                            </div>
                        </fieldset>

                        <section class="panel summary" aria-labelledby="judul-ringkasan">
                            <h3 id="judul-ringkasan">Ringkasan</h3>
                            <ul id="summary-list" class="summary__list"></ul>
                            <p id="summary-empty" class="summary__empty">Belum ada menu dipilih.</p>
                            <p class="summary__total">
                                Total <output id="summary-total" for="menu-list" aria-live="polite">Rp0</output>
                            </p>

                            <button type="submit" id="submit-btn" class="btn btn--primary btn--block">Kirim Pesanan</button>
                            <p id="form-message" class="form-message" role="alert" hidden></p>
                        </section>
                    </div>
                </form>

                {{-- Muncul setelah pesanan berhasil --}}
                <section id="order-success" class="panel success" aria-labelledby="judul-sukses" tabindex="-1" hidden>
                    <h3 id="judul-sukses">Pesanan terkirim!</h3>
                    <p>Simpan kode ini dan tunjukkan saat mengambil pesanan:</p>
                    <p class="success__code" id="success-code"></p>
                    <div class="success__actions">
                        <a href="#status" class="btn btn--primary">Lihat status</a>
                        <button type="button" id="new-order-btn" class="btn btn--ghost">Pesan lagi</button>
                    </div>
                </section>
            </div>
        </section>

        {{-- ========== CEK STATUS ========== --}}
        <section id="status" class="section section--alt" aria-labelledby="judul-status">
            <div class="container container--narrow">
                <h2 id="judul-status">Cek Status Pesanan</h2>

                <form id="status-form" class="status-form" novalidate>
                    <div class="field">
                        <label for="order_code">Kode pesanan</label>
                        <div class="input-row">
                            <input type="text" id="order_code" name="order_code"
                                   placeholder="KK7F3Q" maxlength="6" autocomplete="off"
                                   autocapitalize="characters" spellcheck="false"
                                   aria-describedby="order_code-error">
                            <button type="submit" class="btn btn--primary">Cek</button>
                        </div>
                        <p id="order_code-error" class="field-error" hidden></p>
                    </div>
                </form>

                {{-- Keadaan memuat / kosong / galat / berhasil untuk status --}}
                <div id="status-result" class="status-result" aria-live="polite">
                    <p class="state__empty">Masukkan kode pesanan untuk melihat statusnya.</p>
                </div>
            </div>
        </section>

        {{-- ========== INFO ========== --}}
        <section id="info" class="section" aria-labelledby="judul-info">
            <div class="container">
                <h2 id="judul-info">Info Pengambilan</h2>
                <dl class="info-list">
                    <div>
                        <dt>Lokasi</dt>
                        <dd>Stand Kopi Kita, dekat lapangan utama.</dd>
                    </div>
                    <div>
                        <dt>Jam buka</dt>
                        <dd>08.00–16.00</dd>
                    </div>
                    <div>
                        <dt>Pembayaran</dt>
                        <dd>Bayar tunai atau QRIS saat mengambil pesanan.</dd>
                    </div>
                </dl>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container">
            <p>&copy; {{ date('Y') }} Kopi Kita. Data pesanan hanya dipakai untuk kegiatan ini dan dihapus setelah acara.</p>
        </div>
    </footer>

    {{-- Template satu item menu, dipakai shop.js untuk membuat daftar menu --}}
    <template id="menu-item-template">
        <li class="menu-item">
            <div class="menu-item__info">
                <h4 class="menu-item__name"></h4>
                <p class="menu-item__desc"></p>
                <data class="menu-item__price" value=""></data>
            </div>
            <div class="qty" role="group">
                <button type="button" class="qty__btn" data-step="-1">−</button>
                <label class="visually-hidden"></label>
                <input type="number" class="qty__input" min="0" max="10" step="1" value="0" inputmode="numeric">
                <button type="button" class="qty__btn" data-step="1">+</button>
            </div>
        </li>
    </template>

    <script>
        window.KOPI = {
            menuUrl: @json(route('shop.menu')),
            orderUrl: @json(route('shop.store')),
            statusUrl: @json(url('/api/pesanan')),
        };
    </script>
</body>
</html>
