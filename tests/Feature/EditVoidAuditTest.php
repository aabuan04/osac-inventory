<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Product;
use App\Models\Receiving;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EditVoidAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    private function receivingData($quantity, array $extra = [])
    {
        return $extra + [
            'supplier_name' => 'Supplier', 'received_date' => date('Y-m-d'), 'terms' => 'cod',
            'items' => [['name' => 'Rice', 'quantity' => $quantity, 'unit' => 'sack', 'unit_price' => 10, 'sale_price' => 15]],
        ];
    }

    private function saleData($quantity, array $extra = [])
    {
        return $extra + [
            'sale_date' => date('Y-m-d'), 'payment_mode' => 'cash',
            'items' => [['name' => 'Rice', 'quantity' => $quantity, 'unit_price' => 15]],
        ];
    }

    private function receive($quantity)
    {
        $this->post('/receiving-save', $this->receivingData($quantity))->assertSessionHasNoErrors();

        return Receiving::latest('id')->first();
    }

    private function sell($quantity, array $extra = [])
    {
        $this->post('/sale-save', $this->saleData($quantity, $extra))->assertSessionHasNoErrors();

        return Sale::latest('id')->first();
    }

    private function assertStock($expected)
    {
        $this->assertEquals($expected, (float) Product::first()->stock);
        $this->assertEquals($expected, (float) StockMovement::sum('quantity'));
    }

    public function test_editing_a_sale_moves_stock_and_is_logged()
    {
        $this->receive(10);
        $sale = $this->sell(4);
        $url = '/sale-update/' . $sale->id;

        $this->get('/sale-edit/' . $sale->id)->assertOk()->assertSee('Rice');
        $this->post($url, $this->saleData(7))->assertSessionHasErrors('reason');
        $this->assertStock(6);
        $this->assertEquals(1, $sale->items()->count());

        $this->post($url, $this->saleData(10, ['reason' => 'Wrong count']))->assertSessionHasNoErrors();
        $this->assertStock(0);
        $this->assertEquals(150, (float) $sale->fresh()->total);

        $log = AuditLog::where('action', 'edit')->first();
        $this->assertEquals('Wrong count', $log->reason);
        $this->assertStringContainsString('Rice x 4', $log->old_values['items']);
        $this->assertStringContainsString('Rice x 10', $log->new_values['items']);
    }

    public function test_editing_only_the_buyer_needs_no_reason()
    {
        $this->receive(10);
        $sale = $this->sell(4);
        $movements = StockMovement::count();

        $this->post('/sale-update/' . $sale->id, $this->saleData(4, ['buyer_name' => 'Ana']))->assertSessionHasNoErrors();

        $this->assertEquals('Ana', $sale->fresh()->buyer->name);
        $this->assertEquals($movements, StockMovement::count());
        $this->assertEquals(1, AuditLog::where('action', 'edit')->count());
    }

    public function test_a_paid_credit_sale_cannot_go_below_what_was_paid()
    {
        $this->receive(10);
        $credit = ['payment_mode' => 'credit', 'buyer_name' => 'Ana'];
        $sale = $this->sell(2, $credit);
        $this->post('/sale-payment/' . $sale->id, ['amount' => 30, 'method' => 'cash']);

        $this->post('/sale-update/' . $sale->id, $this->saleData(1, $credit + ['reason' => 'x']))->assertSessionHasErrors('sale');

        $this->assertStock(8);
        $this->assertEquals('paid', $sale->fresh()->status);
    }

    public function test_voiding_a_sale_is_logged_and_it_can_no_longer_be_edited()
    {
        $this->receive(10);
        $sale = $this->sell(4);
        $this->post('/sale-void/' . $sale->id, ['void_reason' => 'Cancelled']);

        $this->post('/sale-update/' . $sale->id, $this->saleData(1, ['reason' => 'x']))->assertSessionHasErrors('sale');
        $this->assertStock(10);
        $this->assertEquals('Cancelled', AuditLog::where('action', 'void')->first()->reason);
    }

    public function test_a_different_selling_price_is_logged()
    {
        $this->receive(10);
        $this->sell(1);
        $this->assertEquals(0, AuditLog::count());

        $this->sell(1, ['items' => [['name' => 'Rice', 'quantity' => 1, 'unit_price' => 12]]]);
        $this->assertEquals(1, AuditLog::where('action', 'price_override')->count());
    }

    public function test_receiving_cannot_be_reduced_below_what_was_sold()
    {
        $receiving = $this->receive(10);
        $this->sell(8);
        $url = '/receiving-update/' . $receiving->id;

        $this->get('/receiving-edit/' . $receiving->id)->assertOk()->assertSee('Rice');
        $this->post($url, $this->receivingData(12))->assertSessionHasErrors('reason');
        $this->post($url, $this->receivingData(7, ['reason' => 'x']))->assertSessionHasErrors('items');
        $this->assertStock(2);

        $this->post($url, $this->receivingData(8, ['reason' => 'Recount']))->assertSessionHasNoErrors();
        $this->assertStock(0);

        $this->post($url, $this->receivingData(12, ['reason' => 'Recount']))->assertSessionHasNoErrors();
        $this->assertStock(4);
        $this->assertEquals(1, $receiving->items()->count());

        // Changing only the date does not need a reason
        $this->post($url, $this->receivingData(12, ['received_date' => date('Y-m-d', strtotime('-1 day'))]))->assertSessionHasNoErrors();
        $this->assertStock(4);
    }

    public function test_voiding_a_receiving()
    {
        $first = $this->receive(10);
        $second = $this->receive(5);
        $this->sell(12);

        $this->post('/receiving-void/' . $first->id, ['void_reason' => 'x'])->assertSessionHasErrors('items');
        $this->post('/receiving-void/' . $second->id)->assertSessionHasErrors('void_reason');
        $this->assertStock(3);

        $this->sell(3);
        $this->assertStock(0);

        $third = $this->receive(6);
        $this->post('/receiving-void/' . $third->id, ['void_reason' => 'Wrong delivery']);
        $this->post('/receiving-void/' . $third->id, ['void_reason' => 'Again']);
        $this->assertStock(0);
        $this->assertEquals('void', $third->fresh()->status);
        $this->assertEquals(1, AuditLog::where('action', 'void')->count());

        $this->get('/receiving-view/' . $third->id)->assertOk()->assertSee('Wrong delivery');
        $this->post('/receiving-update/' . $third->id, $this->receivingData(1, ['reason' => 'x']))->assertSessionHasErrors('receiving');

        $row = $this->get('/report-inventory')->viewData('rows')[0];
        $this->assertEquals([15, 15, 0], [$row['received'], $row['sales_qty'], $row['ending']]);
    }

    public function test_product_changes_and_adjustments_are_logged()
    {
        $this->receive(10);
        $product = Product::first();
        $data = ['name' => 'Rice', 'category' => 'General', 'unit' => 'sack', 'unit_price' => 10, 'sales_unit_price' => 20, 'reorder_level' => 5];

        // No reason is asked for a product edit, but the old and new prices are logged
        $this->get('/product-edit/' . $product->id)->assertOk()->assertDontSee('Reason for editing');
        $this->post('/product-update/' . $product->id, $data)->assertSessionHasNoErrors();
        $log = AuditLog::where('action', 'edit')->first();
        $this->assertNull($log->reason);
        $this->assertStringContainsString('20', json_encode($log->new_values));
        $this->assertEquals(20, $product->fresh()->sales_unit_price);
        $this->post('/stock-adjust', ['product_id' => $product->id, 'action' => 'remove', 'quantity' => 1, 'category' => 'Damaged', 'reason' => 'Torn']);
        $this->post('/product-delete/' . $product->id)->assertSessionHasErrors('reason');
        $this->post('/product-delete/' . $product->id, ['reason' => 'Discontinued']);

        $this->assertEquals(['edit', 'adjust', 'delete'], AuditLog::orderBy('id')->pluck('action')->all());
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/activity-log')->assertOk()->assertSee('Discontinued');
    }
}
