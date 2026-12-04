<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(): View
    {
        $menus = Menu::orderBy('category')->orderBy('name')->get();

        return view('admin.menus.index', compact('menus'));
    }

    public function create(): View
    {
        return view('admin.menus.form', ['menu' => new Menu(['is_available' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('menus', 'public');
        }

        Menu::create($data);

        return redirect()->route('admin.menus.index')->with('success', 'Menu ditambahkan.');
    }

    public function edit(Menu $menu): View
    {
        return view('admin.menus.form', compact('menu'));
    }

    public function update(Request $request, Menu $menu): RedirectResponse
    {
        $data = $this->validated($request);

        if ($request->hasFile('image')) {
            $this->deleteImage($menu);
            $data['image_path'] = $request->file('image')->store('menus', 'public');
        } elseif ($request->boolean('remove_image')) {
            $this->deleteImage($menu);
            $data['image_path'] = null;
        }

        $menu->update($data);

        return redirect()->route('admin.menus.index')->with('success', 'Menu diperbarui.');
    }

    public function toggle(Menu $menu): RedirectResponse
    {
        $menu->update(['is_available' => ! $menu->is_available]);

        $state = $menu->is_available ? 'tersedia' : 'habis';

        return back()->with('success', "{$menu->name} sekarang {$state}.");
    }

    public function destroy(Menu $menu): RedirectResponse
    {
        // Riwayat pesanan aman: order_items menyimpan salinan nama & harga.
        $this->deleteImage($menu);
        $menu->delete();

        return redirect()->route('admin.menus.index')->with('success', 'Menu dihapus.');
    }

    private function deleteImage(Menu $menu): void
    {
        if ($menu->image_path) {
            Storage::disk('public')->delete($menu->image_path);
        }
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'category' => ['required', Rule::in(array_keys(Menu::CATEGORIES))],
            'description' => ['nullable', 'string', 'max:150'],
            'price' => ['required', 'integer', 'min:1000', 'max:1000000'],
            'extra_medium' => ['required', 'integer', 'min:0', 'max:100000'],
            'extra_large' => ['required', 'integer', 'min:0', 'max:100000', 'gte:extra_medium'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'name.required' => 'Nama menu wajib diisi.',
            'category.required' => 'Pilih kategori.',
            'price.required' => 'Harga Small wajib diisi.',
            'price.integer' => 'Harga harus angka tanpa titik.',
            'price.min' => 'Harga minimal Rp1.000.',
            'extra_medium.required' => 'Tambahan harga Medium wajib diisi (isi 0 kalau tidak ada).',
            'extra_large.required' => 'Tambahan harga Large wajib diisi (isi 0 kalau tidak ada).',
            'extra_medium.integer' => 'Tambahan harga harus angka tanpa titik.',
            'extra_large.integer' => 'Tambahan harga harus angka tanpa titik.',
            'extra_large.gte' => 'Tambahan Large tidak boleh lebih kecil dari Medium.',
            'image.image' => 'File harus berupa gambar.',
            'image.mimes' => 'Gambar harus JPG, PNG, atau WEBP.',
            'image.max' => 'Ukuran gambar maksimal 2 MB.',
        ]);

        unset($data['image']);
        $data['is_available'] = $request->boolean('is_available');

        return $data;
    }
}
