<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockService;
use App\Services\SystemStart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

// Opening Stock: the counted quantities on the system start date, entered for many products at once.
// Each row becomes an "opening" stock movement dated on the start date. Only for products with no movement yet.
class OpeningStockController extends Controller
{
    public function create()
    {
        return view('Admin.opening_stock', [
            'start' => SystemStart::date(),
            'products' => Product::orderBy('name')->get(),
            'done' => StockMovement::with('product', 'user')->where('type', 'opening')->orderByDesc('id')->take(30)->get(),
        ]);
    }

    public function store(Request $request, StockService $stock)
    {
        $start = SystemStart::date();

        if (!$start) {
            throw ValidationException::withMessages(['rows' => 'Set the system start date first (System Settings).']);
        }

        // Ignore blank rows. A row with only some boxes filled is reported below.
        $rows = collect($request->rows)->filter(function ($r) {
            return trim($r['name'] ?? '') !== '' || trim($r['quantity'] ?? '') !== '';
        })->values()->all();

        if (!$rows) {
            throw ValidationException::withMessages(['rows' => 'Enter at least one product.']);
        }

        $request->merge(['rows' => $rows]);
        $request->validate([
            'rows.*.name'     => 'required|string|max:150',
            'rows.*.unit'     => 'required|string|max:50',
            'rows.*.quantity' => 'required|numeric|min:0.01',
        ]);

        // The same product twice on one form is a mistake
        $seen = [];
        foreach ($rows as $n => $r) {
            $key = strtolower(trim($r['name']));
            if (isset($seen[$key])) {
                throw ValidationException::withMessages(['rows' => 'Row ' . ($n + 1) . ': "' . trim($r['name']) . '" is listed twice.']);
            }
            $seen[$key] = true;
        }

        DB::transaction(function () use ($rows, $stock, $start) {
            foreach ($rows as $n => $r) {
                $name = trim($r['name']);
                $qty = round((float) $r['quantity'], 2);
                $product = Product::whereRaw('LOWER(name) = ?', [strtolower($name)])->lockForUpdate()->first();

                if ($product && StockMovement::where('product_id', $product->id)->exists()) {
                    throw ValidationException::withMessages(['rows' => 'Row ' . ($n + 1) . ': "' . $product->name . '" already has stock movements. Use Adjust Stock for it.']);
                }

                $created = false;
                if (!$product) {
                    $product = Product::create([
                        'product_code'     => 'P-' . strtoupper(Str::random(6)),
                        'name'             => $name,
                        'category'         => 'General',
                        'stock'            => 0,
                        'unit'             => trim($r['unit']),
                        'unit_price'       => 0,
                        'sales_unit_price' => 0,
                    ]);
                    $created = true;
                } elseif (trim($r['unit']) !== '' && $product->unit !== trim($r['unit'])) {
                    $product->unit = trim($r['unit']);
                    $product->save();
                }

                $stock->move($product->id, $qty, 'opening', $start, 'Opening stock', 'opening', null);

                AuditLog::record('opening_stock', $product,
                    ['product' => $product->name, 'stock' => 0],
                    ['product' => $product->name, 'stock' => $qty, 'unit' => trim($r['unit']), 'date' => $start, 'new product' => $created ? 'yes' : 'no'],
                    'Opening stock');
            }
        });

        return redirect()->route('opening.create')->with('success', count($rows) . ' product(s) saved as opening stock dated ' . \Carbon\Carbon::parse($start)->format('M d, Y') . '.');
    }
}
