# Kopi Kita: Pemesanan Kopi Online

## 1. Deskripsi Project

**Kopi Kita** adalah aplikasi web untuk memesan kopi di beberapa outlet cafe yang memakai web kami. Pembeli memesan dari HP: memilih menu, ukuran cup, dan level gula, lalu mendapat **kode pesanan** untuk diambil di stand tanpa antre. Pembeli juga bisa mendaftar **member** dan mendapat diskon 20% setelah diverifikasi panitia. Panitia mengelola pesanan, menu, dan member, serta mencetak struk lewat halaman admin.

Masalah yang diselesaikan: pesanan lewat chat grup sering tercecer. Nama tidak lengkap, nomor HP salah ketik, ukuran dan level gula terlewat. Halaman ini mengecek isian **sebelum** pesanan terkirim, dan semua pesanan masuk ke satu daftar yang rapi.

Dibuat untuk tugas **WEB-02 (Membangun Antarmuka Web)** dan **WEB-03 (Membangun Interaksi Sisi Klien)**, Magang RPL SMKN 5 Surakarta 2026/2027.

## 2. Teknologi yang Digunakan

| Teknologi | Kegunaan |
|---|---|
| Laravel 13 (PHP 8.3) | Routing, validasi di server, penyimpanan data, halaman admin |
| Blade | Template halaman (struktur HTML) |
| HTML semantik | Struktur halaman sesuai makna konten |
| CSS (tanpa framework) | Tampilan & tata letak responsif, file terpisah di `public/css/` |
| JavaScript (tanpa library) | Interaksi halaman pembeli, validasi, komunikasi dengan server |
| MySQL | Database: menu, pesanan, member, akun admin |
| Laragon | Server lokal |

## 3. Fitur Aplikasi

**Halaman pembeli**
- Daftar menu bergambar yang diambil dari server tanpa memuat ulang halaman
- Pilihan ukuran cup (Small / Medium / Large) dan level gula (Less / Normal / Extra) per item
- Keranjang dan total harga yang berubah langsung
- Validasi isian (nama, nomor WhatsApp, jam ambil) dengan pesan yang jelas sebelum data dikirim
- Kode pesanan + cek status yang diperbarui otomatis
- Tampilan saat data sedang dimuat, kosong, dan gagal dimuat
- Tata letak menyesuaikan layar HP dan laptop
- Menu navigasi hamburger di layar HP
- Pendaftaran member (nama dan nomor WhatsApp), satu nomor hanya bisa daftar sekali
- Diskon member 20% otomatis saat memesan dengan nomor member yang sudah diterima; dihitung di server

**Halaman admin** (wajib login)
- Daftar pesanan per status: Pesanan masuk → Sedang dibuat → Siap diambil → Sudah diambil
- Cetak struk untuk printer kasir 58 / 80 mm
- Kelola menu: gambar, harga per ukuran cup, tandai habis
- Upload banner halaman pembeli
- Verifikasi member: menunggu, diterima, atau ditolak
- Hapus data pesanan yang sudah selesai
- Hapus data member (satu per satu atau semua)

## 4. Yang Saya Bangun / Amati

Project ini adalah web pemesanan kopi yang berawal dari beberapa orang yang merasa lelah jika harus mengantri untuk memesan kopi. Halamannya ada halaman pembeli, daftar member, dan admin. Kode utamanya dibuat dengan bantuan AI. Peran saya: saya menentukan tema dan fitur yang akan di buat oleh ai, saya menguji dengan cara f12 di bagian network maupun console agar terhindar dari error web ataupun code website dari ai yang terlalu lama dibuka atau masalah di network, dan menemukan masalah di bagian responsif css yaitu navbar yang tidak mau berubah menjadi hamburger yang kemudian diperbaiki. Dari mengamati kodenya, saya paham bahwa website ini hanya untuk customer (pembeli) untuk memesan bukan untuk mencatat pengeluaran cafe dan saya jadi lebih memahami css untuk website 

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

## 5. Bukti Implementasi HTML Semantik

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

## 6. Riwayat Proses Pengerjaan

| Tanggal | Proses |
|---|---|
| 3 Des 2026 | Membandingkan beberapa pilihan tema, lalu memilih **pemesanan kopi dengan menu** |
| 3 Des 2026 | Memilih Laravel 13 lewat Laragon supaya satu project bisa dipakai untuk WEB-02 dan WEB-03 |
| 3 Des 2026 | Memasang project, menjalankan migration dan seeder |
| 3 Des 2026 | **Error:** `View [shop] not found`. Penyebabnya `shop.blade.php` ada di `resources/`, bukan di `resources/views/`. Diselesaikan dengan memindahkan file ke `resources/views/` |
| 3 Des 2026 | Menambah fitur: gambar menu, banner, ukuran cup dengan harga per menu, level gula, cetak struk |
| 4 Des 2026 | **Error:** pesanan ditolak server (status 422) padahal jam ambil 10.50 sudah benar. Dianalisis lewat DevTools → Network → Response: `pickup_time` ditolak aturan rentang jam. Diselesaikan dengan mengganti aturan validasi jam di `ShopController.php` |
| 4 Des 2026 | Upload ke GitHub dan menyusun dokumentasi |
| Des 2026 | **Error:** koneksi MySQL gagal (`mysql_native_password is not loaded`) karena `DB_USERNAME` di `.env` diisi nama user yang tidak ada. Diselesaikan dengan memakai user `root` di Laragon |
| 22 Des 2026 | Menambah pendaftaran member, verifikasi oleh admin, dan diskon member |
| 22 Des 2026 | Menambah menu hamburger untuk layar HP |
| 22 Des 2026 | Menambah tombol hapus data member |

Riwayat lengkap ada di tab **Commits** repositori ini.

## 7. Kontribusi Saya

Di pembuatan Web kali ini saya menggunakan AI dari claude untuk membantu saya jadi saya memastikan pekerjaan berjalan dengan benar dan memeriksa melalui f12 tentang output, network, dan element. lalu saya cek apakah web sudah responsif dan mencari beberapa aset untuk gambar yang ada di web dan mencoba memperbaiki beberapa sistem yang error karna data dari ai tersebut kurang lengkap

## 8. Penggunaan AI

saya meminta ai membuat halaman dan sistem karna untuk pondasi saya perlu bantuan ai agar tidak terlalu lama lalu saya coba memperbaiki beberapa sistem karna kemarin kalo full dari ai saya menemukan beberapa error dari sistem

## 9. Bukti Visual Project

> Screenshot diambil dari aplikasi yang berjalan, memakai data contoh (bukan data pembeli asli).

### A. Halaman Pembeli: Laptop dan HP

<table>
  <tr>
    <td width="68%"><img src="docs/bukti/01-pembeli-laptop.png" alt="Halaman pembeli di laptop"></td>
    <td width="32%"><img src="docs/bukti/02-pembeli-hp.png" alt="Halaman pembeli di HP"></td>
  </tr>
  <tr>
    <td align="center"><b>Gambar 1.</b> Tampilan laptop: menu di kiri, keranjang dan data pemesan di kanan</td>
    <td align="center"><b>Gambar 2.</b> Tampilan HP: satu kolom, menu 2 kolom</td>
  </tr>
</table>

### B. Struktur Halaman

<table>
  <tr>
    <td width="50%"><img src="docs/bukti/03-struktur-heading.png" alt="Struktur heading halaman"></td>
    <td width="50%"><img src="docs/bukti/04-accessibility-tree.png" alt="Pohon aksesibilitas di DevTools"></td>
  </tr>
  <tr>
    <td align="center"><b>Gambar 3.</b> Hierarki heading h1 → h2 → h3 → h4</td>
    <td align="center"><b>Gambar 4.</b> Tab Accessibility DevTools: banner, navigation, main, contentinfo</td>
  </tr>
</table>

### C. Formulir dan Validasi

<table>
  <tr>
    <td width="33%"><img src="docs/bukti/05-pilih-cup-gula.png" alt="Jendela pilihan ukuran cup dan gula"></td>
    <td width="33%"><img src="docs/bukti/06-validasi-salah.png" alt="Pesan validasi saat isian salah"></td>
    <td width="33%"><img src="docs/bukti/07-pesanan-terkirim.png" alt="Kode pesanan setelah berhasil"></td>
  </tr>
  <tr>
    <td align="center"><b>Gambar 5.</b> Pilihan ukuran cup dan level gula</td>
    <td align="center"><b>Gambar 6.</b> Pesan validasi saat isian salah</td>
    <td align="center"><b>Gambar 7.</b> Pesanan terkirim dan kode pesanan</td>
  </tr>
</table>

<p align="center">
  <img src="docs/bukti/08-network-tidak-terkirim.png" alt="Tab Network saat isian salah" width="80%"><br>
  <b>Gambar 8.</b> Tab Network: saat isian salah, tidak ada request ke <code>/api/pesanan</code>
</p>

### D. Halaman Admin

<table>
  <tr>
    <td width="40%"><img src="docs/bukti/13-admin-pesanan.png" alt="Dashboard pesanan admin"></td>
    <td width="40%"><img src="docs/bukti/14-admin-menu.png" alt="Kelola menu admin"></td>
    <td width="20%"><img src="docs/bukti/15-struk.png" alt="Struk pesanan"></td>
  </tr>
  <tr>
    <td align="center"><b>Gambar 9.</b> Daftar pesanan dan ubah status</td>
    <td align="center"><b>Gambar 10.</b> Kelola menu, gambar, harga per ukuran</td>
    <td align="center"><b>Gambar 11.</b> Struk siap cetak</td>
  </tr>
</table>

## 10. Privasi Data

- Data yang dikumpulkan dari pembeli dan member hanya nama dan nomor WhatsApp (ditambah isi pesanan), tanpa NIK atau alamat.
- Data pesanan dan member hanya bisa dibuka panitia lewat halaman admin yang wajib login.
- Pembeli yang mengecek status hanya melihat isi pesanan, tanpa nomor HP.
- Cek diskon hanya menjawab apakah nomor tersebut member aktif, tanpa menampilkan nama.
- File `.env` dan data database tidak ikut di-upload ke repositori.
- Setelah acara, data dihapus lewat tombol **Hapus pesanan selesai** (pesanan) dan **Hapus semua member** (member) di admin.

## 11. Cara Menjalankan

```
git clone https://github.com/Farrel-df45/kopi-order.git
cd kopi-order
composer install
copy .env.example .env
php artisan key:generate
```

Buat database MySQL bernama `kopi-order`, lalu ubah bagian database di `.env` (sesuaikan user dan password dengan MySQL di komputermu):

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=kopi-order
DB_USERNAME=root
DB_PASSWORD=
```

Tambahkan di bagian bawah `.env`, lalu ganti passwordnya:

```
Email: admin@kopikita.test
Password: DemoKopi2026
```

```
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

- Halaman pembeli: http://127.0.0.1:8000](https://kopi-order.fallenlab.my.id/
- Halaman admin: https://kopi-order.fallenlab.my.id/admin

## 12. Kesimpulan

Kemudahan dan kepraktisan sering berawal dari sebuah kesulitan, yang kemudian dicarikan solusinya. Web Kopi Kita adalah salah satu contohnya. Berawal dari rasa lelah karena harus mengantre, kini pembeli cukup memesan lewat web, memantau status pesanannya, lalu mengambil kopi di stand barista saat sudah siap.

[Farrel Brilliant Nugroho] · [XII RPL C] · SMKN 5 Surakarta
