<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataProtectionTest extends TestCase
{
    use RefreshDatabase;

    private function product($code, $name)
    {
        return Product::create([
            'product_code' => $code, 'name' => $name, 'category' => 'General',
            'stock' => 10, 'unit_price' => 5, 'sales_unit_price' => 8,
        ]);
    }

    private function sell($user, $name)
    {
        $this->actingAs($user)->post('/sale-save', [
            'sale_date' => date('Y-m-d'), 'payment_mode' => 'cash',
            'items' => [['name' => $name, 'quantity' => 2]],
        ])->assertSessionHasNoErrors();

        return Sale::latest('id')->first();
    }

    public function test_duplicate_product_name_is_blocked()
    {
        $this->product('A', 'Rice');
        $this->expectException(QueryException::class);
        $this->product('B', 'RICE ');
    }

    public function test_item_without_a_real_product_is_blocked()
    {
        $sale = Sale::create(['sale_date' => date('Y-m-d'), 'payment_mode' => 'cash']);
        $this->expectException(QueryException::class);
        SaleItem::create(['sale_id' => $sale->id, 'product_id' => 999, 'quantity' => 1, 'unit_price' => 1, 'total' => 1]);
    }

    public function test_deleting_a_product_keeps_its_history()
    {
        $user = User::factory()->create();
        $product = $this->product('A', 'Rice');
        $sale = $this->sell($user, 'Rice');

        $this->actingAs($user)->post('/product-delete/' . $product->id, ['reason' => 'Discontinued']);

        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->actingAs($user)->get('/sale-view/' . $sale->id)->assertOk()->assertSee('Rice');
        $this->actingAs($user)->get('/report-inventory')->assertOk()->assertSee('Rice');

        // The name can be used again
        $this->product('B', 'Rice');
        $this->assertEquals(1, Product::count());
    }

    public function test_voiding_returns_stock_to_a_deleted_product()
    {
        $user = User::factory()->create();
        $product = $this->product('A', 'Rice');
        $sale = $this->sell($user, 'Rice');
        $product->delete();

        $this->actingAs($user)->post('/sale-void/' . $sale->id, ['void_reason' => 'Mistake']);

        $this->assertEquals(10, (float) Product::withTrashed()->find($product->id)->stock);
    }
}
