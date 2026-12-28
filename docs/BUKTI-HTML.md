# Bukti Implementasi HTML Semantik

Elemen HTML semantik yang dipakai di halaman pembeli (`resources/views/shop.blade.php` dan `resources/views/partials/header.blade.php`):

| Elemen | File · Baris | Fungsi |
|---|---|---|
| `header` | header: 1–25 | Bagian kepala halaman: nama toko, tombol hamburger, navigasi |
| `nav` | header: 11–23 | Navigasi ke Pesan, Cek Status, Info, dan Member |
| `ul` / `li` | header: 12–22, shop: 54 | Daftar tautan navigasi dan daftar isi keranjang |
| `button` + `aria-expanded` | header: 5–8 | Tombol buka/tutup menu di HP |
| `main` | shop: 18–178 | Konten utama halaman |
| `section` + `aria-labelledby` | shop: 19, 31, 52, 110, 122, 133, 159 | Mengelompokkan konten per topik, diberi nama dari heading-nya |
| `h1` | shop: 25 | Judul utama halaman (hanya satu) |
| `h2` | shop: 33, 125, 135, 161 | Judul bagian: Pesan Sekarang, Jadi Member, Cek Status Pesanan, Info Pengambilan |
| `h3` | shop: 53, 111 | Sub-bagian: Pesananmu, Pesanan terkirim |
| `h4` | shop: 235 | Nama tiap menu (di dalam kategori `h3` yang dibuat `shop.js`) |
| `form` | shop: 35, 137 | Formulir pesanan dan formulir cek status |
| `fieldset` + `legend` | shop: 38–39, 65–66 | Kelompok isian "1. Pilih menu" dan "2. Data pemesan" |
| `label` | shop: 69, 77, 87, 96 | Label untuk tiap isian formulir |
| `output` | shop: 61 | Hasil hitungan total harga |
| `dl` / `dt` / `dd` | shop: 162–175 | Pasangan istilah–keterangan di Info Pengambilan |
| `footer` | shop: 180–184 | Bagian penutup halaman |
| `dialog` | shop: 187 | Jendela pilihan ukuran cup dan level gula |

Halaman daftar member (`resources/views/member.blade.php`) memakai `main` (baris 17), `form` (27), dan `label` (31, 38).

Hierarki heading: `h1` → `h2` → `h3` → `h4`, tanpa level yang dilompati.

### A. Kepala Halaman dan Navigasi
**File:** `resources/views/partials/header.blade.php` · **Baris:** 1–25

```blade
<header class="site-header">
    <div class="container site-header__inner">
        <p class="brand"><a href="{{ route('shop') }}">Kopi Kita</a></p>

        <button type="button" class="nav-toggle" aria-expanded="false" aria-controls="site-nav">
            <span class="visually-hidden">Menu navigasi</span>
            <span class="nav-toggle__bars" aria-hidden="true"></span>
        </button>

        @php $home = request()->routeIs('shop') ? '' : route('shop'); @endphp
        <nav id="site-nav" class="site-nav" aria-label="Navigasi utama">
            <ul class="nav-list">
                <li><a href="{{ $home }}#pesan">Pesan</a></li>
                <li><a href="{{ $home }}#status">Cek Status</a></li>
                <li><a href="{{ $home }}#info">Info</a></li>
                <li>
                    <a href="{{ route('member.create') }}"
                       @if (request()->routeIs('member.create')) aria-current="page" @endif>
                        Member <small>diskon maks. {{ \App\Models\Member::DISCOUNT_PERCENT }}%</small>
                    </a>
                </li>
            </ul>
        </nav>
    </div>
</header>
```

`header` menandai bagian kepala halaman. `nav` menandai area navigasi, dan isinya berupa daftar tautan (`ul` / `li`). File ini dipakai bersama oleh halaman pembeli dan halaman member lewat `@include`.

### B. Konten Utama dan Judul Halaman
**File:** `resources/views/shop.blade.php` · **Baris:** 18–33

```blade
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
```

`main` membungkus seluruh konten utama. Tiap `section` diberi nama lewat `aria-labelledby` yang menunjuk ke heading-nya sendiri.

### C. Formulir dengan Kelompok Isian
**File:** `resources/views/shop.blade.php` · **Baris:** 35–39 dan 65–74

```blade
                <form id="order-form" class="order-form" action="{{ route('shop.store') }}" method="post" novalidate>
                    @csrf

                    <fieldset class="panel order-form__menu">
                        <legend>1. Pilih menu</legend>
        ...
                        <fieldset class="panel">
                            <legend>2. Data pemesan</legend>

                            <div class="field">
                                <label for="customer_name">Nama</label>
                                <input type="text" id="customer_name" name="customer_name"
                                       autocomplete="name" maxlength="50" required
                                       aria-describedby="customer_name-error">
                                <p id="customer_name-error" class="field-error" hidden></p>
                            </div>
```

### D. Daftar Istilah pada Info Pengambilan
**File:** `resources/views/shop.blade.php` · **Baris:** 159–177

```blade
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
```

### E. Daftar Menu yang Dibuat JavaScript
**File:** `public/js/shop.js` · **Baris:** 188–200

Menu diambil dari server, lalu tiap kategori dibuat sebagai `section` berisi `h3` (nama kategori) dan `ul` (daftar menu). Kartu menu memakai template di `shop.blade.php` baris 228, dengan nama menu sebagai `h4`.

```js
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
```
