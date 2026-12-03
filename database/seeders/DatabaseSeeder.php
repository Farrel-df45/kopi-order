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

        $menus = [
            ['Kopi Susu Gula Aren', 'kopi', 'Espresso, susu segar, dan gula aren asli.', 15000],
            ['Americano', 'kopi', 'Espresso dan air, rasa kopi paling jujur.', 12000],
            ['Caffe Latte', 'kopi', 'Espresso dengan susu lembut yang creamy.', 18000],
            ['Kopi Hitam Tubruk', 'kopi', 'Robusta lokal diseduh tubruk.', 8000],
            ['Matcha Latte', 'non-kopi', 'Matcha Jepang dan susu segar.', 18000],
            ['Cokelat Dingin', 'non-kopi', 'Cokelat pekat dengan es batu.', 15000],
            ['Teh Leci', 'non-kopi', 'Teh melati dengan buah leci.', 12000],
        ];

        foreach ($menus as [$name, $category, $description, $price]) {
            Menu::updateOrCreate(
                ['name' => $name],
                compact('category', 'description', 'price') + ['is_available' => true],
            );
        }
    }
}
