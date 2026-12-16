<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockService;
use App\Services\SystemStart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockController extends Controller
{
    public function create(Request $request)
    {
        $products = Product::orderBy('name')->get();

        $selected = $request->input('product');

        $recent = StockMovement::with('product', 'user')
            ->where('type', 'adjustment')
            ->orderByDesc('id')
            ->take(10)
            ->get();

        return view(
            'Admin.stock_adjust',
            compact('products', 'selected', 'recent')
        );
    }

    public function store(Request $request, StockService $stock)
    {
        $request->merge([
            'adjust_date' => $request->adjust_date ?: date('Y-m-d')
        ]);

        $request->validate([
            'adjust_date' => 'required|date|before_or_equal:today',
            'product_id' => 'required|integer',
            'action'     => 'required|in:remove,add,count',
            'quantity'   => 'required|numeric|min:0',
            'category'   => 'required|in:Damaged,Expired,Physical count,Other',
            'reason'     => 'nullable|string|max:200',
        ]);

        SystemStart::guard(
            'adjust_date',
            $request->adjust_date
        );

        DB::transaction(function () use ($request, $stock) {

            $product = Product::lockForUpdate()
                ->findOrFail($request->product_id);

            $quantity = round(
                (float) $request->quantity,
                2
            );

            if ($request->action === 'count') {

                $change = round(
                    $quantity - (float) $product->stock,
                    2
                );

            } else {

                $change = $request->action === 'add'
                    ? $quantity
                    : -$quantity;
            }

            if ($change == 0) {

                throw ValidationException::withMessages([
                    'quantity' => 'Nothing to change.'
                ]);
            }

            $remarks = trim(
                (string) $request->input('reason', '')
            );

            $reason = $request->category;

            if ($remarks !== '') {

                $reason .= ': ' . $remarks;
            }

            $before = round(
                (float) $product->stock,
                2
            );

            $stock->move(
                $product->id,
                $change,
                'adjustment',
                $request->adjust_date,
                $reason
            );

            AuditLog::record(
                'adjust',
                $product,
                [
                    'product' => $product->name,
                    'stock' => $before
                ],
                [
                    'product' => $product->name,
                    'stock' => round($before + $change, 2)
                ],
                $reason
            );
        });

        return redirect()
            ->route('stock.adjust')
            ->with('success', 'Stock adjusted.');
    }

    public function pullOut(Request $request)
    {
        $products = Product::orderBy('name')->get();

        $selected = $request->input('product');

        $recent = StockMovement::with('product', 'user')
            ->where('type', 'pullout')
            ->orderByDesc('id')
            ->take(15)
            ->get();

        return view(
            'Admin.pull_out',
            compact('products', 'selected', 'recent')
        );
    }

    public function pullOutStore(
        Request $request,
        StockService $stock
    ) {
        $request->merge([
            'pullout_date' => $request->pullout_date ?: date('Y-m-d')
        ]);

        $request->validate([
            'pullout_date' => 'required|date|before_or_equal:today',
            'product_id'   => 'required|integer',
            'quantity'     => 'required|numeric|gt:0',
            'reason'       => 'required|string|max:200',
        ]);

        SystemStart::guard(
            'pullout_date',
            $request->pullout_date
        );

        DB::transaction(function () use ($request, $stock) {

            $product = Product::lockForUpdate()
                ->findOrFail($request->product_id);

            $quantity = round(
                (float) $request->quantity,
                2
            );

            $reason = trim($request->reason);

            $before = round(
                (float) $product->stock,
                2
            );

            $stock->move(
                $product->id,
                -$quantity,
                'pullout',
                $request->pullout_date,
                $reason
            );

            AuditLog::record(
                'pullout',
                $product,
                [
                    'product' => $product->name,
                    'stock' => $before
                ],
                [
                    'product' => $product->name,
                    'stock' => round($before - $quantity, 2)
                ],
                $reason
            );
        });

        return redirect()
            ->route('pullout.create')
            ->with('success', 'Pull out saved.');
    }

    public function history($id)
    {
        $product = Product::withTrashed()
            ->findOrFail($id);

        $movements = StockMovement::with('user', 'supplier')
            ->where('product_id', $product->id)
            ->orderByDesc('movement_date')
            ->orderByDesc('id')
            ->get();

        return view(
            'Admin.stock_history',
            compact('product', 'movements')
        );
    }
}
