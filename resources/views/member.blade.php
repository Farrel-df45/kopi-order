<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Daftar Member | Kopi Kita</title>
    <script src="{{ asset('js/nav.js') }}?v={{ filemtime(public_path('js/nav.js')) }}" defer></script>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <script src="{{ asset('js/member.js') }}" defer></script>
</head>
<body>
    <a class="skip-link" href="#konten">Lewati ke konten utama</a>

    @include('partials.header')

    <main id="konten" class="section">
        <div class="container container--narrow">
            <h1>Daftar Member</h1>
            <p>Isi nama dan nomor WhatsApp. Pendaftaranmu dicek dulu oleh panitia sebelum diterima.</p>

            <div class="panel member-benefit">
                <h2>Keuntungan member</h2>
                <p>Potongan diskon maksimal {{ \App\Models\Member::DISCOUNT_PERCENT }}% untuk setiap pesanan. Berlaku setelah pendaftaranmu diterima panitia: cukup pesan pakai nomor WhatsApp yang sama.</p>
            </div>

            <form id="member-form" class="panel" action="{{ route('member.store') }}" method="post" novalidate>
                @csrf

                <div class="field">
                    <label for="name">Nama</label>
                    <input type="text" id="name" name="name" autocomplete="name" maxlength="50" required
                           aria-describedby="name-error">
                    <p id="name-error" class="field-error" hidden></p>
                </div>

                <div class="field">
                    <label for="phone">Nomor WhatsApp</label>
                    <input type="tel" id="phone" name="phone" inputmode="tel" autocomplete="tel"
                           maxlength="16" placeholder="081234567890" required
                           aria-describedby="phone-hint phone-error">
                    <p id="phone-hint" class="field-hint">Dipakai panitia untuk mengabari hasil verifikasi.</p>
                    <p id="phone-error" class="field-error" hidden></p>
                </div>

                <button type="submit" id="member-btn" class="btn btn--primary btn--block">Daftar</button>
                <p id="member-message" class="form-message" role="alert" hidden></p>
            </form>

            <section id="member-success" class="panel success" aria-labelledby="judul-sukses" tabindex="-1" hidden>
                <h2 id="judul-sukses">Pendaftaran terkirim!</h2>
                <p id="member-success-text"></p>
                <a href="{{ route('shop') }}" class="btn btn--primary">Ke halaman pesan</a>
            </section>
        </div>
    </main>

    <footer class="site-footer">
        <div class="container">
            <p>Data member hanya dilihat panitia dan dihapus setelah acara.</p>
        </div>
    </footer>
</body>
</html>