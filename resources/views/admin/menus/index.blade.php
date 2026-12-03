@extends('admin.layout')

@section('title', 'Menu')

@section('content')
    <div class="page-head">
        <h1>Menu</h1>
        <a href="{{ route('admin.menus.create') }}" class="btn btn--primary">+ Tambah menu</a>
    </div>

    @if ($menus->isEmpty())
        <p class="state__empty">Belum ada menu. Tambahkan menu pertama.</p>
    @else
        <div class="table-wrap">
            <table class="table">
                <caption class="visually-hidden">Daftar menu</caption>
                <thead>
                    <tr>
                        <th scope="col">Nama</th>
                        <th scope="col">Kategori</th>
                        <th scope="col">Harga</th>
                        <th scope="col">Status</th>
                        <th scope="col"><span class="visually-hidden">Aksi</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($menus as $menu)
                        <tr>
                            <th scope="row" data-label="Nama">
                                {{ $menu->name }}
                                @if ($menu->description)
                                    <span class="table__sub">{{ $menu->description }}</span>
                                @endif
                            </th>
                            <td data-label="Kategori">{{ $menu->category_label }}</td>
                            <td data-label="Harga">Rp{{ number_format($menu->price, 0, ',', '.') }}</td>
                            <td data-label="Status">
                                <form action="{{ route('admin.menus.toggle', $menu) }}" method="post">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            class="badge-button {{ $menu->is_available ? 'badge-button--on' : 'badge-button--off' }}"
                                            aria-label="{{ $menu->name }}: {{ $menu->is_available ? 'tersedia' : 'habis' }}. Klik untuk mengubah.">
                                        {{ $menu->is_available ? 'Tersedia' : 'Habis' }}
                                    </button>
                                </form>
                            </td>
                            <td class="table__actions">
                                <a href="{{ route('admin.menus.edit', $menu) }}" class="btn btn--ghost btn--small">Edit</a>
                                <form action="{{ route('admin.menus.destroy', $menu) }}" method="post"
                                      onsubmit="return confirm('Hapus menu {{ addslashes($menu->name) }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn--danger btn--small">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
