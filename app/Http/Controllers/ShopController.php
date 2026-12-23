<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ShopController extends Controller
{
    /** Jam buka stand, format HH:MM. */
    private const OPEN_TIME = '08:00';
    private const CLOSE_TIME = '16:00';

    public function index(): View
    {
        $bannerPath = Setting::getValue('banner_path');

        return view('shop', [
            'bannerUrl' => $bannerPath ? asset('storage/'.$bannerPath) : null,
        ]);
    }

    /** GET /api/menu: daftar menu yang tersedia, dikelompokkan per kategori. */
    public function menu(): JsonResponse
    {
        $menus = Menu::available()->orderBy('category')->orderBy('name')->get();

        $groups = [];
        foreach (Menu::CATEGORIES as $key => $label) {
            $items = $menus->where('category', $key)->values()->map(fn (Menu $menu) => [
                'id' => $menu->id,
                'name' => $menu->name,
                'description' => $menu->description,
                'image_url' => $menu->image_url,
                'price' => $menu->price,
                'sizes' => $menu->sizeOptions(),
            ]);

            if ($items->isNotEmpty()) {
                $groups[] = ['category' => $key, 'label' => $label, 'items' => $items];
            }
        }

        return response()->json([
            'data' => $groups,
            'sugars' => collect(OrderItem::SUGARS)
                ->map(fn ($label, $key) => ['key' => $key, 'label' => $label])
                ->values(),
        ]);
    }

    /**
     * POST /api/pesanan: simpan pesanan baru.
     * Validasi di browser hanya membantu pembeli; di sini aturan yang sama
     * diperiksa ulang karena request bisa dikirim tanpa lewat form.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'min:3', 'max:50', "regex:/^[\pL\s.'-]+$/u"],
            'phone' => ['required', 'string', 'regex:/^(08|\+628)[0-9]{8,11}$/'],
            'pickup_time' => [
                'bail', 'required', 'date_format:H:i',
                // Format sudah pasti "HH:MM" (2 digit), jadi jam bisa dibandingkan
                // sebagai teks: "08:00" <= "10:50" <= "16:00". Tanpa konversi tanggal.
                function (string $attribute, mixed $value, \Closure $fail) {
                    if ($value < self::OPEN_TIME || $value > self::CLOSE_TIME) {
                        $fail('Jam ambil hanya antara 08.00 dan 16.00.');
                    }
                },
            ],
            'note' => ['nullable', 'string', 'max:200'],
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.menu_id' => [
                'required', 'integer',
                Rule::exists('menus', 'id')->where('is_available', true),
            ],
            'items.*.size' => ['required', Rule::in(array_keys(OrderItem::SIZES))],
            'items.*.sugar' => ['required', Rule::in(array_keys(OrderItem::SUGARS))],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10'],
        ], [
            'customer_name.required' => 'Nama wajib diisi.',
            'customer_name.min' => 'Nama minimal 3 huruf.',
            'customer_name.max' => 'Nama maksimal 50 huruf.',
            'customer_name.regex' => 'Nama hanya boleh berisi huruf, spasi, titik, atau tanda petik.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'phone.regex' => 'Nomor WhatsApp harus diawali 08 atau +628 dan berisi 10–13 angka.',
            'pickup_time.required' => 'Pilih jam ambil.',
            'pickup_time.date_format' => 'Format jam ambil tidak valid.',
            'note.max' => 'Catatan maksimal 200 karakter.',
            'items.required' => 'Pilih minimal 1 menu.',
            'items.min' => 'Pilih minimal 1 menu.',
            'items.max' => 'Maksimal 20 baris pesanan.',
            'items.*.menu_id.exists' => 'Ada menu yang sudah tidak tersedia. Muat ulang menu lalu pilih lagi.',
            'items.*.size.in' => 'Ukuran cup tidak valid.',
            'items.*.sugar.in' => 'Pilihan gula tidak valid.',
            'items.*.quantity.min' => 'Jumlah minimal 1.',
            'items.*.quantity.max' => 'Maksimal 10 per item.',
        ]);

        // Harga diambil dari database, bukan dari browser.
        $menus = Menu::whereIn('id', collect($data['items'])->pluck('menu_id'))->get()->keyBy('id');

        $order = DB::transaction(function () use ($data, $menus) {
            $total = 0;
            $items = [];

            foreach ($data['items'] as $item) {
                $menu = $menus[$item['menu_id']];
                $extra = $menu->extraFor($item['size']);
                $unitPrice = $menu->price + $extra;
                $total += $unitPrice * $item['quantity'];

                $items[] = [
                    'menu_id' => $menu->id,
                    'menu_name' => $menu->name,
                    'size' => $item['size'],
                    'sugar' => $item['sugar'],
                    'size_extra' => $extra,
                    'price' => $unitPrice,
                    'quantity' => $item['quantity'],
                ];
            }

            // Status member dicek di server, bukan percaya kiriman browser.
            $discount = Member::isActive($data['phone']) ? Member::discountFor($total) : 0;

            $order = Order::create([
                'code' => Order::generateCode(),
                'customer_name' => trim($data['customer_name']),
                'phone' => $data['phone'],
                'pickup_time' => $data['pickup_time'],
                'note' => $data['note'] ?? null,
                'total' => $total - $discount,
                'discount' => $discount,
                'status' => 'baru',
            ]);

            $order->items()->createMany($items);

            return $order;
        });

        return response()->json([
            'message' => 'Pesanan berhasil dikirim.',
            'data' => $this->orderPayload($order->load('items')),
        ], 201);
    }

    /** GET /api/pesanan/{code}: cek status pesanan pakai kode. */
    public function status(string $code): JsonResponse
    {
        $order = Order::with('items')->where('code', strtoupper(trim($code)))->first();

        if (! $order) {
            return response()->json(['message' => 'Kode pesanan tidak ditemukan.'], 404);
        }

        return response()->json(['data' => $this->orderPayload($order)]);
    }

    /** Data yang boleh dilihat pembeli (tanpa nomor HP). */
    private function orderPayload(Order $order): array
    {
        return [
            'code' => $order->code,
            'status' => $order->status,
            'status_label' => $order->status_label,
            'is_finished' => in_array($order->status, Order::FINISHED, true),
            'pickup_time' => $order->pickup_time,
            'total' => $order->total,
            'discount' => $order->discount,
            'items' => $order->items->map(fn (OrderItem $item) => [
                'name' => $item->menu_name,
                'options' => $item->options_label,
                'quantity' => $item->quantity,
                'subtotal' => $item->subtotal,
            ]),
            'updated_at' => $order->updated_at?->toIso8601String(),
        ];
    }
}