<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        if (! array_key_exists((string) $status, Order::STATUSES)) {
            $status = null;
        }

        $orders = Order::with('items')
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $counts = Order::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $todayRevenue = Order::whereDate('created_at', today())
            ->where('status', '!=', 'dibatalkan')
            ->sum('total');

        $todayOrders = Order::whereDate('created_at', today())->count();

        return view('admin.dashboard', compact('orders', 'status', 'counts', 'todayRevenue', 'todayOrders'));
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Order::STATUSES))],
        ]);

        $order->update(['status' => $data['status']]);

        return back()->with('success', "Status {$order->code} diubah ke \"{$order->status_label}\".");
    }

    /** Halaman struk siap cetak (lebar kertas kasir 58/80 mm). */
    public function receipt(Order $order): View
    {
        $order->load('items');

        return view('admin.receipt', compact('order'));
    }

    /** Hapus pesanan yang sudah selesai supaya data pembeli tidak menumpuk. */
    public function destroyFinished(): RedirectResponse
    {
        $deleted = Order::whereIn('status', Order::FINISHED)->delete();

        return back()->with('success', "{$deleted} pesanan selesai dihapus.");
    }
}
