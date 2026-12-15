<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Receiving;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
    }

    private function createSupplier()
    {
        $response = $this->postJson('/supplier-save', ['name' => 'Agri Coop', 'type' => 'FCA',
            'address' => 'Test address', 'contact_no' => '09000000000', 'association' => 'Test association']);
        $response->assertStatus(201)->assertJsonPath('supplier.category', 'FCA');
        return Supplier::findOrFail($response->json('supplier.id'));
    }

    private function receiving($extra = [])
    {
        return $extra + ['received_date' => '2026-12-14', 'terms' => 'cod',
            'items' => [['name' => 'Rice', 'quantity' => 5, 'unit' => 'kg', 'unit_price' => 40]]];
    }

    public function test_supplier_form_and_duplicate_prevention()
    {
        $s = $this->createSupplier();
        $this->assertSame('SUP-' . str_pad($s->id, 5, '0', STR_PAD_LEFT), $s->supplier_code);
        $this->postJson('/supplier-save', ['name' => '  AGRI   coop  ', 'type' => 'FCA'])->assertStatus(422)->assertJsonValidationErrors('name');
        $this->postJson('/supplier-save', ['name' => 'No category'])->assertStatus(422)->assertJsonValidationErrors('type');
        $this->assertDatabaseCount('suppliers', 1);
        $this->get('/supplier-directory?q=' . $s->supplier_code)->assertOk()->assertSee($s->name)->assertDontSee('Supplier Payables');
        $this->get('/receiving-new')->assertOk()
            ->assertSee('name="supplier_name"', false)
            ->assertSee('aria-required="true"', false)
            ->assertSee('data-supplier-name', false)
            ->assertSee('supplier-picker.js?v=6', false)
            ->assertDontSee('Select registered supplier');
    }

    public function test_existing_supplier_details_change_only_when_requested()
    {
        $s = $this->createSupplier();
        $this->post('/receiving-save', $this->receiving(['supplier_id' => $s->id, 'supplier_name' => $s->name, 'supplier_inline' => 1,
            'address' => 'Incorrect address']))->assertSessionHasNoErrors();
        $this->assertSame('Test address', $s->fresh()->address);
        $this->post('/receiving-save', $this->receiving(['supplier_id' => $s->id, 'supplier_name' => $s->name, 'supplier_inline' => 1,
            'supplier_details_edit' => 1, 'address' => 'New address', 'contact_no' => '09123456789']))->assertSessionHasNoErrors();
        $this->assertSame('New address', $s->fresh()->address);
        $this->assertDatabaseCount('suppliers', 1);
        $this->assertEquals(10, Product::first()->stock);
        $this->post('/receiving-save', $this->receiving(['supplier_id' => $s->id, 'supplier_name' => 'Other', 'supplier_inline' => 1]))->assertSessionHasErrors('supplier_name');
        $this->post('/receiving-save', $this->receiving(['supplier_id' => 999999]))->assertSessionHasErrors('supplier_id');
        $this->get('/supplier-view/' . $s->id)->assertOk()->assertSee('Receiving history');
    }

    public function test_new_supplier_is_saved_directly_from_receiving_and_normalized_name_is_reused()
    {
        $this->post('/receiving-save', $this->receiving(['supplier_name' => 'New Test Enterprise', 'supplier_inline' => 1]))->assertSessionHasErrors('supplier_type');
        $this->assertDatabaseCount('suppliers', 0);
        $this->post('/receiving-save', $this->receiving(['supplier_name' => 'New Test Enterprise', 'supplier_type' => 'MSME', 'supplier_inline' => 1,
            'address' => 'Test address', 'contact_no' => '09123456789', 'association' => 'Test Coop']))->assertSessionHasNoErrors();
        $s = Supplier::firstOrFail();
        $this->assertSame('MSME', $s->type);
        $this->assertSame('Test address', $s->address);
        $this->post('/receiving-save', $this->receiving(['supplier_name' => '  NEW   TEST enterprise ', 'supplier_inline' => 1]))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('suppliers', 1);
        $this->assertEquals($s->id, Receiving::latest('id')->first()->supplier_id);
    }

    public function test_unknown_opening_stock_is_not_attributed_by_future_receiving_and_can_be_verified_later()
    {
        $s = $this->createSupplier();
        $this->post('/system-settings', ['start_date' => '2026-12-14'])->assertSessionHasNoErrors();
        $this->get('/opening-stock')->assertOk()->assertSee('No supplier or past delivery record is needed')->assertDontSee('name="rows[0][supplier_id]"', false);
        $this->post('/opening-stock', ['rows' => [['name' => 'Rice', 'unit' => 'kg', 'quantity' => 4, 'unit_price' => 30]]])->assertSessionHasNoErrors();
        $p = Product::firstOrFail();
        $m = StockMovement::firstOrFail();
        $this->assertNull($m->supplier_id);
        $this->assertEquals(30, $m->opening_unit_price);
        $this->assertEquals(4, $p->stock);
        $this->assertEquals(30, $p->unit_price);
        $this->post('/receiving-save', $this->receiving(['supplier_id' => $s->id, 'received_date' => '2026-12-01']))->assertSessionHasErrors('received_date');
        $this->assertDatabaseCount('past_deliveries', 0);
        $this->post('/receiving-save', $this->receiving(['supplier_id' => $s->id]))->assertSessionHasNoErrors();
        $this->assertNull($m->fresh()->supplier_id);
        $report = $this->get('/report-weekly-inventory?month=2026-12')->assertOk()->viewData('report');
        $this->assertSame('Not identified', collect($report['rows'])->firstWhere('product', 'Rice')['enterprise']);
        $this->get('/all-product')->assertOk();
        $this->post('/product-opening-supplier/' . $p->id, ['supplier_id' => $s->id])->assertSessionHasErrors('confirmed');
        $this->post('/product-opening-supplier/' . $p->id, ['supplier_id' => $s->id, 'confirmed' => 1])->assertSessionHasNoErrors();
        $this->assertEquals($s->id, $m->fresh()->supplier_id);
        $this->assertEquals(30, $m->fresh()->opening_unit_price);
        $this->assertEquals(9, $p->fresh()->stock);
        $this->assertDatabaseCount('stock_movements', 2);
        $this->assertDatabaseHas('audit_logs', ['action' => 'opening_supplier']);
        $report = $this->get('/report-weekly-inventory?month=2026-12')->assertOk()->viewData('report');
        $this->assertSame($s->name, collect($report['rows'])->firstWhere('product', 'Rice')['enterprise']);
        $this->post('/sale-save', ['sale_date' => '2026-12-14', 'payment_mode' => 'cash', 'items' => [['name' => 'Rice', 'quantity' => 2]]])->assertSessionHasNoErrors();
        $this->assertEquals(7, $p->fresh()->stock);
        $report = $this->get('/report-osac-sales?month=2026-12')->assertOk()->viewData('report');
        $this->assertSame('', $report['rows'][0]['enterprise']);
        $sheet = $this->get('/report-control-sheet?supplier_id=' . $s->id)->assertOk()->viewData('report');
        $this->assertCount(2, $sheet['rows']);
        foreach ($sheet['rows'] as $line) { $this->assertNull($line['sold']); $this->assertNull($line['left']); }
        $this->get('/supplier-view/' . $s->id)->assertOk()->assertSee('Opening stock attributed');
    }
}
