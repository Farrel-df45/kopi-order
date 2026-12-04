# Kopi Kita: panduan pasang & bukti WEB-02 / WEB-03

## 1. Pasang

Di Terminal Laragon (pastikan `php -v` sudah 8.3 ke atas):

```
cd C:\laragon\www
composer create-project laravel/laravel kopi-order "^13.0"
cd kopi-order
```

Extract isi zip ini ke folder `kopi-order`, lalu pilih **Replace/Timpa**.
Yang ditimpa cuma 2 file bawaan: `routes/web.php` dan `database/seeders/DatabaseSeeder.php`. Sisanya file baru.

Tambahkan 2 baris ini di paling bawah `.env` (ganti passwordnya):

```
ADMIN_EMAIL=admin@kopikita.test
ADMIN_PASSWORD=ganti-password-ini
```

Lalu jalankan:

```
php artisan migrate --seed
```

`migrate` hanya **menambah** tabel baru (menus, orders, order_items), tidak menghapus apa pun.
`--seed` membuat akun admin + 7 menu contoh. Aman diulang.

Restart Laragon (Stop → Start All), lalu buka:
- Pembeli: http://kopi-order.test
- Admin: http://kopi-order.test/admin/login

> Database bawaan Laravel 13 = SQLite (`database/database.sqlite`), jadi tidak perlu bikin database di MySQL.
> Kalau muncul error "could not find driver", aktifkan `pdo_sqlite` di Laragon: Menu → PHP → Extensions → pdo_sqlite.
> Kalau mau pakai MySQL: bikin database `kopi_order` di HeidiSQL, ubah di `.env`:
> `DB_CONNECTION=mysql`, `DB_DATABASE=kopi_order`, `DB_USERNAME=root`, `DB_PASSWORD=` lalu ulangi `php artisan migrate --seed`.

Riwayat proses (dibutuhkan di semua bukti):

```
git init
git add .
git commit -m "Kerangka aplikasi pemesanan Kopi Kita"
```

Sebaiknya commit tiap kali selesai satu bagian, jangan cuma sekali di akhir.

## 1b. Update: gambar menu, banner, ukuran cup, gula, struk

Kalau project sudah terpasang sebelumnya, cukup:

1. Extract zip ini ke folder `kopi-order` → **Replace/Timpa** semua.
2. Jalankan di terminal:

```
php artisan migrate
php artisan storage:link
php artisan db:seed
```

- `migrate` hanya menjalankan migration baru `2026_12_03_000003_...`: **menambah** kolom gambar & harga ukuran di `menus`, kolom ukuran & gula di `order_items`, dan tabel `settings`. Data pesanan & menu yang lama tetap aman.
- `storage:link` membuat jalan pintas `public/storage` → `storage/app/public` supaya gambar yang diupload admin bisa tampil. Cukup sekali.
- `db:seed` mengisi tambahan harga Medium/Large untuk menu contoh yang belum punya. Menu yang sudah kamu ubah di admin tidak ditimpa. Boleh dilewati kalau mau isi sendiri di admin.

Lalu di admin:
- **Menu → Edit**: upload gambar, isi harga Small + tambahan Medium & Large.
- **Tampilan**: upload gambar banner untuk bagian atas halaman pembeli.
- **Pesanan → Cetak struk**: buka struk siap print.

## 2. Daftar file

| File | Isi |
|---|---|
| `routes/web.php` | Semua route (pembeli, API JSON, admin) |
| `app/Models/Menu.php`, `Order.php`, `OrderItem.php`, `Setting.php` | Model, daftar status, ukuran cup, level gula, pengaturan banner |
| `app/Http/Controllers/ShopController.php` | Halaman pembeli, API menu, simpan pesanan (validasi server), cek status |
| `app/Http/Controllers/Admin/*.php` | Login, pesanan + struk, menu + gambar + harga ukuran, banner |
| `database/migrations/2026_12_03_*` | Tabel menus, orders, order_items + kolom tambahan & settings |
| `resources/views/shop.blade.php` | Halaman pembeli (markup semantik, formulir, jendela pilihan cup & gula) |
| `resources/views/admin/*` | Tampilan admin, termasuk `settings` (banner) dan `receipt` (struk) |
| `public/css/app.css` | Stylesheet pembeli (responsif, mobile-first) |
| `public/css/admin.css` | Stylesheet admin |
| `public/css/receipt.css` | Stylesheet struk (ukuran kertas kasir 58/80 mm) |
| `public/js/shop.js` | Semua interaksi pembeli (WEB-03) |

## 3. Di mana buktinya (buat diisi di formulir bukti)

Penjelasan "Satu keputusan teknis" **tulis sendiri** pakai kata-katamu, ini cuma penunjuk lokasinya.

### WEB-02
- **C1 Struktur**: `shop.blade.php`: `<header>`, `<nav>`, `<main>`, `<section aria-labelledby>`, `<fieldset>/<legend>`, `<dl>` di Info, `<footer>`. Heading h1 → h2 → h3 → h4. Ide untuk dijelaskan: kenapa `<fieldset>` + `<legend>` lebih tepat daripada `<div>` untuk kelompok isian.
- **C2 Stylesheet terpisah**: `public/css/app.css` (tidak ada `style=""` di HTML).
- **C3 Responsif**:
  - `.menu-grid` di `app.css` pakai `repeat(auto-fill, minmax(...))`, jadi jumlah kolom kartu menu menyesuaikan lebar layar sendiri (2 kolom di HP, 3 di laptop).
  - `.menu-card__media` (`aspect-ratio: 4 / 3`) + `object-fit: cover` bikin gambar ukuran apa pun terpotong rapi tanpa gepeng.
  - `@media (min-width: 960px)` membuat formulir jadi 2 kolom.
  - Cek pakai DevTools → Toggle device toolbar (Ctrl+Shift+M).
- **C4 Formulir**: `shop.blade.php` bagian "2. Data pemesan": `type="tel"`, `type="time"` + `min/max`, `autocomplete`, `<label for>`, `aria-describedby` ke pesan galat.

### WEB-03
- **C1 Interaksi**: di `shop.js`:
  - Klik **Pilih** → `openOptions()` membuka jendela pilihan. Ganti ukuran atau jumlah → `updateDialogSubtotal()`.
  - Klik **Tambah** → `addToCart()` + `renderCart()`: keranjang & total berubah tanpa reload.
  - Keadaan disimpan di array `cart`. Menu + ukuran + gula yang sama digabung jadi satu baris.
- **C2 Validasi JS**: `shop.js` objek `validators`, khususnya aturan jam ambil minimal 10 menit dari sekarang (tidak bisa pakai atribut HTML saja). Validasi ulang di server: `ShopController::store()`. Di video buka tab **Network**: saat isian salah tidak ada request `pesanan`.
- **C3 Async**: `shop.js` fungsi `request()`, `loadMenu()` (GET menu), submit form (POST pesanan), `fetchStatus()` + `startPolling()` (status diperbarui tiap 15 detik).
- **C4 Keadaan**: `showMenuState()` dan `showStatusState()` di `shop.js`.
  - Memuat: DevTools → Network → throttling **Slow 3G**, lalu reload.
  - Kosong: di admin, ubah semua menu jadi **Habis**, lalu reload halaman pembeli. Atau cek kode yang tidak ada, misal `KKZZZZ`.
  - Galat: DevTools → Network → **Offline**, lalu klik "Coba lagi" atau reload.

## 4. Urutan video (2–3 menit)

1. Masalah: pendaftaran lewat chat itu berantakan
2. Struktur halaman (buka file Blade)
3. Isi salah → pesan galat muncul, tab Network kosong → isi benar → terkirim
4. Kode pesanan muncul → admin ubah status jadi "Siap diambil" → halaman pembeli ikut berubah sendiri
5. Memuat (Slow 3G) · kosong (menu habis) · galat (Offline)
6. Tampilan HP vs laptop

Pakai data contoh di video, jangan data pembeli asli.

## 5. Privasi

Data cuma nama + nomor WA. Halaman admin wajib login.
Setelah acara, klik **Hapus pesanan selesai** di dashboard admin.
