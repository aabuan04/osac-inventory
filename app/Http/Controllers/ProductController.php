<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\AuditLog;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    public function allProduct(Request $request){
        $q = trim((string) $request->q);
        $category = (string) $request->category;
        $stock = in_array($request->stock, ['low', 'negative', 'out']) ? $request->stock : '';

        $products = Product::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")->orWhere('product_code', 'like', "%{$q}%");
                });
            })
            ->when($category !== '', function ($query) use ($category) { $query->where('category', $category); })
            ->when($stock === 'low', function ($query) { $query->whereColumn('stock', '<=', 'reorder_level'); })
            ->when($stock === 'negative', function ($query) { $query->where('stock', '<', 0); })
            ->when($stock === 'out', function ($query) { $query->where('stock', 0); })
            ->orderBy('name')
            ->paginate(50)
            ->withQueryString();

        $categories = Product::whereNotNull('category')->distinct()->orderBy('category')->pluck('category');

        return view('Admin.all_product', compact('products', 'categories', 'q', 'category', 'stock'));
    }

    // Edit a product (name, category, unit, prices)
    public function editProduct($id){
        $product = Product::findOrFail($id);

        return view('Admin.product_edit', compact('product'));
    }

    public function updateProduct(Request $request, $id){
        $product = Product::findOrFail($id);

        $request->validate([
            'name'             => 'required|string',
            'category'         => 'required|string',
            'unit'             => 'nullable|string',
            'unit_price'       => 'required|numeric|min:0',
            'sales_unit_price' => 'required|numeric|min:0',
            'reorder_level'    => 'required|numeric|min:0',
            'reason'           => 'nullable|string|max:200',
        ]);

        $name = trim($request->name);

        // Do not allow duplicate product names
        $duplicate = Product::whereRaw('LOWER(name) = ?', [strtolower($name)])
            ->where('id', '!=', $product->id)
            ->exists();

        if ($duplicate) {
            return back()->withErrors(['name' => 'This product name already exists.'])->withInput();
        }

        $data = [
            'name'             => $name,
            'category'         => trim($request->category),
            'unit'             => $request->unit !== null ? trim($request->unit) : null,
            'unit_price'       => $request->unit_price,
            'sales_unit_price' => $request->sales_unit_price,
            'reorder_level'    => $request->reorder_level,
        ];

        // Keep only the fields that really changed
        $old = $new = [];
        foreach ($data as $field => $value) {
            $before = $product->$field;
            $same = is_numeric($value) && is_numeric($before) && $field !== 'name'
                ? round((float) $value, 2) == round((float) $before, 2)
                : (string) $value === (string) $before;

            if (!$same) {
                $old[$field] = $before;
                $new[$field] = $value;
            }
        }

        $priceChanged = isset($new['unit_price']) || isset($new['sales_unit_price']);

        if ($priceChanged && trim((string) $request->reason) === '') {
            return back()->withErrors(['reason' => 'A reason is required when changing a price.'])->withInput();
        }

        if ($new) {
            DB::transaction(function () use ($product, $data, $old, $new, $request) {
                $product->update($data);
                AuditLog::record('edit', $product, ['product' => $product->name] + $old, ['product' => $product->name] + $new, $request->reason);
            });
        }

        return redirect()->route('all.product')->with('success', 'Product updated.');
    }

    // Delete a product (soft delete: past sales and receiving records are kept)
    public function deleteProduct(Request $request, $id){
        $request->validate(['reason' => 'required|string|max:200']);

        DB::transaction(function () use ($request, $id) {
            $product = Product::lockForUpdate()->findOrFail($id);
            $old = ['product' => $product->name, 'stock' => $product->stock + 0];
            $product->delete();
            AuditLog::record('delete', $product, $old, null, $request->reason);
        });

        return redirect()->route('all.product')->with('success', 'Product deleted.');
    }
}
