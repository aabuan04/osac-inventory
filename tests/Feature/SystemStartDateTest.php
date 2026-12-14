<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\PastDelivery;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SystemStartDateTest extends TestCase
{
    use RefreshDatabase;

    private $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($this->admin);
    }

    private function start($date = '2026-12-01')
    {
        $this->post('/system-settings', ['start_date' => $date])->assertSessionHasNoErrors();
    }

    private function receiving($date, $extra = [])
    {
        return $this->post('/receiving-save', $extra + ['supplier_name' => 'MP Enterprise', 'address' => 'Bauang', 'received_date' => $date, 'terms' => 'consignment',
            'paper_ref' => 'FM-08 #1', 'notes' => 'Rejected 2 kg',
            'items' => [['name' => 'Chili oil', 'quantity' => 24, 'unit' => 'bottle', 'unit_price' => 150]]]);
    }

    public function test_only_admin_can_open_and_save_the_setting_and_it_is_logged()
    {
        $this->get('/system-settings')->assertOk()->assertSee('System start date')->assertSee('System Settings')->assertSee('Opening Stock');
        $this->start('2026-12-14');
        $this->get('/system-settings')->assertOk()->assertSee('2026-12-14');
        $this->assertSame('2026-12-14', AppSetting::read('system_start_date'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'update', 'model' => 'AppSetting']);

        // changing a date that is already set needs a reason
        $this->post('/system-settings', ['start_date' => '2026-12-15'])->assertSessionHasErrors('reason');
        $this->post('/system-settings', ['start_date' => '2026-12-15', 'reason' => 'moved'])->assertSessionHasNoErrors();
        $this->assertSame('2026-12-15', AppSetting::read('system_start_date'));

        // empty means no rule
        $this->post('/system-settings', ['start_date' => '', 'reason' => 'no rule'])->assertSessionHasNoErrors();
        $this->assertNull(AppSetting::read('system_start_date'));

        $this->actingAs(User::factory()->create(['is_admin' => false]));
        $this->get('/system-settings')->assertForbidden();
        $this->post('/system-settings', ['start_date' => '2026-01-01'])->assertForbidden();
    }

    public function test_without_a_start_date_nothing_changes()
    {
        $this->receiving('2026-01-05')->assertSessionHasNoErrors();
        $this->assertSame(1, Product::count());
        $this->assertEquals(24, Product::first()->stock);
        $this->assertSame(0, PastDelivery::count());
    }

    public function test_receiving_before_the_start_date_is_saved_as_records_only()
    {
        $this->start('2026-12-01');
        $this->receiving('2026-11-20')->assertSessionHasNoErrors()->assertRedirect(route('past.index'))
            ->assertSessionHas('success');

        $this->assertSame(0, Product::count());
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseCount('receivings', 0);
        $this->assertDatabaseCount('supplier_payments', 0);

        $p = PastDelivery::first();
        $this->assertEquals([24, 0, 0, 24, 150], [$p->delivered, $p->sold_qty, $p->sold_amount, $p->left_qty, $p->unit_price]);
        $this->assertSame('Chili oil', $p->commodity);
        $this->assertStringContainsString('Paper ref FM-08 #1', $p->notes);
        $this->assertStringContainsString('Rejected 2 kg', $p->notes);
        $this->assertSame('Bauang', Supplier::first()->address);
        $this->assertDatabaseHas('audit_logs', ['action' => 'past_delivery']);
    }

    public function test_receiving_on_or_after_the_start_date_moves_stock_normally()
    {
        $this->start('2026-12-01');
        $this->receiving('2026-12-01')->assertSessionHasNoErrors();
        $this->receiving('2026-12-05')->assertSessionHasNoErrors();

        $this->assertEquals(48, Product::first()->stock);
        $this->assertSame(2, \App\Models\Receiving::count());
        $this->assertSame(0, PastDelivery::count());
    }

    public function test_sale_pullout_and_adjustment_before_the_start_date_are_refused()
    {
        $this->start('2026-12-01');
        $this->receiving('2026-12-02')->assertSessionHasNoErrors();
        $p = Product::first();
        $msg = 'Dated before the system start date. Keep it in Excel.';

        $this->post('/sale-save', ['sale_date' => '2026-11-30', 'payment_mode' => 'cash', 'items' => [['name' => 'Chili oil', 'quantity' => 1]]])
            ->assertSessionHasErrors(['sale_date' => $msg]);
        $this->post('/sale-multi-save', ['sale_date' => '2026-11-30', 'rows' => [['buyer_name' => 'Ana', 'name' => 'Chili oil', 'quantity' => 1, 'payment_mode' => 'cash']]])
            ->assertSessionHasErrors(['sale_date' => $msg]);
        $this->post('/pull-out', ['pullout_date' => '2026-11-30', 'product_id' => $p->id, 'quantity' => 1, 'reason' => 'x'])
            ->assertSessionHasErrors(['pullout_date' => $msg]);
        $this->post('/stock-adjust', ['adjust_date' => '2026-11-30', 'product_id' => $p->id, 'action' => 'remove', 'quantity' => 1, 'category' => 'Damaged', 'reason' => 'x'])
            ->assertSessionHasErrors(['adjust_date' => $msg]);

        $this->assertEquals(24, $p->fresh()->stock);
        $this->assertSame(0, \App\Models\Sale::count());

        // on the start date they work
        $this->post('/sale-save', ['sale_date' => '2026-12-01', 'payment_mode' => 'cash', 'items' => [['name' => 'Chili oil', 'quantity' => 1]]])->assertSessionHasNoErrors();
        $this->post('/pull-out', ['pullout_date' => '2026-12-01', 'product_id' => $p->id, 'quantity' => 1, 'reason' => 'x'])->assertSessionHasNoErrors();
        $this->post('/stock-adjust', ['adjust_date' => '2026-12-01', 'product_id' => $p->id, 'action' => 'remove', 'quantity' => 1, 'category' => 'Damaged', 'reason' => 'x'])->assertSessionHasNoErrors();
        $this->assertEquals(21, $p->fresh()->stock);
    }

    public function test_existing_rows_can_still_be_viewed_and_edited()
    {
        $this->receiving('2026-11-20')->assertSessionHasNoErrors();
        $r = \App\Models\Receiving::first();
        $this->start('2026-12-01');

        $this->get('/receiving-view/' . $r->id)->assertOk();
        $this->get('/receiving-edit/' . $r->id)->assertOk();
        $this->get('/report-weekly-inventory?month=2026-11')->assertOk();
    }
}
