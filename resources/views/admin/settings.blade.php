@extends('admin.layout')

@section('title', 'Tampilan')

@section('content')
    <div class="page-head">
        <h1>Tampilan Halaman Pembeli</h1>
        <a href="{{ route('shop') }}" target="_blank" rel="noopener" class="btn btn--ghost">Lihat halaman pembeli</a>
    </div>

    <form action="{{ route('admin.settings.update') }}" method="post" enctype="multipart/form-data" class="panel admin-form">
        @csrf
        @method('PUT')

        <h2 class="form-title">Gambar banner</h2>
        <p class="field-hint">Tampil di bagian paling atas halaman pemesanan, di belakang judul. Gambar otomatis menyesuaikan lebar layar HP maupun laptop.</p>

        @if ($bannerUrl)
            <img src="{{ $bannerUrl }}" alt="Banner saat ini" class="image-preview image-preview--wide">
        @else
            <p class="state__empty">Belum ada banner. Halaman pembeli memakai warna cokelat polos.</p>
        @endif

        <div class="field">
            <label for="banner">{{ $bannerUrl ? 'Ganti banner' : 'Upload banner' }}</label>
            <input type="file" id="banner" name="banner" accept="image/jpeg,image/png,image/webp"
                   aria-describedby="banner-hint @error('banner') banner-error @enderror"
                   @error('banner') aria-invalid="true" @enderror>
            <p id="banner-hint" class="field-hint">JPG, PNG, atau WEBP, maksimal 4 MB. Paling bagus gambar mendatar, misalnya 1600 × 600 piksel.</p>
            @error('banner') <p id="banner-error" class="field-error">{{ $message }}</p> @enderror
        </div>

        @if ($bannerUrl)
            <div class="field field--check">
                <input type="checkbox" id="remove_banner" name="remove_banner" value="1">
                <label for="remove_banner">Hapus banner</label>
            </div>
        @endif

        <button type="submit" class="btn btn--primary">Simpan</button>
    </form>
@endsection
