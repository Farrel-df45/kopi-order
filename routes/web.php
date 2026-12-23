<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\MemberController as AdminMemberController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\ShopController;
use Illuminate\Support\Facades\Route;

/*
| Halaman pembeli + endpoint JSON yang dipanggil lewat fetch() (WEB-03)
*/
Route::get('/', [ShopController::class, 'index'])->name('shop');
Route::get('/api/menu', [ShopController::class, 'menu'])->name('shop.menu');
Route::post('/api/pesanan', [ShopController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('shop.store');
Route::get('/api/pesanan/{code}', [ShopController::class, 'status'])
    ->middleware('throttle:60,1')
    ->name('shop.status');

// Pendaftaran member (halaman publik)
Route::post('/api/member/cek', [MemberController::class, 'check'])->middleware('throttle:20,1')->name('member.check');
Route::get('/member', [MemberController::class, 'create'])->name('member.create');
Route::post('/api/member', [MemberController::class, 'store'])->middleware('throttle:5,1')->name('member.store');

/*
| Admin: login
*/
Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/admin/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.attempt');
});

/*
| Admin: area yang wajib login
*/
Route::middleware('auth')->group(function () {
    // Nama "dashboard" dipakai Laravel untuk redirect admin yang sudah login
    Route::get('/admin', [OrderController::class, 'index'])->name('dashboard');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

        Route::patch('/pesanan/{order}/status', [OrderController::class, 'updateStatus'])
            ->name('orders.status');
        Route::get('/pesanan/{order}/struk', [OrderController::class, 'receipt'])
            ->name('orders.receipt');

        Route::get('/member', [AdminMemberController::class, 'index'])->name('members.index');
        Route::patch('/member/{member}/status', [AdminMemberController::class, 'updateStatus'])
            ->name('members.status');

        Route::get('/tampilan', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('/tampilan', [SettingController::class, 'update'])->name('settings.update');
        Route::delete('/pesanan/selesai', [OrderController::class, 'destroyFinished'])
            ->name('orders.destroy-finished');

        Route::patch('/menu/{menu}/toggle', [MenuController::class, 'toggle'])->name('menus.toggle');
        Route::resource('menu', MenuController::class)
            ->except('show')
            ->parameters(['menu' => 'menu'])
            ->names('menus');
    });
});