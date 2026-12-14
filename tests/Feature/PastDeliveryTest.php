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
        $this->post('/supplier-record-save', $this->data())->assertSessionHasNoErrors();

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
        $this->post('/supplier-record-save', $this->data(['left_qty' => 0, 'sold_amount' => 1000]))->assertSessionHasNoErrors();
        $p = PastDelivery::first();
        $this->assertEquals([1000, 0], [$p->sold_amount, $p->left_qty]);

        $this->post('/supplier-record-save', $this->data(['sold_qty' => 60]))->assertSessionHasErrors('sold_qty');
        $this->post('/supplier-record-save', $this->data(['sold_qty' => 40, 'left_qty' => 20]))->assertSessionHasErrors('left_qty');
        $this->post('/supplier-record-save', $this->data(['delivery_date' => '2999-01-01']))->assertSessionHasErrors('delivery_date');
        $this->assertSame(1, PastDelivery::count());
    }

    public function test_it_shows_on_the_control_sheet_marked_history_and_can_be_voided()
    {
        $this->post('/supplier-record-save', $this->data(['left_qty' => 0]))->assertSessionHasNoErrors();
        $id = Supplier::first()->id;

        $r = $this->get('/report-control-sheet?supplier_id=' . $id)->assertOk()->assertSee('(history)')->viewData('report');
        $this->assertSame('Mango Yellow', $r['rows'][0]['commodity']);
        $this->assertEquals(1050, $r['total_sales']);
        $this->get('/report-control-sheet-print?supplier_id=' . $id)->assertOk()->assertSee('(history)');
        $this->get('/report-control-sheet-excel?supplier_id=' . $id)->assertOk();
        $this->get('/supplier-records')->assertOk()->assertSee('Mango Yellow');

        $row = PastDelivery::first();
        $this->post('/supplier-record-void/' . $row->id, ['void_reason' => ''])->assertSessionHasErrors('void_reason');
        $this->post('/supplier-record-void/' . $row->id, ['void_reason' => 'typo'])->assertSessionHasNoErrors();
        $this->assertCount(0, $this->get('/report-control-sheet?supplier_id=' . $id)->viewData('report')['rows']);
    }

    public function test_pages_open_and_save_and_add_another_keeps_supplier_and_date()
    {
        $this->get('/supplier-record-new')->assertOk()->assertSee('Save and add another');
        $this->post('/supplier-record-save', $this->data(['again' => 1]))->assertRedirect(route('past.create'));
        $this->assertSame('Juliet Fruits and Vegetables', session()->getOldInput('supplier_name'));
        $this->get('/supplier-records?q=Juliet&month=2026-06')->assertOk()->assertSee('Mango Yellow');
        $this->get('/supplier-records?month=2026-07')->assertOk()->assertDontSee('Mango Yellow');
    }

    public function test_edit_needs_a_reason_for_number_changes_and_writes_audit_log()
    {
        $this->post('/supplier-record-save', $this->data())->assertSessionHasNoErrors();
        $row = PastDelivery::first();
        $this->get('/supplier-record-edit/' . $row->id)->assertOk()->assertSee('Mango Yellow');

        $this->post('/supplier-record-update/' . $row->id, $this->data(['sold_qty' => 30]))->assertSessionHasErrors('reason');
        $this->post('/supplier-record-update/' . $row->id, $this->data(['sold_qty' => 30, 'reason' => 'miscount']))->assertSessionHasNoErrors();
        $this->assertEquals(30, $row->fresh()->sold_qty);
        $this->assertDatabaseHas('audit_logs', ['action' => 'update', 'reason' => 'miscount']);

        // notes only: no reason needed
        $this->post('/supplier-record-update/' . $row->id, $this->data(['sold_qty' => 30, 'notes' => 'paid']))->assertSessionHasNoErrors();
        $this->assertSame('paid', $row->fresh()->notes);
        $this->assertSame(0, Product::count());
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_status_filter_active_voided_all()
    {
        $this->post('/supplier-record-save', $this->data())->assertSessionHasNoErrors();
        $this->post('/supplier-record-save', $this->data(['commodity' => 'Avocado Hass']))->assertSessionHasNoErrors();
        $row = PastDelivery::where('commodity', 'Avocado Hass')->first();
        $this->post('/supplier-record-void/' . $row->id, ['void_reason' => 'typo'])->assertSessionHasNoErrors();

        $this->get('/supplier-records')->assertSee('Mango Yellow')->assertDontSee('Avocado Hass');
        $this->get('/supplier-records?status=void')->assertSee('Avocado Hass')->assertDontSee('Mango Yellow');
        $this->get('/supplier-records?status=all')->assertSee('Avocado Hass')->assertSee('Mango Yellow');
    }

    public function test_normal_receiving_still_adds_stock_and_no_history_row()
    {
        $this->post('/receiving-save', ['supplier_name' => 'X', 'received_date' => '2026-06-02', 'terms' => 'cod',
            'items' => [['name' => 'Rice', 'quantity' => 10, 'unit' => 'sack', 'unit_price' => 50]]])->assertSessionHasNoErrors();
        $this->assertEquals(10, Product::first()->stock);
        $this->assertSame(0, PastDelivery::count());
    }
}
