<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Kopi Kita | Pesan Kopi Tanpa Antre</title>
    <script src="{{ asset('js/nav.js') }}?v={{ filemtime(public_path('js/nav.js')) }}" defer></script>
    <meta name="description" content="Pesan kopi Kopi Kita dari HP, ambil di stand tanpa antre.">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <script src="{{ asset('js/shop.js') }}" defer></script>
</head>
<body>
    <a class="skip-link" href="#konten">Lewati ke konten utama</a>

    @include('partials.header')

    <main id="konten">
        <section class="hero @if ($bannerUrl) hero--image @endif" aria-labelledby="judul-utama">
            @if ($bannerUrl)
                {{-- Gambar dekoratif: alt kosong supaya tidak dibacakan pembaca layar --}}
                <img src="{{ $bannerUrl }}" alt="" class="hero__img">
            @endif
            <div class="container hero__content">
                <h1 id="judul-utama">Pesan kopi dari HP, ambil tanpa antre.</h1>
                <p class="hero__lead">Pilih menu, ukuran cup, dan level gula, lalu tunjukkan kode pesanan di stand.</p>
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
                        <section class="panel summary" aria-labelledby="judul-ringkasan">
                            <h3 id="judul-ringkasan">Pesananmu</h3>
                            <ul id="summary-list" class="cart-list"></ul>
                            <p id="summary-empty" class="summary__empty">Belum ada menu dipilih. Klik <strong>Pilih</strong> di menu.</p>
                            <div id="summary-discount" hidden>
                                <p class="discount-line"><span>Subtotal</span><span id="summary-subtotal"></span></p>
                                <p class="discount-line"><span>Diskon member</span><span id="summary-cut"></span></p>
                            </div>
                            <p class="summary__total">
                                Total <output id="summary-total" aria-live="polite">Rp0</output>
                            </p>
                        </section>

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
                                <p id="phone-hint" class="field-hint">Dipakai panitia untuk menghubungi kalau ada kendala. Member? Pakai nomor yang terdaftar.</p>
                                <p id="member-note" class="field-hint" role="status"></p>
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
                                          placeholder="Contoh: es dipisah"
                                          aria-describedby="note-error"></textarea>
                                <p id="note-error" class="field-error" hidden></p>
                            </div>

                            <button type="submit" id="submit-btn" class="btn btn--primary btn--block">Kirim Pesanan</button>
                            <p id="form-message" class="form-message" role="alert" hidden></p>
                        </fieldset>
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

        <section class="section" aria-labelledby="judul-member">
            <div class="container">
                <div class="panel member-benefit">
                    <h2 id="judul-member">Jadi member Kopi Kita</h2>
                    <p>Dapat potongan diskon maksimal {{ \App\Models\Member::DISCOUNT_PERCENT }}% setiap pesan menu.</p>
                    <a href="{{ route('member.create') }}" class="btn btn--primary">Daftar member</a>
                </div>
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

    {{-- Jendela pilihan: ukuran cup, level gula, jumlah --}}
    <dialog id="option-dialog" class="option-dialog" aria-labelledby="option-title">
        <form id="option-form" class="option-form" novalidate>
            <div class="option-form__media">
                <img id="option-image" src="" alt="" class="option-form__img" hidden>
            </div>

            <div class="option-form__body">
                <h3 id="option-title"></h3>
                <p id="option-desc" class="option-form__desc"></p>

                <fieldset class="choice-group">
                    <legend>Ukuran cup</legend>
                    <div id="size-choices" class="choices"></div>
                </fieldset>

                <fieldset class="choice-group">
                    <legend>Level gula <span class="optional">(gratis)</span></legend>
                    <div id="sugar-choices" class="choices"></div>
                </fieldset>

                <div class="option-form__qty">
                    <span class="option-form__label" id="option-qty-label">Jumlah</span>
                    <div class="qty" role="group" aria-labelledby="option-qty-label">
                        <button type="button" class="qty__btn" data-dialog-step="-1" aria-label="Kurangi jumlah">−</button>
                        <label for="option-qty" class="visually-hidden">Jumlah</label>
                        <input type="number" id="option-qty" class="qty__input" min="1" max="10" step="1" value="1" inputmode="numeric">
                        <button type="button" class="qty__btn" data-dialog-step="1" aria-label="Tambah jumlah">+</button>
                    </div>
                </div>
            </div>

            <div class="option-form__actions">
                <button type="button" id="option-cancel" class="btn btn--ghost">Batal</button>
                <button type="submit" class="btn btn--primary">
                    <span class="nowrap">Tambah · <span id="option-subtotal">Rp0</span></span>
                </button>
            </div>
        </form>
    </dialog>

    {{-- Template satu kartu menu, dipakai shop.js untuk membuat daftar menu --}}
    <template id="menu-item-template">
        <li class="menu-card">
            <div class="menu-card__media">
                <img class="menu-card__img" src="" alt="" width="400" height="300" loading="lazy">
                <span class="menu-card__placeholder" aria-hidden="true">☕</span>
            </div>
            <div class="menu-card__body">
                <h4 class="menu-card__name"></h4>
                <p class="menu-card__desc"></p>
                <p class="menu-card__price">Mulai <data value=""></data></p>
            </div>
            <button type="button" class="btn btn--primary menu-card__btn">Pilih</button>
        </li>
    </template>

    <script>
        window.KOPI = {
            menuUrl: @json(route('shop.menu')),
            orderUrl: @json(route('shop.store')),
            memberUrl: @json(route('member.check')),
            statusUrl: @json(url('/api/pesanan')),
        };
    </script>
</body>
</html>
