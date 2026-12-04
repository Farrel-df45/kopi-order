<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun admin. Email & password diambil dari .env (ADMIN_EMAIL, ADMIN_PASSWORD).
        $admin = User::firstOrNew(['email' => env('ADMIN_EMAIL', 'admin@kopikita.test')]);
        $admin->name = 'Admin Kopi Kita';
        $admin->password = Hash::make(env('ADMIN_PASSWORD', 'kopikita123'));
        $admin->save();

        // [nama, kategori, deskripsi, harga Small, tambahan Medium, tambahan Large]
        $menus = [
            ['Kopi Susu Gula Aren', 'kopi', 'Espresso, susu segar, dan gula aren asli.', 15000, 3000, 6000],
            ['Americano', 'kopi', 'Espresso dan air, rasa kopi paling jujur.', 12000, 2000, 4000],
            ['Caffe Latte', 'kopi', 'Espresso dengan susu lembut yang creamy.', 18000, 3000, 6000],
            ['Kopi Hitam Tubruk', 'kopi', 'Robusta lokal diseduh tubruk.', 8000, 2000, 3000],
            ['Matcha Latte', 'non-kopi', 'Matcha Jepang dan susu segar.', 18000, 4000, 7000],
            ['Cokelat Dingin', 'non-kopi', 'Cokelat pekat dengan es batu.', 15000, 3000, 5000],
            ['Teh Leci', 'non-kopi', 'Teh melati dengan buah leci.', 12000, 2000, 4000],
        ];

        foreach ($menus as [$name, $category, $description, $price, $extraMedium, $extraLarge]) {
            $menu = Menu::firstOrNew(['name' => $name]);

            // Menu yang sudah ada tidak ditimpa, supaya perubahan dari admin aman
            if (! $menu->exists) {
                $menu->fill(compact('category', 'description', 'price') + ['is_available' => true]);
            }
            // Isi tambahan harga ukuran hanya kalau belum pernah diatur
            if (! $menu->extra_medium && ! $menu->extra_large) {
                $menu->extra_medium = $extraMedium;
                $menu->extra_large = $extraLarge;
            }

            $menu->save();
        }
    }
}
