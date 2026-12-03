@extends('admin.layout')

@section('title', $menu->exists ? 'Edit Menu' : 'Tambah Menu')

@section('content')
    <div class="page-head">
        <h1>{{ $menu->exists ? 'Edit Menu' : 'Tambah Menu' }}</h1>
        <a href="{{ route('admin.menus.index') }}" class="btn btn--ghost">Kembali</a>
    </div>

    <form action="{{ $menu->exists ? route('admin.menus.update', $menu) : route('admin.menus.store') }}"
          method="post" class="panel admin-form">
        @csrf
        @if ($menu->exists)
            @method('PUT')
        @endif

        <div class="field">
            <label for="name">Nama menu</label>
            <input type="text" id="name" name="name" value="{{ old('name', $menu->name) }}" maxlength="60" required
                   @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
            @error('name') <p id="name-error" class="field-error">{{ $message }}</p> @enderror
        </div>

        <div class="field">
            <label for="category">Kategori</label>
            <select id="category" name="category" required
                    @error('category') aria-invalid="true" aria-describedby="category-error" @enderror>
                @foreach (\App\Models\Menu::CATEGORIES as $key => $label)
                    <option value="{{ $key }}" @selected(old('category', $menu->category) === $key)>{{ $label }}</option>
                @endforeach
            </select>
            @error('category') <p id="category-error" class="field-error">{{ $message }}</p> @enderror
        </div>

        <div class="field">
            <label for="description">Deskripsi <span class="optional">(opsional)</span></label>
            <input type="text" id="description" name="description" maxlength="150"
                   value="{{ old('description', $menu->description) }}">
        </div>

        <div class="field">
            <label for="price">Harga (Rp)</label>
            <input type="number" id="price" name="price" min="1000" max="1000000" step="500" inputmode="numeric"
                   value="{{ old('price', $menu->price) }}" required
                   aria-describedby="price-hint @error('price') price-error @enderror"
                   @error('price') aria-invalid="true" @enderror>
            <p id="price-hint" class="field-hint">Tulis angka saja, contoh 15000.</p>
            @error('price') <p id="price-error" class="field-error">{{ $message }}</p> @enderror
        </div>

        <div class="field field--check">
            <input type="checkbox" id="is_available" name="is_available" value="1"
                   @checked(old('is_available', $menu->is_available))>
            <label for="is_available">Tersedia untuk dipesan</label>
        </div>

        <button type="submit" class="btn btn--primary">Simpan</button>
    </form>
@endsection
