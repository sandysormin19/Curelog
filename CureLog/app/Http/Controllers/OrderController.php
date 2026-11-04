<?php

namespace App\Http\Controllers;

use App\Models\DrugPrice;
use App\Models\Order;
use App\Services\CareContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    private const DOUBLE_SUBMIT_SECONDS = 5;

    public function index(Request $request)
    {
        return view('orders.index', [
            'orders' => $request->user()->orders()->with('patient')->latest()->orderByDesc('id')->paginate(20),
        ]);
    }

    /**
     * Harga diambil dari data tervalidasi di server, bukan dari form,
     * sehingga total dan komisi tidak bisa dimanipulasi.
     */
    public function store(Request $request, CareContext $care)
    {
        $validated = $request->validate(
            [
                'price_id' => ['required', 'integer'],
                'quantity' => ['required', 'integer', 'between:1,20'],
            ],
            [
                'price_id.required' => 'Harga tidak ditemukan.',
                'quantity.required' => 'Jumlah wajib diisi.',
                'quantity.integer' => 'Jumlah harus berupa angka bulat.',
                'quantity.between' => 'Jumlah harus antara 1 dan 20.',
            ]
        );

        $price = DrugPrice::query()->validated()->with(['drug', 'pharmacy'])->findOrFail($validated['price_id']);
        $user = $request->user();

        $order = DB::transaction(function () use ($user, $price, $validated, $care, $request) {
            $isDoubleSubmit = $user->orders()
                ->where('drug_price_id', $price->id)
                ->where('created_at', '>', now()->subSeconds(self::DOUBLE_SUBMIT_SECONDS))
                ->exists();

            if ($isDoubleSubmit) {
                return null;
            }

            $total = $price->price * $validated['quantity'];

            return $user->orders()->create([
                'patient_id' => $care->subject($request)->id,
                'pharmacy_id' => $price->pharmacy_id,
                'drug_price_id' => $price->id,
                'drug_name' => $price->drug->label().' ('.$price->drug->package.')',
                'pharmacy_name' => $price->pharmacy->name,
                'requires_prescription' => ! $price->drug->is_otc,
                'quantity' => $validated['quantity'],
                'unit_price' => $price->price,
                'total' => $total,
                'commission' => (int) round($total * config('curelog.commission_percent') / 100),
            ]);
        });

        return redirect()->route('orders.index')->with(
            'success',
            $order ? 'Pesanan simulasi dibuat. Ambil dan bayar di apotek.' : 'Pesanan ini sudah tercatat.'
        );
    }

    public function cancel(Request $request, int $order)
    {
        $order = $request->user()->orders()->where('status', Order::PLACED)->findOrFail($order);

        $order->forceFill(['status' => Order::CANCELLED])->save();

        return redirect()->route('orders.index')->with('success', 'Pesanan dibatalkan.');
    }
}
