<?php

namespace Tests\Feature;

use App\Models\PastDelivery;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PastDeliveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    private function data($over = [])
    {
        return $over + ['supplier_name' => 'Juliet Fruits and Vegetables', 'delivery_date' => '2026-06-02', 'commodity' => 'Mango Yellow', 'unit' => 'kg',
            'delivered' => 52, 'unit_price' => 50, 'sold_qty' => 21];
    }

    public function test_history_row_defaults_and_does_not_touch_stock_cash_or_payables()
    {
        $this->post('/past-delivery-save', $this->data())->assertSessionHasNoErrors();

        $p = PastDelivery::first();
        $this->assertEquals([52, 21, 1050, 31], [$p->delivered, $p->sold_qty, $p->sold_amount, $p->left_qty]);
        $this->assertSame(0, Product::count());
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseCount('receivings', 0);
        $this->assertDatabaseCount('supplier_payments', 0);
        $this->assertDatabaseHas('audit_logs', ['action' => 'past_delivery']);
        $this->assertSame(1, Supplier::count());
    }

    public function test_explicit_left_and_checks()
    {
        $this->post('/past-delivery-save', $this->data(['left_qty' => 0, 'sold_amount' => 1000]))->assertSessionHasNoErrors();
        $p = PastDelivery::first();
        $this->assertEquals([1000, 0], [$p->sold_amount, $p->left_qty]);

        $this->post('/past-delivery-save', $this->data(['sold_qty' => 60]))->assertSessionHasErrors('sold_qty');
        $this->post('/past-delivery-save', $this->data(['sold_qty' => 40, 'left_qty' => 20]))->assertSessionHasErrors('left_qty');
        $this->post('/past-delivery-save', $this->data(['delivery_date' => '2999-01-01']))->assertSessionHasErrors('delivery_date');
        $this->assertSame(1, PastDelivery::count());
    }

    public function test_it_shows_on_the_control_sheet_marked_history_and_can_be_voided()
    {
        $this->post('/past-delivery-save', $this->data(['left_qty' => 0]))->assertSessionHasNoErrors();
        $id = Supplier::first()->id;

        $r = $this->get('/report-control-sheet?supplier_id=' . $id)->assertOk()->assertSee('(history)')->viewData('report');
        $this->assertSame('Mango Yellow', $r['rows'][0]['commodity']);
        $this->assertEquals(1050, $r['total_sales']);
        $this->get('/report-control-sheet-print?supplier_id=' . $id)->assertOk()->assertSee('(history)');
        $this->get('/report-control-sheet-excel?supplier_id=' . $id)->assertOk();
        $this->get('/past-deliveries')->assertOk()->assertSee('Mango Yellow');

        $row = PastDelivery::first();
        $this->post('/past-delivery-void/' . $row->id, ['void_reason' => ''])->assertSessionHasErrors('void_reason');
        $this->post('/past-delivery-void/' . $row->id, ['void_reason' => 'typo'])->assertSessionHasNoErrors();
        $this->assertCount(0, $this->get('/report-control-sheet?supplier_id=' . $id)->viewData('report')['rows']);
    }

    public function test_receiving_form_can_save_an_old_record_as_history_only()
    {
        $this->get('/receiving-new')->assertOk()->assertSee('name="old_record"', false)->assertSee('Sales (unit)');

        $this->post('/receiving-save', [
            'old_record' => 1, 'supplier_name' => 'Juliet Fruits and Vegetables', 'address' => 'San Juan, La Union', 'received_date' => '2026-06-02', 'paper_ref' => 'FM-08 #12',
            'notes' => 'Paid in full June 4',
            'items' => [
                ['name' => 'Mango Yellow', 'quantity' => 52, 'unit' => 'kg', 'unit_price' => 50, 'sold_qty' => 21, 'left_qty' => 0],
                ['name' => 'Avocado', 'quantity' => 16, 'unit' => 'kg', 'unit_price' => 100, 'sold_qty' => 13, 'sold_amount' => 1300],
            ],
        ])->assertSessionHasNoErrors()->assertRedirect(route('past.index'));

        $this->assertSame(2, PastDelivery::count());
        $m = PastDelivery::where('commodity', 'Mango Yellow')->first();
        $this->assertEquals([1050, 0], [$m->sold_amount, $m->left_qty]);
        $this->assertSame('Paper ref FM-08 #12. Paid in full June 4', $m->notes);
        $a = PastDelivery::where('commodity', 'Avocado')->first();
        $this->assertEquals([1300, 3], [$a->sold_amount, $a->left_qty]);

        $this->assertSame(0, Product::count());
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseCount('receivings', 0);
        $this->assertSame('San Juan, La Union', Supplier::first()->address);
    }

    public function test_old_record_checks_each_line_and_normal_receiving_still_adds_stock()
    {
        $this->post('/receiving-save', ['old_record' => 1, 'supplier_name' => 'X', 'received_date' => '2026-06-02',
            'items' => [['name' => 'Rice', 'quantity' => 10, 'unit' => 'sack', 'unit_price' => 50, 'sold_qty' => 11]]])->assertSessionHasErrors('items.0.sold_qty');
        $this->assertSame(0, PastDelivery::count());

        $this->post('/receiving-save', ['supplier_name' => 'X', 'received_date' => '2026-06-02', 'terms' => 'cod',
            'items' => [['name' => 'Rice', 'quantity' => 10, 'unit' => 'sack', 'unit_price' => 50]]])->assertSessionHasNoErrors();
        $this->assertSame(1, Product::count());
        $this->assertEquals(10, Product::first()->stock);
        $this->assertSame(0, PastDelivery::count());
    }
}
