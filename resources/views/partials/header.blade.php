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
