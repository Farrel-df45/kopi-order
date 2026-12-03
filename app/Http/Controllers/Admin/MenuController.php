<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        Menu::create($this->validated($request));

        return redirect()->route('admin.menus.index')->with('success', 'Menu ditambahkan.');
    }

    public function edit(Menu $menu): View
    {
        return view('admin.menus.form', compact('menu'));
    }

    public function update(Request $request, Menu $menu): RedirectResponse
    {
        $menu->update($this->validated($request));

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
        $menu->delete();

        return redirect()->route('admin.menus.index')->with('success', 'Menu dihapus.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'category' => ['required', Rule::in(array_keys(Menu::CATEGORIES))],
            'description' => ['nullable', 'string', 'max:150'],
            'price' => ['required', 'integer', 'min:1000', 'max:1000000'],
        ], [
            'name.required' => 'Nama menu wajib diisi.',
            'category.required' => 'Pilih kategori.',
            'price.required' => 'Harga wajib diisi.',
            'price.integer' => 'Harga harus angka tanpa titik.',
            'price.min' => 'Harga minimal Rp1.000.',
        ]);

        $data['is_available'] = $request->boolean('is_available');

        return $data;
    }
}
