<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Masuk Admin | Kopi Kita</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body class="admin admin--login">
    <main class="login-wrap">
        <section class="panel login-card" aria-labelledby="judul-login">
            <p class="brand brand--dark">Kopi Kita</p>
            <h1 id="judul-login">Masuk Admin</h1>

            <form action="{{ route('login.attempt') }}" method="post">
                @csrf

                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                           autocomplete="username" required autofocus
                           @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                    @error('email')
                        <p id="email-error" class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password"
                           autocomplete="current-password" required
                           @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                    @error('password')
                        <p id="password-error" class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field field--check">
                    <input type="checkbox" id="remember" name="remember" value="1">
                    <label for="remember">Ingat saya</label>
                </div>

                <button type="submit" class="btn btn--primary btn--block">Masuk</button>
            </form>

            <p class="login-back"><a href="{{ route('shop') }}">← Kembali ke halaman pemesanan</a></p>
        </section>
    </main>
</body>
</html>
