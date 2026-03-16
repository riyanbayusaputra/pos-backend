<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TransactionResource;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransactionController extends Controller
{
    public function index()
    {
        $transactions = Transaction::with('customer', 'items.product')
            ->latest()
            ->get();

        return TransactionResource::collection($transactions);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id'        => 'nullable|exists:customers,id',
            'items'              => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity'   => 'required|integer|min:1',
            'tax_percent'        => 'nullable|numeric|min:0|max:100',
            'notes'              => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $subtotal  = 0;
            $itemsData = [];

            foreach ($validated['items'] as $item) {
                $product = Product::findOrFail($item['product_id']);

                if ($product->stock < $item['quantity']) {
                    return response()->json([
                        'message' => "Stok {$product->name} tidak cukup"
                    ], 422);
                }

                $lineSubtotal = $product->price * $item['quantity'];
                $subtotal    += $lineSubtotal;

                $itemsData[] = [
                    'product_id' => $product->id,
                    'quantity'   => $item['quantity'],
                    'price'      => $product->price,
                    'subtotal'   => $lineSubtotal,
                ];

                $product->decrement('stock', $item['quantity']);
            }

            $taxPercent = $validated['tax_percent'] ?? 0;
            $tax        = $subtotal * ($taxPercent / 100);
            $total      = $subtotal + $tax;

            $transaction = Transaction::create([
                'invoice_number' => 'INV-' . strtoupper(uniqid()),
                'customer_id'    => $validated['customer_id'] ?? null,
                'subtotal'       => $subtotal,
                'tax'            => $tax,
                'total'          => $total,
                'status'         => 'paid',
                'notes'          => $validated['notes'] ?? null,
            ]);

            $transaction->items()->createMany($itemsData);

            DB::commit();

            return new TransactionResource(
                $transaction->load('customer', 'items.product')
            );

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Transaksi gagal',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    public function show(Transaction $transaction)
    {
        return new TransactionResource(
            $transaction->load('customer', 'items.product')
        );
    }

    public function summary()
    {
        return response()->json([
            'total_transactions' => Transaction::count(),
            'total_revenue'      => (float) Transaction::where('status', 'paid')->sum('total'),
            'total_items'        => (int) TransactionItem::sum('quantity'),
        ]);
    }

    public function update(Request $request, string $id)
    {
        // tidak dipakai untuk POS sederhana
    }

    public function destroy(string $id)
    {
        // tidak dipakai untuk POS sederhana
    }
    public function chart()
{
    // Penjualan 7 hari terakhir
    $daily = DB::table('transactions')
        ->select(
            DB::raw('DATE(created_at) as date'),
            DB::raw('SUM(total) as total'),
            DB::raw('COUNT(*) as count')
        )
        ->where('status', 'paid')
        ->where('created_at', '>=', now()->subDays(7))
        ->groupBy('date')
        ->orderBy('date')
        ->get();

    // Produk terlaris top 5
    $topProducts = DB::table('transaction_items')
        ->join('products', 'transaction_items.product_id', '=', 'products.id')
        ->select(
            'products.name',
            DB::raw('SUM(transaction_items.quantity) as total_qty'),
            DB::raw('SUM(transaction_items.subtotal) as total_revenue')
        )
        ->groupBy('products.id', 'products.name')
        ->orderByDesc('total_qty')
        ->limit(5)
        ->get();

    return response()->json([
        'daily'        => $daily,
        'top_products' => $topProducts,
    ]);
}
}