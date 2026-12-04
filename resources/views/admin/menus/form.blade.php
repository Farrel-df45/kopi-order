@extends('admin.layout')

@section('title', $menu->exists ? 'Edit Menu' : 'Tambah Menu')

@section('content')
    <div class="page-head">
        <h1>{{ $menu->exists ? 'Edit Menu' : 'Tambah Menu' }}</h1>
        <a href="{{ route('admin.menus.index') }}" class="btn btn--ghost">Kembali</a>
    </div>

    <form action="{{ $menu->exists ? route('admin.menus.update', $menu) : route('admin.menus.store') }}"
          method="post" enctype="multipart/form-data" class="panel admin-form">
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

        {{-- Gambar menu --}}
        <div class="field">
            <label for="image">Gambar <span class="optional">(opsional)</span></label>
            @if ($menu->image_url)
                <img src="{{ $menu->image_url }}" alt="Gambar {{ $menu->name }} saat ini" class="image-preview">
            @endif
            <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp"
                   aria-describedby="image-hint @error('image') image-error @enderror"
                   @error('image') aria-invalid="true" @enderror>
            <p id="image-hint" class="field-hint">JPG, PNG, atau WEBP, maksimal 2 MB. Gambar otomatis dipotong rapi (rasio 4:3) di halaman pembeli.</p>
            @error('image') <p id="image-error" class="field-error">{{ $message }}</p> @enderror

            @if ($menu->image_url)
                <div class="field--check field--check-inline">
                    <input type="checkbox" id="remove_image" name="remove_image" value="1">
                    <label for="remove_image">Hapus gambar ini</label>
                </div>
            @endif
        </div>

        {{-- Harga per ukuran cup --}}
        <fieldset class="size-prices">
            <legend>Harga per ukuran cup</legend>

            <div class="size-prices__grid">
                <div class="field">
                    <label for="price">Small (harga dasar)</label>
                    <input type="number" id="price" name="price" min="1000" max="1000000" step="500" inputmode="numeric"
                           value="{{ old('price', $menu->price) }}" required
                           @error('price') aria-invalid="true" aria-describedby="price-error" @enderror>
                    @error('price') <p id="price-error" class="field-error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label for="extra_medium">Medium: tambah</label>
                    <input type="number" id="extra_medium" name="extra_medium" min="0" max="100000" step="500" inputmode="numeric"
                           value="{{ old('extra_medium', $menu->extra_medium ?? 0) }}" required
                           @error('extra_medium') aria-invalid="true" aria-describedby="extra_medium-error" @enderror>
                    @error('extra_medium') <p id="extra_medium-error" class="field-error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label for="extra_large">Large: tambah</label>
                    <input type="number" id="extra_large" name="extra_large" min="0" max="100000" step="500" inputmode="numeric"
                           value="{{ old('extra_large', $menu->extra_large ?? 0) }}" required
                           @error('extra_large') aria-invalid="true" aria-describedby="extra_large-error" @enderror>
                    @error('extra_large') <p id="extra_large-error" class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <p class="field-hint">Tulis angka saja, contoh 15000. Medium & Large diisi <strong>tambahannya</strong> dari harga Small (isi 0 kalau sama). Pilihan gula selalu gratis.</p>
        </fieldset>

        <div class="field field--check">
            <input type="checkbox" id="is_available" name="is_available" value="1"
                   @checked(old('is_available', $menu->is_available))>
            <label for="is_available">Tersedia untuk dipesan</label>
        </div>

        <button type="submit" class="btn btn--primary">Simpan</button>
    </form>
@endsection
