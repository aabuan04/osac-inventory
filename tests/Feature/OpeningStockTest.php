<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OpeningStockTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
    }

    private function start($date = '2026-12-14')
    {
        $this->post('/system-settings', ['start_date' => $date])->assertSessionHasNoErrors();
    }

    public function test_page_asks_for_the_start_date_first()
    {
        $this->get('/opening-stock')->assertOk()->assertSee('Set the');
        $this->post('/opening-stock', ['rows' => [['name' => 'Rice', 'unit' => 'sack', 'quantity' => 5, 'unit_price' => 50]]])->assertSessionHasErrors('rows');
        $this->assertSame(0, Product::count());
    }

    public function test_many_products_are_saved_as_opening_movements_on_the_start_date()
    {
        $this->start();
        $this->get('/opening-stock')->assertOk()->assertSee('Dec 14, 2026');

        $this->post('/opening-stock', ['rows' => [
            ['name' => 'Chili oil', 'unit' => 'bottle', 'quantity' => 4, 'unit_price' => 50],
            ['name' => 'Sukang Bacnotan', 'unit' => 'liter', 'quantity' => 12.5, 'unit_price' => 50],
            ['name' => '', 'unit' => '', 'quantity' => ''],
        ]])->assertSessionHasNoErrors();

        $this->assertSame(2, Product::count());
        $this->assertEquals(12.5, Product::where('name', 'Sukang Bacnotan')->first()->stock);
        $m = StockMovement::where('type', 'opening')->get();
        $this->assertCount(2, $m);
        $this->assertSame('2026-12-14', substr($m[0]->movement_date, 0, 10));
        $this->assertSame(2, \App\Models\AuditLog::where('action', 'opening_stock')->count());

        // it is part of the ledger: stock on hand shows in the weekly report ending
        $r = $this->get('/report-weekly-inventory?month=2026-12')->assertOk()->viewData('report');
        $row = collect($r['rows'])->firstWhere('product', 'Sukang Bacnotan');
        $this->assertEquals(12.5, $row['weeks'][1]['ending']);
        $this->assertEquals(0, $row['weeks'][0]['ending']);
    }

    public function test_product_with_any_movement_is_refused_and_nothing_is_saved()
    {
        $this->start('2026-12-01');
        $this->post('/receiving-save', ['supplier_name' => 'X', 'received_date' => '2026-12-02', 'terms' => 'cod',
            'items' => [['name' => 'Rice', 'quantity' => 10, 'unit' => 'sack', 'unit_price' => 50]]])->assertSessionHasNoErrors();

        $this->post('/opening-stock', ['rows' => [
            ['name' => 'Soy', 'unit' => 'kg', 'quantity' => 3, 'unit_price' => 50],
            ['name' => 'rice', 'unit' => 'sack', 'quantity' => 5, 'unit_price' => 50],
        ]])->assertSessionHasErrors('rows');

        $this->assertSame(1, Product::count());   // Soy was not kept
        $this->assertSame(0, StockMovement::where('type', 'opening')->count());
    }

    public function test_second_save_for_the_same_product_is_refused_and_bad_rows_are_reported()
    {
        $this->start();
        $this->post('/opening-stock', ['rows' => [['name' => 'Rice', 'unit' => 'sack', 'quantity' => 5, 'unit_price' => 50]]])->assertSessionHasNoErrors();
        $this->post('/opening-stock', ['rows' => [['name' => 'Rice', 'unit' => 'sack', 'quantity' => 6, 'unit_price' => 50]]])->assertSessionHasErrors('rows');
        $this->assertEquals(5, Product::first()->stock);

        $this->post('/opening-stock', ['rows' => [['name' => 'Corn', 'unit' => '', 'quantity' => 1, 'unit_price' => 50]]])->assertSessionHasErrors('rows.0.unit');
        $this->post('/opening-stock', ['rows' => [['name' => 'Corn', 'unit' => 'kg', 'quantity' => 0, 'unit_price' => 50]]])->assertSessionHasErrors('rows.0.quantity');
        $this->post('/opening-stock', ['rows' => [['name' => 'Corn', 'unit' => 'kg', 'quantity' => 1, 'unit_price' => 50], ['name' => 'CORN', 'unit' => 'kg', 'quantity' => 2, 'unit_price' => 50]]])->assertSessionHasErrors('rows');
        $this->post('/opening-stock', ['rows' => []])->assertSessionHasErrors('rows');
        $this->assertSame(1, Product::count());
    }
}
