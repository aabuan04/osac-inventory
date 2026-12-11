<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockLedgerTest extends TestCase
{
    use RefreshDatabase;

    private $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    private function receive($quantity)
    {
        $this->post('/receiving-save', [
            'supplier_name' => 'Supplier', 'received_date' => date('Y-m-d'), 'terms' => 'cod',
            'items' => [['name' => 'Rice', 'quantity' => $quantity, 'unit' => 'sack', 'unit_price' => 10]],
        ])->assertSessionHasNoErrors();

        return Product::first();
    }

    private function sell($quantity)
    {
        return $this->post('/sale-save', [
            'sale_date' => date('Y-m-d'), 'payment_mode' => 'cash',
            'items' => [['name' => 'Rice', 'quantity' => $quantity]],
        ]);
    }

    private function assertStock($expected)
    {
        $product = Product::first();
        $this->assertEquals($expected, (float) $product->stock);
        $this->assertEquals($expected, (float) StockMovement::where('product_id', $product->id)->sum('quantity'));
    }

    public function test_receiving_sale_and_void_are_recorded()
    {
        $this->receive(10);
        $this->assertStock(10);

        $this->sell(4)->assertSessionHasNoErrors();
        $this->assertStock(6);

        $this->post('/sale-void/' . Sale::first()->id, ['void_reason' => 'Mistake']);
        $this->post('/sale-void/' . Sale::first()->id, ['void_reason' => 'Again']);
        $this->assertStock(10);
        $this->assertEquals(3, StockMovement::count());
        $this->assertEquals($this->user->id, StockMovement::first()->user_id);
    }

    public function test_overselling_is_allowed_with_a_warning()
    {
        $this->receive(3);
        $this->sell(5)->assertSessionHasNoErrors()->assertSessionHas('warnings');

        $this->assertStock(-2);
        $this->assertEquals(1, Sale::count());
        $this->assertCount(1, $this->get('/dashboard')->viewData('negativeStock'));

        // Encoding the late receiving fixes it
        $this->receive(10);
        $this->assertStock(8);
        $this->assertCount(0, $this->get('/dashboard')->viewData('negativeStock'));
    }

    public function test_adjustments_need_a_reason_and_cannot_go_negative()
    {
        $product = $this->receive(10);
        $data = ['product_id' => $product->id, 'action' => 'remove', 'quantity' => 2, 'category' => 'Damaged'];

        $this->post('/stock-adjust', $data)->assertSessionHasErrors('reason');
        $this->post('/stock-adjust', ['quantity' => 50, 'reason' => 'x'] + $data)->assertSessionHasErrors('items');
        $this->assertStock(10);

        $this->post('/stock-adjust', $data + ['reason' => 'Torn sack'])->assertSessionHasNoErrors();
        $this->assertStock(8);

        $this->post('/stock-adjust', ['action' => 'count', 'quantity' => 7.5, 'reason' => 'Count'] + $data)->assertSessionHasNoErrors();
        $this->assertStock(7.5);

        $this->get('/stock-history/' . $product->id)->assertOk()->assertSee('Torn sack');
        $this->get('/stock-adjust')->assertOk()->assertSee('Torn sack');
    }

    public function test_inventory_report_uses_the_ledger()
    {
        $product = $this->receive(10);
        $this->sell(4);
        $this->post('/stock-adjust', ['product_id' => $product->id, 'action' => 'remove', 'quantity' => 1, 'category' => 'Expired', 'reason' => 'Old']);

        $row = $this->get('/report-inventory')->assertOk()->viewData('rows')[0];

        $this->assertEquals([0, 10, 4, -1, 5], [$row['beginning'], $row['received'], $row['sales_qty'], $row['adjusted'], $row['ending']]);
    }

    public function test_dashboard_uses_each_reorder_level()
    {
        $product = $this->receive(10);
        $this->assertEquals(0, $this->get('/dashboard')->viewData('lowCount'));

        $product->update(['reorder_level' => 20]);
        $this->assertEquals(1, $this->get('/dashboard')->viewData('lowCount'));
    }
}
