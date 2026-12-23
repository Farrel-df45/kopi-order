@extends('admin.layout')

@section('title', 'Pesanan')

@section('content')
    <div class="page-head">
        <h1>Pesanan</h1>
        <a href="{{ request()->fullUrl() }}" class="btn btn--ghost">Segarkan</a>
    </div>

    {{-- Ringkasan angka --}}
    <section aria-labelledby="judul-ringkasan-admin">
        <h2 id="judul-ringkasan-admin" class="visually-hidden">Ringkasan hari ini</h2>
        <ul class="stats">
            <li class="stat">
                <span class="stat__label">Perlu dibuat</span>
                <strong class="stat__value">{{ ($counts['baru'] ?? 0) + ($counts['diproses'] ?? 0) }}</strong>
            </li>
            <li class="stat">
                <span class="stat__label">Siap diambil</span>
                <strong class="stat__value">{{ $counts['siap'] ?? 0 }}</strong>
            </li>
            <li class="stat">
                <span class="stat__label">Pesanan hari ini</span>
                <strong class="stat__value">{{ $todayOrders }}</strong>
            </li>
            <li class="stat">
                <span class="stat__label">Omzet hari ini</span>
                <strong class="stat__value">Rp{{ number_format($todayRevenue, 0, ',', '.') }}</strong>
            </li>
        </ul>
    </section>

    {{-- Filter status --}}
    <nav aria-label="Filter status pesanan">
        <ul class="tabs">
            <li>
                <a href="{{ route('dashboard') }}" @if (! $status) aria-current="page" @endif>
                    Semua <span class="tabs__count">{{ $counts->sum() }}</span>
                </a>
            </li>
            @foreach (\App\Models\Order::STATUSES as $key => $label)
                <li>
                    <a href="{{ route('dashboard', ['status' => $key]) }}" @if ($status === $key) aria-current="page" @endif>
                        {{ $label }} <span class="tabs__count">{{ $counts[$key] ?? 0 }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    {{-- Daftar pesanan --}}
    <section aria-labelledby="judul-daftar">
        <h2 id="judul-daftar" class="visually-hidden">Daftar pesanan</h2>

        @if ($orders->isEmpty())
            <p class="state__empty">
                {{ $status ? 'Tidak ada pesanan dengan status ini.' : 'Belum ada pesanan masuk.' }}
            </p>
        @else
            <ul class="order-cards">
                @foreach ($orders as $order)
                    <li>
                        <article class="panel order-card order-card--{{ $order->status }}">
                            <header class="order-card__head">
                                <h3>{{ $order->code }}</h3>
                                <p class="badge badge--{{ $order->status }}">{{ $order->status_label }}</p>
                            </header>

                            <dl class="order-card__meta">
                                <div>
                                    <dt>Nama</dt>
                                    <dd>{{ $order->customer_name }}</dd>
                                </div>
                                <div>
                                    <dt>WhatsApp</dt>
                                    <dd>
                                        @php
                                            $wa = preg_replace('/^0/', '62', ltrim($order->phone, '+'));
                                        @endphp
                                        <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener">{{ $order->phone }}</a>
                                    </dd>
                                </div>
                                <div>
                                    <dt>Jam ambil</dt>
                                    <dd>{{ str_replace(':', '.', $order->pickup_time) }}</dd>
                                </div>
                                <div>
                                    <dt>Dipesan</dt>
                                    <dd><time datetime="{{ $order->created_at->toIso8601String() }}">{{ $order->created_at->format('d/m H:i') }}</time></dd>
                                </div>
                            </dl>

                            <ul class="summary__list">
                                @foreach ($order->items as $item)
                                    <li>
                                        <span>
                                            {{ $item->quantity }}× {{ $item->menu_name }}
                                            @if ($item->options_label)
                                                <small class="item-options">{{ $item->options_label }}</small>
                                            @endif
                                        </span>
                                        <span>Rp{{ number_format($item->subtotal, 0, ',', '.') }}</span>
                                    </li>
                                @endforeach
                            </ul>

                            @if ($order->note)
                                <p class="order-card__note"><strong>Catatan:</strong> {{ $order->note }}</p>
                            @endif

                            @if ($order->discount)
                                <p class="discount-line"><span>Diskon member</span><span>−Rp{{ number_format($order->discount, 0, ',', '.') }}</span></p>
                            @endif

                            <p class="summary__total">Total <strong>Rp{{ number_format($order->total, 0, ',', '.') }}</strong></p>

                            <p class="order-card__print">
                                <a href="{{ route('admin.orders.receipt', $order) }}" target="_blank" rel="noopener"
                                   class="btn btn--ghost btn--small btn--block">Cetak struk</a>
                            </p>

                            <form action="{{ route('admin.orders.status', $order) }}" method="post" class="status-update">
                                @csrf
                                @method('PATCH')
                                <label for="status-{{ $order->id }}">Ubah status</label>
                                <div class="input-row">
                                    <select id="status-{{ $order->id }}" name="status">
                                        @foreach (\App\Models\Order::STATUSES as $key => $label)
                                            <option value="{{ $key }}" @selected($order->status === $key)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="btn btn--primary">Simpan</button>
                                </div>
                            </form>
                        </article>
                    </li>
                @endforeach
            </ul>

            {{-- Navigasi halaman dibuat sendiri: Laravel 13 tidak lagi punya view pagination polos (simple-default) --}}
            @if ($orders->hasPages())
                <nav class="pager" aria-label="Halaman daftar pesanan">
                    @if ($orders->onFirstPage())
                        <span class="btn btn--ghost btn--small" aria-disabled="true">‹ Sebelumnya</span>
                    @else
                        <a href="{{ $orders->previousPageUrl() }}" class="btn btn--ghost btn--small" rel="prev">‹ Sebelumnya</a>
                    @endif

                    <span class="pager__info">Halaman {{ $orders->currentPage() }} dari {{ $orders->lastPage() }}</span>

                    @if ($orders->hasMorePages())
                        <a href="{{ $orders->nextPageUrl() }}" class="btn btn--ghost btn--small" rel="next">Berikutnya ›</a>
                    @else
                        <span class="btn btn--ghost btn--small" aria-disabled="true">Berikutnya ›</span>
                    @endif
                </nav>
            @endif
        @endif
    </section>

    {{-- Privasi: hapus data pembeli setelah selesai --}}
    <section class="panel danger-zone" aria-labelledby="judul-hapus">
        <h2 id="judul-hapus">Bersihkan data</h2>
        <p>Hapus semua pesanan berstatus <strong>Sudah diambil</strong> dan <strong>Dibatalkan</strong> beserta nama dan nomor WhatsApp pembelinya. Tidak bisa dibatalkan.</p>
        <form action="{{ route('admin.orders.destroy-finished') }}" method="post"
              onsubmit="return confirm('Hapus semua pesanan yang sudah selesai? Data tidak bisa dikembalikan.')">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn--danger">Hapus pesanan selesai</button>
        </form>
    </section>
@endsection