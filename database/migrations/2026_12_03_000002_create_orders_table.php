<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('code', 8)->unique();
            $table->string('customer_name', 50);
            $table->string('phone', 16);
            $table->string('pickup_time', 5); // format HH:MM
            $table->string('note', 200)->nullable();
            $table->unsignedInteger('total');
            $table->string('status', 20)->default('baru')->index();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('menu_id')->nullable()->constrained()->nullOnDelete();
            // nama & harga disalin supaya riwayat pesanan tidak berubah
            // kalau menu diedit atau dihapus admin
            $table->string('menu_name', 60);
            $table->unsignedInteger('price');
            $table->unsignedSmallInteger('quantity');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
