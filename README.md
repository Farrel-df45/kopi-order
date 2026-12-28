# Kopi Kita: Pemesanan Kopi Online

## 1. Deskripsi Project

**Kopi Kita** adalah aplikasi web untuk memesan kopi di beberapa outlet cafe yang memakai web kami. Pembeli memesan dari HP: memilih menu, ukuran cup, dan level gula, lalu mendapat **kode pesanan** untuk diambil di stand tanpa antre. Pembeli juga bisa mendaftar **member** dan mendapat diskon 20% setelah diverifikasi panitia. Panitia mengelola pesanan, menu, dan member, serta mencetak struk lewat halaman admin.

Masalah yang diselesaikan: pesanan lewat chat grup sering tercecer. Nama tidak lengkap, nomor HP salah ketik, ukuran dan level gula terlewat. Halaman ini mengecek isian **sebelum** pesanan terkirim, dan semua pesanan masuk ke satu daftar yang rapi.

Dibuat untuk tugas **WEB-02 (Membangun Antarmuka Web)** dan **WEB-03 (Membangun Interaksi Sisi Klien)**, Magang RPL SMKN 5 Surakarta 2026/2027.

## 2. Link dan Akun Demo

| Tautan | Alamat |
|---|---|
| Demo live | https://kopi-order.fallenlab.my.id/ |
| Halaman admin | https://kopi-order.fallenlab.my.id/admin |
| Video tutorial | https://youtu.be/KgACtH4pK98?si=U6lCVVtOrClzd4D4 |
| Portfolio Edusoft | https://buktikarya.id/contributors/farrel-brilliant-nugroho |

**Akun demo admin** (hanya untuk penilaian, hosting hanya berisi data contoh):

```
Email    : admin@kopikita.test
Password : DemoKopi2026
```

## 3. Cara Menjalankan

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
ADMIN_EMAIL=admin@kopikita.test
ADMIN_PASSWORD=DemoKopi2026
```

```
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

- Halaman pembeli: http://127.0.0.1:8000
- Halaman admin: http://127.0.0.1:8000/admin/login

## 4. Teknologi yang Digunakan

| Teknologi | Kegunaan |
|---|---|
| Laravel 13 (PHP 8.3) | Routing, validasi di server, penyimpanan data, halaman admin |
| Blade | Template halaman (struktur HTML) |
| HTML semantik | Struktur halaman sesuai makna konten |
| CSS (tanpa framework) | Tampilan & tata letak responsif, file terpisah di `public/css/` |
| JavaScript (tanpa library) | Interaksi halaman pembeli, validasi, komunikasi dengan server |
| MySQL | Database: menu, pesanan, member, akun admin |
| Laragon | Server lokal |

Tampilan memakai CSS biasa di `public/css/`, tanpa framework. Tailwind CSS dan Vite di `package.json` adalah bawaan instalasi Laravel dan **tidak dipakai** oleh halaman aplikasi ini, jadi tidak perlu `npm install`.

## 5. Fitur Aplikasi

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

## 6. Yang Saya Bangun / Amati

Project ini adalah web pemesanan kopi yang berawal dari beberapa orang yang merasa lelah jika harus mengantri untuk memesan kopi. Halamannya ada halaman pembeli, daftar member, dan admin. Kode utamanya dibuat dengan bantuan AI. Peran saya: saya menentukan tema dan fitur yang akan di buat oleh ai, saya menguji dengan cara f12 di bagian network maupun console agar terhindar dari error web ataupun code website dari ai yang terlalu lama dibuka atau masalah di network, dan menemukan masalah di bagian responsif css yaitu navbar yang tidak mau berubah menjadi hamburger yang kemudian diperbaiki. Dari mengamati kodenya, saya paham bahwa website ini hanya untuk customer (pembeli) untuk memesan bukan untuk mencatat pengeluaran cafe dan saya jadi lebih memahami css untuk website

## 7. Bukti Implementasi HTML Semantik

Daftar elemen semantik, nomor baris, dan potongan kode ada di [docs/BUKTI-HTML.md](docs/BUKTI-HTML.md).

## 8. Riwayat Proses Pengerjaan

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

## 9. Kontribusi Saya

Di pembuatan Web kali ini saya menggunakan AI dari claude untuk membantu saya jadi saya memastikan pekerjaan berjalan dengan benar dan memeriksa melalui f12 tentang output, network, dan element. lalu saya cek apakah web sudah responsif dan mencari beberapa aset untuk gambar yang ada di web dan mencoba memperbaiki beberapa sistem yang error karna data dari ai tersebut kurang lengkap

## 10. Penggunaan AI

saya meminta ai membuat halaman dan sistem karna untuk pondasi saya perlu bantuan ai agar tidak terlalu lama lalu saya coba memperbaiki beberapa sistem karna kemarin kalo full dari ai saya menemukan beberapa error dari sistem

## 11. Bukti Visual Project

> Screenshot memakai data contoh (bukan data pembeli asli). Gambar 1, 2, 5–7, 9–11, dan foto member/menu HP dibuat dengan bantuan AI dari server simulasi yang memakai tampilan project ini.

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

### E. Member dan Menu HP

<table>
  <tr>
    <td width="40%"><img src="docs/bukti/16-daftar-member.png" alt="Halaman daftar member"></td>
    <td width="40%"><img src="docs/bukti/17-admin-member.png" alt="Verifikasi member di admin"></td>
    <td width="20%"><img src="docs/bukti/18-menu-hamburger-hp.png" alt="Menu hamburger di HP"></td>
  </tr>
  <tr>
    <td align="center"><b>Gambar 12.</b> Daftar member</td>
    <td align="center"><b>Gambar 13.</b> Verifikasi member oleh admin</td>
    <td align="center"><b>Gambar 14.</b> Menu hamburger di HP</td>
  </tr>
</table>

## 12. Privasi Data

- Data yang dikumpulkan dari pembeli dan member hanya nama dan nomor WhatsApp (ditambah isi pesanan), tanpa NIK atau alamat.
- Data pesanan dan member hanya bisa dibuka panitia lewat halaman admin yang wajib login.
- Pembeli yang mengecek status hanya melihat isi pesanan, tanpa nomor HP.
- Cek diskon hanya menjawab apakah nomor tersebut member aktif, tanpa menampilkan nama.
- File `.env` dan data database tidak ikut di-upload ke repositori.
- Setelah acara, data dihapus lewat tombol **Hapus pesanan selesai** (pesanan) dan **Hapus semua member** (member) di admin.

<<<<<<< HEAD
## 13. Kesimpulan

Kemudahan dan kepraktisan sering berawal dari sebuah kesulitan, yang kemudian dicarikan solusinya. Web Kopi Kita adalah salah satu contohnya. Berawal dari rasa lelah karena harus mengantre, kini pembeli cukup memesan lewat web, memantau status pesanannya, lalu mengambil kopi di stand barista saat sudah siap.

Farrel Brilliant Nugroho · XII RPL C · SMKN 5 Surakarta
=======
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

- Halaman pembeli: https://kopi-order.fallenlab.my.id/
- Halaman admin: https://kopi-order.fallenlab.my.id/admin

## 12. Kesimpulan

Kemudahan dan kepraktisan sering berawal dari sebuah kesulitan, yang kemudian dicarikan solusinya. Web Kopi Kita adalah salah satu contohnya. Berawal dari rasa lelah karena harus mengantre, kini pembeli cukup memesan lewat web, memantau status pesanannya, lalu mengambil kopi di stand barista saat sudah siap.

[Farrel Brilliant Nugroho] · [XII RPL C] · SMKN 5 Surakarta
>>>>>>> e7e2a33c0c7e597e8eca0c7038ffe807aabf7f52
