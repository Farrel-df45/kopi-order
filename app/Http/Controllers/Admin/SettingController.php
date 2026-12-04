<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/** Pengaturan tampilan halaman pembeli (gambar banner). */
class SettingController extends Controller
{
    public function edit(): View
    {
        $bannerPath = Setting::getValue('banner_path');

        return view('admin.settings', [
            'bannerUrl' => $bannerPath ? asset('storage/'.$bannerPath) : null,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'banner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'banner.image' => 'File harus berupa gambar.',
            'banner.mimes' => 'Banner harus JPG, PNG, atau WEBP.',
            'banner.max' => 'Ukuran banner maksimal 4 MB.',
        ]);

        $oldPath = Setting::getValue('banner_path');

        if ($request->hasFile('banner')) {
            $newPath = $request->file('banner')->store('banners', 'public');
            Setting::putValue('banner_path', $newPath);
            $this->deleteFile($oldPath);

            return back()->with('success', 'Banner diperbarui.');
        }

        if ($request->boolean('remove_banner')) {
            Setting::putValue('banner_path', null);
            $this->deleteFile($oldPath);

            return back()->with('success', 'Banner dihapus. Halaman pembeli memakai warna polos.');
        }

        return back()->with('success', 'Tidak ada perubahan.');
    }

    private function deleteFile(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
