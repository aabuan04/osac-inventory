<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BundlePriceTest extends TestCase
{
    use RefreshDatabase;

    private function product()
    {
        $this->actingAs(User::factory()->create());
        $this->post('/receiving-save', [
            'supplier_name' => 'Supplier', 'received_date' => date('Y-m-d'), 'terms' => 'cod',
            'items' => [['name' => 'Kalabasa Chips', 'quantity' => 50, 'unit' => 'pack', 'unit_price' => 20, 'sale_price' => 35]],
        ])->assertSessionHasNoErrors();

        return Product::first();
    }

    private function setBundle($product, $qty = 3, $price = 100)
    {
        $this->post('/product-update/' . $product->id, [
            'name' => $product->name, 'category' => $product->category, 'unit' => 'pack', 'unit_price' => 20,
            'sales_unit_price' => 35, 'reorder_level' => 5, 'bundle_qty' => $qty, 'bundle_price' => $price,
        ])->assertSessionHasNoErrors();
    }

    private function sell($qty, $price = '')
    {
        $this->post('/sale-save', [
            'sale_date' => date('Y-m-d'), 'payment_mode' => 'cash',
            'items' => [['name' => 'Kalabasa Chips', 'quantity' => $qty, 'unit_price' => $price]],
        ])->assertSessionHasNoErrors();

        return Sale::latest('id')->first();
    }

    public function test_three_for_100_and_extras_at_normal_price()
    {
        $p = $this->product();
        $this->setBundle($p);

        $this->assertEquals(35, $this->sell(1)->total);
        $this->assertEquals(70, $this->sell(2)->total);
        $this->assertEquals(100, $this->sell(3)->total);
        $this->assertEquals(135, $this->sell(4)->total);
        $this->assertEquals(170, $this->sell(5)->total);
        $this->assertEquals(200, $this->sell(6)->total);
    }

    public function test_typed_price_other_than_list_price_ignores_the_bundle()
    {
        $p = $this->product();
        $this->setBundle($p);

        $this->assertEquals(90, $this->sell(3, 30)->total);
    }

    public function test_no_bundle_means_normal_total_and_bundle_needs_both_fields()
    {
        $p = $this->product();
        $this->assertEquals(105, $this->sell(3)->total);

        $this->post('/product-update/' . $p->id, [
            'name' => $p->name, 'category' => $p->category, 'unit' => 'pack', 'unit_price' => 20,
            'sales_unit_price' => 35, 'reorder_level' => 5, 'bundle_qty' => 3,
        ])->assertSessionHasErrors('bundle_price');
    }

    public function test_bundle_can_be_removed_and_is_logged()
    {
        $p = $this->product();
        $this->setBundle($p);
        $this->assertStringContainsString('bundle_price', json_encode(\App\Models\AuditLog::where('action', 'edit')->first()->new_values));

        $this->post('/product-update/' . $p->id, [
            'name' => $p->name, 'category' => $p->category, 'unit' => 'pack', 'unit_price' => 20,
            'sales_unit_price' => 35, 'reorder_level' => 5, 'bundle_qty' => '', 'bundle_price' => '',
        ])->assertSessionHasNoErrors();
        $this->assertNull($p->fresh()->bundle_qty);
        $this->assertEquals(105, $this->sell(3)->total);
    }

    public function test_multi_buyer_and_edit_use_the_bundle_and_form_shows_it()
    {
        $p = $this->product();
        $this->setBundle($p);

        $this->post('/sale-multi-save', [
            'sale_date' => date('Y-m-d'), 'paper_ref' => 'M1',
            'rows' => [['buyer_name' => 'Ana', 'payment_mode' => 'cash', 'name' => 'Kalabasa Chips', 'quantity' => 3, 'unit_price' => '']],
        ]);
        $this->assertEquals(100, Sale::latest('id')->first()->total);

        $sale = $this->sell(3);
        $this->post('/sale-update/' . $sale->id, [
            'sale_date' => date('Y-m-d'), 'payment_mode' => 'cash', 'reason' => 'fix',
            'items' => [['name' => 'Kalabasa Chips', 'quantity' => 4, 'unit_price' => '']],
        ])->assertSessionHasNoErrors();
        $this->assertEquals(135, $sale->fresh()->total);

        $this->get('/sale-new')->assertOk()->assertSee('"bq":3', false)->assertSee('"bp":100', false);
    }

    public function test_mixed_products_in_one_bundle_group_count_together()
    {
        $a = $this->product();
        $this->post('/receiving-save', [
            'supplier_name' => 'Supplier', 'received_date' => date('Y-m-d'), 'terms' => 'cod',
            'items' => [['name' => 'Beet Chips', 'quantity' => 50, 'unit' => 'pack', 'unit_price' => 20, 'sale_price' => 35]],
        ])->assertSessionHasNoErrors();
        $b = Product::where('name', 'Beet Chips')->first();
        $c = Product::where('name', 'Kalabasa Chips')->first();

        foreach ([$c, $b] as $p) {
            $this->post('/product-update/' . $p->id, [
                'name' => $p->name, 'category' => $p->category, 'unit' => 'pack', 'unit_price' => 20, 'sales_unit_price' => 35,
                'reorder_level' => 5, 'bundle_qty' => 3, 'bundle_price' => 100, 'bundle_group' => 'Veggie Chips',
            ])->assertSessionHasNoErrors();
        }
        $this->assertEquals('Veggie Chips', $b->fresh()->bundle_group);

        // 2 kalabasa + 1 beet = one bundle of 3
        $this->post('/sale-save', [
            'sale_date' => date('Y-m-d'), 'payment_mode' => 'cash',
            'items' => [['name' => 'Kalabasa Chips', 'quantity' => 2, 'unit_price' => ''], ['name' => 'Beet Chips', 'quantity' => 1, 'unit_price' => '']],
        ])->assertSessionHasNoErrors();
        $sale = Sale::latest('id')->first();
        $this->assertEquals(100, $sale->total);
        $this->assertEquals(100, (float) $sale->items()->sum('total'));

        // 2 + 2 = 4 pieces: 100 + 35
        $this->post('/sale-save', [
            'sale_date' => date('Y-m-d'), 'payment_mode' => 'cash',
            'items' => [['name' => 'Kalabasa Chips', 'quantity' => 2, 'unit_price' => ''], ['name' => 'Beet Chips', 'quantity' => 2, 'unit_price' => '']],
        ])->assertSessionHasNoErrors();
        $this->assertEquals(135, Sale::latest('id')->first()->total);

        // Two pieces only: no bundle
        $this->post('/sale-save', [
            'sale_date' => date('Y-m-d'), 'payment_mode' => 'cash',
            'items' => [['name' => 'Kalabasa Chips', 'quantity' => 1, 'unit_price' => ''], ['name' => 'Beet Chips', 'quantity' => 1, 'unit_price' => '']],
        ])->assertSessionHasNoErrors();
        $this->assertEquals(70, Sale::latest('id')->first()->total);

        $this->get('/product-edit/' . $b->id)->assertOk()->assertSee('Bundle group');
    }
}
