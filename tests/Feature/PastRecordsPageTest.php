<?php

namespace Tests\Feature;

use App\Models\PastDelivery;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PastRecordsPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    private function add($supplier, $date, $commodity, $over = [])
    {
        $this->post('/past-delivery-save', $over + ['supplier_name' => $supplier, 'delivery_date' => $date, 'commodity' => $commodity,
            'unit' => 'kg', 'delivered' => 10, 'unit_price' => 50, 'sold_qty' => 10])->assertSessionHasNoErrors();

        return PastDelivery::orderByDesc('id')->first();
    }

    public function test_page_filters_by_search_month_and_status()
    {
        $this->add('Juliet Fruits', '2026-05-10', 'Mango');
        $this->add('Juliet Fruits', '2026-06-02', 'Avocado');
        $voided = $this->add('Boado Dried Fish', '2026-06-15', 'Daing');
        $this->post('/past-delivery-void/' . $voided->id, ['void_reason' => 'typo'])->assertSessionHasNoErrors();

        $all = $this->get('/past-deliveries')->assertOk();
        $this->assertSame(3, $all->viewData('rows')->total());
        $this->assertSame(['2026-06', '2026-05'], $all->viewData('months')->all());

        $this->assertSame(1, $this->get('/past-deliveries?q=avocado')->viewData('rows')->total());
        $this->assertSame(2, $this->get('/past-deliveries?q=juliet')->viewData('rows')->total());
        $this->assertSame(2, $this->get('/past-deliveries?month=2026-06')->viewData('rows')->total());
        $this->assertSame(1, $this->get('/past-deliveries?month=2026-06&status=active')->viewData('rows')->total());
        $this->assertSame(1, $this->get('/past-deliveries?month=2026-06&q=juliet')->viewData('rows')->total());
        $this->assertSame(1, $this->get('/past-deliveries?status=void')->viewData('rows')->total());
        $this->assertSame(0, $this->get('/past-deliveries?month=2026-06&q=mango')->viewData('rows')->total());
        // a bad month is ignored instead of breaking the page
        $this->assertSame(3, $this->get('/past-deliveries?month=abc')->viewData('rows')->total());
    }

    public function test_total_sales_do_not_count_voided_rows()
    {
        $this->add('A', '2026-06-01', 'Mango');                         // 10 x 50 = 500
        $v = $this->add('A', '2026-06-02', 'Avocado');                  // 500, voided below
        $this->post('/past-delivery-void/' . $v->id, ['void_reason' => 'typo']);

        $this->assertEquals(500, $this->get('/past-deliveries')->viewData('totalSales'));
    }

    public function test_page_links_to_the_old_record_form_and_the_form_is_pre_checked()
    {
        $this->get('/past-deliveries')->assertOk()->assertSee('+ Add past receiving')->assertSee('receiving-new?old=1', false);
        $this->get('/receiving-new?old=1')->assertOk()->assertSee('id="old_record" checked', false);
        $this->get('/receiving-new')->assertOk()->assertDontSee('id="old_record" checked', false);
    }

    public function test_edit_changes_the_record_and_writes_the_activity_log_without_touching_stock_or_money()
    {
        $row = $this->add('Juliet Fruits', '2026-06-02', 'Mango', ['delivered' => 52, 'sold_qty' => 21]);

        $this->get('/past-delivery-edit/' . $row->id)->assertOk()->assertSee('Mango');

        $this->post('/past-delivery-update/' . $row->id, ['supplier_name' => 'Juliet Fruits', 'delivery_date' => '2026-06-02', 'commodity' => 'Mango',
            'unit' => 'kg', 'delivered' => 25, 'unit_price' => 50, 'sold_qty' => 21, 'reason' => 'typed 52 instead of 25'])
            ->assertSessionHasNoErrors()->assertRedirect(route('past.index'));

        $row->refresh();
        $this->assertEquals([25, 1050, 4], [$row->delivered, $row->sold_amount, $row->left_qty]);

        $log = \App\Models\AuditLog::where('action', 'edit')->where('model', 'PastDelivery')->first();
        $this->assertNotNull($log);
        $this->assertSame('typed 52 instead of 25', $log->reason);
        $this->assertEquals(52, $log->old_values['delivered']);
        $this->assertEquals(25, $log->new_values['delivered']);

        $this->assertSame(0, Product::count());
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseCount('receivings', 0);
        $this->assertDatabaseCount('supplier_payments', 0);
    }

    public function test_edit_needs_a_reason_for_real_changes_but_not_for_notes_or_unit_only()
    {
        $row = $this->add('Juliet Fruits', '2026-06-02', 'Mango');
        $same = ['supplier_name' => 'Juliet Fruits', 'delivery_date' => '2026-06-02', 'commodity' => 'Mango', 'unit' => 'kg',
            'delivered' => 10, 'unit_price' => 50, 'sold_qty' => 10, 'sold_amount' => 500, 'left_qty' => 0];

        $this->post('/past-delivery-update/' . $row->id, ['unit_price' => 60] + $same)->assertSessionHasErrors('reason');
        $this->assertEquals(50, $row->fresh()->unit_price);

        $this->post('/past-delivery-update/' . $row->id, ['notes' => 'paid June 4'] + $same)->assertSessionHasNoErrors();
        $this->assertSame('paid June 4', $row->fresh()->notes);

        $this->post('/past-delivery-update/' . $row->id, ['unit' => 'kilo', 'notes' => 'paid June 4'] + $same)->assertSessionHasNoErrors();
        $this->assertSame('kilo', $row->fresh()->unit);
    }

    public function test_edit_keeps_the_same_number_checks_and_can_change_the_supplier()
    {
        $row = $this->add('Juliet Fruits', '2026-06-02', 'Mango');
        $base = ['supplier_name' => 'Juliet Fruits', 'delivery_date' => '2026-06-02', 'commodity' => 'Mango', 'unit' => 'kg',
            'delivered' => 10, 'unit_price' => 50, 'sold_qty' => 10, 'reason' => 'fix'];

        $this->post('/past-delivery-update/' . $row->id, ['sold_qty' => 11] + $base)->assertSessionHasErrors('sold_qty');
        $this->post('/past-delivery-update/' . $row->id, ['delivery_date' => '2999-01-01'] + $base)->assertSessionHasErrors('delivery_date');
        $this->assertEquals(10, $row->fresh()->sold_qty);

        $this->post('/past-delivery-update/' . $row->id, ['supplier_name' => 'juliet fruits'] + $base)->assertSessionHasNoErrors();
        $this->assertSame(1, Supplier::count());   // same name in another letter case is the same supplier

        $this->post('/past-delivery-update/' . $row->id, ['supplier_name' => 'Boado Dried Fish'] + $base)->assertSessionHasNoErrors();
        $this->assertSame(2, Supplier::count());
        $this->assertSame('Boado Dried Fish', $row->fresh()->supplier->name);
    }

    public function test_a_voided_record_cannot_be_edited()
    {
        $row = $this->add('Juliet Fruits', '2026-06-02', 'Mango');
        $this->post('/past-delivery-void/' . $row->id, ['void_reason' => 'typo']);

        $this->get('/past-delivery-edit/' . $row->id)->assertRedirect(route('past.index'));
        $this->post('/past-delivery-update/' . $row->id, ['supplier_name' => 'Juliet Fruits', 'delivery_date' => '2026-06-02', 'commodity' => 'Mango',
            'unit' => 'kg', 'delivered' => 99, 'unit_price' => 50, 'sold_qty' => 10, 'reason' => 'x'])->assertSessionHasErrors('void');
        $this->assertEquals(10, $row->fresh()->delivered);
    }

    public function test_guests_cannot_open_the_pages()
    {
        auth()->logout();
        $this->get('/past-deliveries')->assertRedirect('/login');
        $this->get('/past-delivery-edit/1')->assertRedirect('/login');
        $this->post('/past-delivery-update/1', [])->assertRedirect('/login');
    }
}
