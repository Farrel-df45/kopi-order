<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Struk {{ $order->code }} | Kopi Kita</title>
    <link rel="stylesheet" href="{{ asset('css/receipt.css') }}">
</head>
<body>
    <div class="toolbar">
        <button type="button" class="toolbar__print" onclick="window.print()">Cetak struk</button>
        <p class="toolbar__hint">Di jendela print pilih printer kasir, ukuran kertas 58 mm atau 80 mm, margin "None".</p>
    </div>

    <main class="receipt">
        <header class="receipt__head">
            <h1>KOPI KITA</h1>
            <p>Stand Kopi Kita, dekat lapangan utama</p>
        </header>

        <dl class="receipt__meta">
            <div><dt>Kode</dt><dd class="receipt__code">{{ $order->code }}</dd></div>
            <div><dt>Tanggal</dt><dd>{{ $order->created_at->format('d/m/Y H:i') }}</dd></div>
            <div><dt>Nama</dt><dd>{{ $order->customer_name }}</dd></div>
            <div><dt>Ambil</dt><dd>{{ str_replace(':', '.', $order->pickup_time) }}</dd></div>
        </dl>

        <table class="receipt__items">
            <caption class="visually-hidden">Rincian pesanan</caption>
            <thead>
                <tr>
                    <th scope="col">Item</th>
                    <th scope="col">Jumlah</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $item)
                    <tr>
                        <td>
                            <strong>{{ $item->quantity }}x {{ $item->menu_name }}</strong>
                            @if ($item->size_label)
                                <span class="receipt__opt">
                                    {{ $item->size_label }}@if ($item->size_extra) (+{{ number_format($item->size_extra, 0, ',', '.') }})@endif
                                </span>
                            @endif
                            @if ($item->sugar_label)
                                <span class="receipt__opt">{{ $item->sugar_label }}</span>
                            @endif
                            <span class="receipt__opt">@ {{ number_format($item->price, 0, ',', '.') }}</span>
                        </td>
                        <td>{{ number_format($item->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                @if ($order->discount)
                    <tr>
                        <th scope="row">Diskon member</th>
                        <td>-{{ number_format($order->discount, 0, ',', '.') }}</td>
                    </tr>
                @endif
                <tr>
                    <th scope="row">TOTAL</th>
                    <td>Rp{{ number_format($order->total, 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>

        @if ($order->note)
            <p class="receipt__note">Catatan: {{ $order->note }}</p>
        @endif

        <footer class="receipt__foot">
            <p>Status: {{ $order->status_label }}</p>
            <p>Terima kasih, selamat menikmati!</p>
        </footer>
    </main>
</body>
</html>
