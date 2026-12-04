<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration tambahan (migration lama tidak diubah):
 * - menus: gambar + tambahan harga untuk cup Medium & Large
 * - order_items: ukuran cup, tingkat gula, tambahan harga ukuran
 * - settings: pengaturan tampilan (gambar banner)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            $table->string('image_path')->nullable()->after('description');
            $table->unsignedInteger('extra_medium')->default(0)->after('price');
            $table->unsignedInteger('extra_large')->default(0)->after('extra_medium');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('size', 10)->nullable()->after('menu_name');   // small | medium | large
            $table->string('sugar', 10)->nullable()->after('size');       // less | normal | extra
            $table->unsignedInteger('size_extra')->default(0)->after('sugar');
            // kolom "price" = harga satuan sudah termasuk tambahan ukuran
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['size', 'sugar', 'size_extra']);
        });

        Schema::table('menus', function (Blueprint $table) {
            $table->dropColumn(['image_path', 'extra_medium', 'extra_large']);
        });
    }
};
