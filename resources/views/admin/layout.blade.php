    <!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Admin') | Kopi Kita</title>
    <script src="{{ asset('js/nav.js') }}?v={{ filemtime(public_path('js/nav.js')) }}" defer></script>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
</head>
<body class="admin">
    <a class="skip-link" href="#konten">Lewati ke konten utama</a>

    <header class="site-header">
        <div class="container site-header__inner">
            <p class="brand"><a href="{{ route('dashboard') }}">Kopi Kita <span class="brand__tag">Admin</span></a></p>
            <button type="button" class="nav-toggle" aria-expanded="false" aria-controls="site-nav">
                <span class="visually-hidden">Menu navigasi admin</span>
                <span class="nav-toggle__bars" aria-hidden="true"></span>
            </button>

            <nav id="site-nav" class="site-nav" aria-label="Navigasi admin">
                <ul class="nav-list">
                    <li>
                        <a href="{{ route('dashboard') }}"
                           @if (request()->routeIs('dashboard')) aria-current="page" @endif>Pesanan</a>
                    </li>
                    <li>
                        <a href="{{ route('admin.menus.index') }}"
                           @if (request()->routeIs('admin.menus.*')) aria-current="page" @endif>Menu</a>
                    </li>
                    <li>
                        <a href="{{ route('admin.members.index') }}"
                           @if (request()->routeIs('admin.members.*')) aria-current="page" @endif>Member</a>
                    </li>
                    <li>
                        <a href="{{ route('admin.settings.edit') }}"
                           @if (request()->routeIs('admin.settings.*')) aria-current="page" @endif>Tampilan</a>
                    </li>
                    <li>
                        <form action="{{ route('admin.logout') }}" method="post">
                            @csrf
                            <button type="submit" class="nav-button">Keluar</button>
                        </form>
                    </li>
                </ul>
            </nav>
        </div>
    </header>

    <main id="konten" class="section">
        <div class="container">
            @if (session('success'))
                <p class="flash flash--ok" role="status">{{ session('success') }}</p>
            @endif

            @if ($errors->any())
                <div class="flash flash--error" role="alert">
                    <p>Ada yang perlu diperbaiki:</p>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </div>
    </main>
</body>
</html>
