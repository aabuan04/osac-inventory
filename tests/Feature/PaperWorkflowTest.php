<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Receiving;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaperWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    private function receive($date, $quantity, $price, array $extra = [])
    {
        $this->post('/receiving-save', $extra + [
            'supplier_name' => 'Supplier', 'received_date' => $date, 'terms' => 'cod',
            'items' => [['name' => 'Rice', 'quantity' => $quantity, 'unit' => 'sack', 'unit_price' => $price, 'sale_price' => $price + 5]],
        ])->assertSessionHasNoErrors();

        return Receiving::latest('id')->first();
    }

    private function sell($date, array $line, array $extra = [])
    {
        return $this->post('/sale-save', $extra + [
            'sale_date' => $date, 'payment_mode' => 'cash', 'items' => [$line + ['name' => 'Rice', 'quantity' => 1]],
        ]);
    }

    public function test_unit_defaults_from_the_product_and_can_be_changed()
    {
        $this->receive('2026-12-01', 10, 10);

        $this->sell('2026-12-01', ['unit' => '', 'unit_price' => ''])->assertSessionHasNoErrors();
        $this->sell('2026-12-01', ['unit' => 'kilo'])->assertSessionHasNoErrors();

        $this->assertEquals(['sack', 'kilo'], SaleItem::orderBy('id')->pluck('unit')->all());
        $this->assertEquals(15, (float) SaleItem::first()->unit_price);
    }

    public function test_a_line_with_a_quantity_but_no_item_is_not_silently_dropped()
    {
        $this->receive('2026-12-01', 10, 10);

        $this->post('/sale-save', [
            'sale_date' => '2026-12-01', 'payment_mode' => 'cash',
            'items' => [['name' => 'Rice', 'quantity' => 1], ['name' => '', 'quantity' => 2], ['name' => '', 'quantity' => '', 'unit' => '']],
        ])->assertSessionHasErrors('items.1.name');

        $this->assertEquals(0, Sale::count());
    }

    public function test_reports_follow_the_transaction_date()
    {
        $this->receive('2026-11-01', 10, 10);
        $this->sell('2026-11-02', ['quantity' => 4]);

        $row = $this->get('/report-inventory?from=2026-11-01&to=2026-11-30')->viewData('rows')[0];
        $this->assertEquals([0, 10, 4, 6], [$row['beginning'], $row['received'], $row['sales_qty'], $row['ending']]);
        $this->assertEquals(4, $this->get('/report-daily?date=2026-11-02')->viewData('cashSales') / 15);
        $this->assertEquals('2026-11-02', substr(StockMovement::latest('id')->first()->movement_date, 0, 10));
        $this->assertEquals(date('Y-m-d'), Sale::first()->created_at->format('Y-m-d'));
    }

    public function test_an_older_receiving_encoded_late_keeps_the_newer_cost()
    {
        $this->receive('2026-12-03', 1, 20);
        $this->receive('2026-12-01', 1, 10);

        $this->assertEquals(20, (float) Product::first()->unit_price);
        $this->assertEquals(25, (float) Product::first()->sales_unit_price);
    }

    public function test_editing_a_receiving_while_stock_is_negative()
    {
        $receiving = $this->receive('2026-12-01', 10, 10);
        $this->sell('2026-12-01', ['quantity' => 15]);

        $this->post('/receiving-update/' . $receiving->id, [
            'supplier_name' => 'Supplier', 'received_date' => '2026-12-01', 'terms' => 'cod', 'reason' => 'Recount',
            'items' => [['name' => 'Rice', 'quantity' => 12, 'unit' => 'sack', 'unit_price' => 10]],
        ])->assertSessionHasNoErrors();

        $this->assertEquals(-3, (float) Product::first()->stock);
    }

    public function test_paper_ref_is_saved_searchable_and_duplicates_warn()
    {
        $this->receive('2026-12-01', 10, 10, ['paper_ref' => 'RF-7']);
        $this->sell('2026-12-01', [], ['paper_ref' => 'SF-100'])->assertSessionHas('warnings', []);
        $this->sell('2026-12-01', [], ['paper_ref' => 'sf-100'])->assertSessionHasNoErrors();

        $this->assertStringContainsString('Duplicate Paper Ref', session('warnings')[0]);
        $this->assertEquals(2, Sale::count());

        $this->assertCount(2, $this->get('/sale-list?q=SF-100')->viewData('sales'));
        $this->assertCount(0, $this->get('/sale-list?q=nothing')->viewData('sales'));
        $this->assertCount(1, $this->get('/receiving-list?q=RF-7')->viewData('receivings'));
        $this->get('/sale-view/' . Sale::first()->id)->assertSee('SF-100')->assertSee('FM-AMD-007');
        $this->get('/receiving-view/' . Receiving::first()->id)->assertSee('RF-7')->assertSee('FM-08');
    }

    public function test_the_forms_keep_the_last_date_and_default_to_cash()
    {
        $this->receive('2026-11-15', 10, 10);
        $this->sell('2026-11-20', []);

        $this->get('/sale-new')->assertOk()->assertSee('value="2026-11-20"', false)->assertSee('id="mode_cash" value="cash" checked', false);
        $this->get('/receiving-new')->assertOk()->assertSee('value="2026-11-15"', false);
    }

    public function test_adjustments_can_be_dated()
    {
        $this->receive('2026-11-01', 10, 10);
        $data = ['product_id' => Product::first()->id, 'action' => 'remove', 'quantity' => 1, 'category' => 'Damaged', 'reason' => 'x'];

        $this->post('/stock-adjust', $data + ['adjust_date' => '2026-11-05'])->assertSessionHasNoErrors();
        $this->assertEquals('2026-11-05', substr(StockMovement::latest('id')->first()->movement_date, 0, 10));
        $this->post('/stock-adjust', $data + ['adjust_date' => '2999-01-01'])->assertSessionHasErrors('adjust_date');
    }
}
