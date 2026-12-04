# Kopi Kita: Pemesanan Kopi Online

## 1. Deskripsi Project

**Kopi Kita** adalah aplikasi web untuk memesan kopi di [nama kegiatan, misalnya: bazar kelas XII RPL]. Pembeli memesan dari HP: memilih menu, ukuran cup, dan level gula, lalu mendapat **kode pesanan** untuk diambil di stand tanpa antre. Panitia mengelola pesanan, menu, dan mencetak struk lewat halaman admin.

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
| SQLite | Database bawaan Laravel |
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

**Halaman admin** (wajib login)
- Daftar pesanan per status: Pesanan masuk → Sedang dibuat → Siap diambil → Sudah diambil
- Cetak struk untuk printer kasir 58 / 80 mm
- Kelola menu: gambar, harga per ukuran cup, tandai habis
- Upload banner halaman pembeli
- Hapus data pesanan yang sudah selesai

## 4. Yang Saya Bangun / Amati

[Tulis dengan kata-katamu sendiri: halaman apa yang kamu bangun, untuk siapa, dan bagian-bagiannya apa saja. Tabel di bawah bisa dipakai sebagai bahan.]

Elemen HTML semantik yang dipakai di halaman pembeli (`resources/views/shop.blade.php`):

| Elemen | Baris | Fungsi |
|---|---|---|
| `header` | 15–26 | Bagian kepala halaman: nama toko dan navigasi |
| `nav` | 18–24 | Navigasi ke bagian Pesan, Cek Status, dan Info |
| `ul` / `li` | 19–23, 64 | Daftar tautan navigasi dan daftar isi keranjang |
| `main` | 28–173 | Konten utama halaman |
| `section` + `aria-labelledby` | 29, 41, 62, 115, 128, 154 | Mengelompokkan konten per topik, diberi nama dari heading-nya |
| `h1` | 35 | Judul utama halaman (hanya satu) |
| `h2` | 43, 130, 156 | Judul bagian: Pesan Sekarang, Cek Status Pesanan, Info Pengambilan |
| `h3` | 63, 116 | Sub-bagian: Pesananmu, Pesanan terkirim |
| `h4` | 230 | Nama tiap menu (di dalam kategori `h3` yang dibuat `shop.js`) |
| `form` | 45, 132 | Formulir pesanan dan formulir cek status |
| `fieldset` + `legend` | 48–49, 71–72 | Kelompok isian "1. Pilih menu" dan "2. Data pemesan" |
| `label` | 75, 83, 92, 101 | Label untuk tiap isian formulir |
| `output` | 67 | Hasil hitungan total harga |
| `dl` / `dt` / `dd` | 157–170 | Pasangan istilah–keterangan di Info Pengambilan |
| `footer` | 175–179 | Bagian penutup halaman |
| `dialog` | 182 | Jendela pilihan ukuran cup dan level gula |

Hierarki heading: `h1` → `h2` → `h3` → `h4`, tanpa level yang dilompati.

## 5. Bukti Implementasi HTML Semantik

### A. Kepala Halaman dan Navigasi
**File:** `resources/views/shop.blade.php` · **Baris:** 15–26

```html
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
```

`header` menandai bagian kepala halaman. `nav` menandai area navigasi, dan isinya berupa daftar tautan (`ul` / `li`).

### B. Konten Utama dan Judul Halaman
**File:** `resources/views/shop.blade.php` · **Baris:** 28–43

```html
<main id="konten">
    <section class="hero" aria-labelledby="judul-utama">
        <div class="container hero__content">
            <h1 id="judul-utama">Pesan kopi dari HP, ambil tanpa antre.</h1>
            ...
        </div>
    </section>

    <section id="pesan" class="section" aria-labelledby="judul-pesan">
        <div class="container">
            <h2 id="judul-pesan">Pesan Sekarang</h2>
```

`main` membungkus seluruh konten utama. Tiap `section` diberi nama lewat `aria-labelledby` yang menunjuk ke heading-nya sendiri.

### C. Formulir dengan Kelompok Isian
**File:** `resources/views/shop.blade.php` · **Baris:** 45–49 dan 71–80

```html
<form id="order-form" class="order-form" action="{{ route('shop.store') }}" method="post" novalidate>
    <fieldset class="panel order-form__menu">
        <legend>1. Pilih menu</legend>
        ...
    </fieldset>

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
**File:** `resources/views/shop.blade.php` · **Baris:** 154–172

```html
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
            ...
        </dl>
    </div>
</section>
```

### E. Daftar Menu yang Dibuat JavaScript
**File:** `public/js/shop.js` · **Baris:** 187–199

Menu diambil dari server, lalu tiap kategori dibuat sebagai `section` berisi `h3` (nama kategori) dan `ul` (daftar menu). Kartu menu memakai template di `shop.blade.php` baris 223, dengan nama menu sebagai `h4`.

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

Riwayat lengkap ada di tab **Commits** repositori ini.

## 7. Kontribusi Saya

[Tulis sendiri dengan jujur: bagian apa yang kamu tentukan, kerjakan, uji, dan perbaiki sendiri. Contoh hal yang bisa disebut kalau memang kamu lakukan: memilih tema dan fitur, memasang dan menjalankan project, menemukan dan memperbaiki error, menguji di HP dan laptop, mengganti isi menu sesuai kegiatan, uji coba dengan teman.]

## 8. Satu Keputusan Teknis

Struktur: [Tulis sendiri dalam 2–4 kalimat. Pilih SATU elemen dari tabel di bagian 4, misalnya `fieldset` + `legend`, `nav`, atau `dl`. Jelaskan: (1) elemen apa yang dipilih, (2) kenapa cocok dengan isi kontennya, (3) kenapa lebih tepat daripada `div`, (4) bagaimana kamu mengeceknya.]

## 9. Penggunaan AI

[Tulis sendiri dengan jujur: bagian mana yang dibuat dengan bantuan AI (Claude), untuk apa AI dipakai, dan apa yang kamu putuskan, kerjakan, serta periksa sendiri.]

## 10. Bukti Visual Project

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

### D. Komunikasi dengan Server (WEB-03)

<table>
  <tr>
    <td width="33%"><img src="docs/bukti/09-keadaan-memuat.png" alt="Keadaan memuat"></td>
    <td width="33%"><img src="docs/bukti/10-keadaan-kosong.png" alt="Keadaan kosong"></td>
    <td width="33%"><img src="docs/bukti/11-keadaan-galat.png" alt="Keadaan galat"></td>
  </tr>
  <tr>
    <td align="center"><b>Gambar 9.</b> Memuat (Network: Slow 3G)</td>
    <td align="center"><b>Gambar 10.</b> Kosong (semua menu ditandai habis)</td>
    <td align="center"><b>Gambar 11.</b> Galat (Network: Offline)</td>
  </tr>
</table>

<p align="center">
  <img src="docs/bukti/12-status-otomatis.png" alt="Status pesanan berubah otomatis" width="60%"><br>
  <b>Gambar 12.</b> Status pesanan berubah sendiri setelah admin mengubahnya
</p>

### E. Halaman Admin

<table>
  <tr>
    <td width="40%"><img src="docs/bukti/13-admin-pesanan.png" alt="Dashboard pesanan admin"></td>
    <td width="40%"><img src="docs/bukti/14-admin-menu.png" alt="Kelola menu admin"></td>
    <td width="20%"><img src="docs/bukti/15-struk.png" alt="Struk pesanan"></td>
  </tr>
  <tr>
    <td align="center"><b>Gambar 13.</b> Daftar pesanan dan ubah status</td>
    <td align="center"><b>Gambar 14.</b> Kelola menu, gambar, harga per ukuran</td>
    <td align="center"><b>Gambar 15.</b> Struk siap cetak</td>
  </tr>
</table>

### F. Riwayat Commit

<p align="center">
  <img src="docs/bukti/16-riwayat-commit.png" alt="Riwayat commit di GitHub" width="80%"><br>
  <b>Gambar 16.</b> Riwayat commit di GitHub
</p>

## 11. Privasi Data

- Data yang dikumpulkan hanya nama dan nomor WhatsApp, tanpa NIK atau alamat.
- Data pesanan hanya bisa dibuka panitia lewat halaman admin yang wajib login.
- Pembeli yang mengecek status hanya melihat isi pesanan, tanpa nomor HP.
- Database (`database.sqlite`) dan `.env` tidak ikut di-upload ke repositori.
- Setelah acara, data dihapus lewat tombol **Hapus pesanan selesai** di admin.

## 12. Cara Menjalankan

```
git clone https://github.com/[username]/kopi-order.git
cd kopi-order
composer install
copy .env.example .env
php artisan key:generate
```

Tambahkan di bagian bawah `.env`, lalu ganti passwordnya:

```
ADMIN_EMAIL=admin@kopikita.test
ADMIN_PASSWORD=ganti-password-ini
```

```
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

- Halaman pembeli: http://127.0.0.1:8000
- Halaman admin: http://127.0.0.1:8000/admin/login

## 13. Kesimpulan

[Tulis sendiri: apa yang kamu pelajari dari project ini, dan kalau sudah diuji ke pengguna atau teman, berapa orang dan apa masukan mereka.]

---

[Nama Kamu] · [Kelas] · SMKN 5 Surakarta
