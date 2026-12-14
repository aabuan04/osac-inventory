<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\AuditLog;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    public function allProduct(Request $request)
    {
        $q = trim((string) $request->q);
        $category = (string) $request->category;

        $stock = in_array(
            $request->stock,
            ['low', 'negative', 'out']
        ) ? $request->stock : '';

        $products = Product::with([
                'supplier',
                'openingMovement.supplier',
                'recordedReceivings.supplier'
            ])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                        ->orWhere('product_code', 'like', "%{$q}%");
                });
            })
            ->when($category !== '', function ($query) use ($category) {
                $query->where('category', $category);
            })
            ->when($stock === 'low', function ($query) {
                $query->whereColumn('stock', '<=', 'reorder_level');
            })
            ->when($stock === 'negative', function ($query) {
                $query->where('stock', '<', 0);
            })
            ->when($stock === 'out', function ($query) {
                $query->where('stock', 0);
            })
            ->orderBy('name')
            ->paginate(50)
            ->withQueryString();

        $categories = Product::whereNotNull('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return view('Admin.all_product', compact(
            'products',
            'categories',
            'q',
            'category',
            'stock'
        ));
    }

    public function editProduct($id)
    {
        $product = Product::with([
            'supplier',
            'openingMovement.supplier',
            'recordedReceivings.supplier'
        ])->findOrFail($id);

        $suppliers = Supplier::orderBy('name')->get();

        return view('Admin.product_edit', compact(
            'product',
            'suppliers'
        ));
    }

    public function updateProduct(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        $request->validate([
            'name' => 'required|string',
            'category' => 'required|string',
            'unit' => 'nullable|string',
            'unit_price' => 'required|numeric|min:0',
            'sales_unit_price' => 'required|numeric|min:0',
            'reorder_level' => 'required|numeric|min:0',
            'bundle_qty' => 'nullable|integer|min:2|max:1000|required_with:bundle_price',
            'bundle_group' => 'nullable|string|max:60',
            'bundle_price' => 'nullable|numeric|min:0|required_with:bundle_qty',
            'reason' => 'nullable|string|max:200',
        ]);

        $name = trim($request->name);

        $duplicate = Product::whereRaw(
                'LOWER(name) = ?',
                [strtolower($name)]
            )
            ->where('id', '!=', $product->id)
            ->exists();

        if ($duplicate) {
            return back()
                ->withErrors([
                    'name' => 'This product name already exists.'
                ])
                ->withInput();
        }

        $data = [
            'name' => $name,

            'category' => trim($request->category),

            'unit' => $request->unit !== null
                ? trim($request->unit)
                : null,

            'unit_price' => $request->unit_price,

            'sales_unit_price' => $request->sales_unit_price,

            'reorder_level' => $request->reorder_level,

            'bundle_qty' => $request->filled('bundle_qty')
                ? (int) $request->bundle_qty
                : null,

            'bundle_price' => $request->filled('bundle_qty')
                ? $request->bundle_price
                : null,

            'bundle_group' => $request->filled('bundle_qty')
                && trim((string) $request->bundle_group) !== ''
                    ? trim($request->bundle_group)
                    : null,
        ];

        $old = [];
        $new = [];

        foreach ($data as $field => $value) {

            $before = $product->$field;

            $same = is_numeric($value)
                && is_numeric($before)
                && $field !== 'name'
                    ? round((float) $value, 2)
                        == round((float) $before, 2)
                    : (string) $value === (string) $before;

            if (!$same) {
                $old[$field] = $before;
                $new[$field] = $value;
            }
        }

        if ($new) {
            DB::transaction(function () use (
                $product,
                $data,
                $old,
                $new
            ) {
                $product->update($data);

                AuditLog::record(
                    'edit',
                    $product,
                    ['product' => $product->name] + $old,
                    ['product' => $product->name] + $new,
                    null
                );
            });
        }

        return redirect()
            ->route('all.product')
            ->with('success', 'Product updated.');
    }

    // Assign a verified supplier to any product.
    // Existing opening stock route is retained for compatibility.

    public function assignOpeningSupplier(
        Request $request,
        $id
    ) {
        $data = $request->validate([
            'supplier_id' => [
                'present',
                'nullable',
                'integer',
                Rule::exists('suppliers', 'id')
                    ->whereNull('deleted_at')
            ],

            'scope' => [
                'nullable',
                Rule::in(['product', 'opening'])
            ],

            'verify_opening' => 'nullable|boolean',

            'confirmed' => 'accepted',
        ]);

        $scope = $data['scope'] ?? 'opening';

        $verifyOpening = $scope === 'opening'
            || $request->boolean('verify_opening');

        DB::transaction(function () use (
            $data,
            $id,
            $verifyOpening
        ) {
            $product = Product::lockForUpdate()
                ->findOrFail($id);

            $newSupplierId = $data['supplier_id'] ?? null;

            $oldSupplierId = $product->supplier_id;

            // Only change the opening stock supplier if
            // the staff explicitly verifies that record.

            if ($verifyOpening) {

                $opening = StockMovement::where(
                        'product_id',
                        $product->id
                    )
                    ->where('type', 'opening')
                    ->where('quantity', '>', 0)
                    ->lockForUpdate()
                    ->get();

                if ($opening->count() !== 1) {

                    throw ValidationException::withMessages([
                        'supplier_id' =>
                            'A single opening stock record is required to verify its supplier.'
                    ]);
                }

                $movement = $opening->first();

                $oldOpeningSupplier = $movement->supplier_id;

                if ($oldOpeningSupplier != $newSupplierId) {

                    $movement->supplier_id = $newSupplierId;

                    $movement->save();

                    AuditLog::record(
                        'opening_supplier',
                        $movement,
                        [
                            'product' => $product->name,
                            'supplier_id' => $oldOpeningSupplier
                        ],
                        [
                            'product' => $product->name,
                            'supplier_id' => $newSupplierId
                        ],
                        'Staff verified the opening stock supplier.'
                    );
                }
            }

            // Product supplier can be saved even when
            // the product has no opening stock record.

            if ($oldSupplierId != $newSupplierId) {

                $product->supplier_id = $newSupplierId;

                $product->save();

                AuditLog::record(
                    'product_supplier',
                    $product,
                    [
                        'product' => $product->name,
                        'supplier_id' => $oldSupplierId
                    ],
                    [
                        'product' => $product->name,
                        'supplier_id' => $newSupplierId
                    ],
                    'Staff updated the verified product supplier.'
                );
            }
        });

        return redirect()
            ->route('all.product')
            ->with(
                'success',
                'Supplier information saved. Stock quantities and prices were not changed.'
            );
    }

    public function deleteProduct(Request $request, $id)
    {
        $request->validate([
            'reason' => 'required|string|max:200'
        ]);

        DB::transaction(function () use ($request, $id) {

            $product = Product::lockForUpdate()
                ->findOrFail($id);

            $old = [
                'product' => $product->name,
                'stock' => $product->stock + 0
            ];

            $product->delete();

            AuditLog::record(
                'delete',
                $product,
                $old,
                null,
                $request->reason
            );
        });

        return redirect()
            ->route('all.product')
            ->with('success', 'Product deleted.');
    }
}