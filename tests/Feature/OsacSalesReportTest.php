<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OsacSalesReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());

        $this->post('/receiving-save', ['supplier_name' => 'Sup A', 'received_date' => '2026-11-20', 'terms' => 'cod', 'items' => [
            ['name' => 'Rice', 'quantity' => 100, 'unit' => 'sack', 'unit_price' => 50, 'sale_price' => 100],
        ]])->assertSessionHasNoErrors();
        $this->post('/receiving-save', ['supplier_name' => 'Sup B', 'received_date' => '2026-11-20', 'terms' => 'cod', 'items' => [
            ['name' => 'Soy', 'quantity' => 100, 'unit' => 'kg', 'unit_price' => 5, 'sale_price' => 9],
        ]])->assertSessionHasNoErrors();

        $sale = function ($date, $buyer, $name, $qty) {
            $this->post('/sale-save', ['sale_date' => $date, 'payment_mode' => 'cash', 'buyer_name' => $buyer,
                'items' => [['name' => $name, 'quantity' => $qty]]])->assertSessionHasNoErrors();
        };
        $sale('2026-12-02', 'Ana', 'Rice', 2);
        $sale('2026-12-02', 'Ben', 'Rice', 3);   // same day, same product -> one row, volume 5
        $sale('2026-12-02', 'Ben', 'Soy', 10);
        $sale('2026-12-05', 'Ana', 'Rice', 1);
        $sale('2026-11-28', 'Ana', 'Rice', 4);   // other month
    }

    public function test_rows_are_grouped_per_day_and_product_without_supplier_allocation()
    {
        $r = $this->get('/report-osac-sales?month=2026-12')->assertOk()->viewData('report');

        $this->assertCount(3, $r['rows']);
        $this->assertSame('', $r['rows'][0]['enterprise']);
        $this->assertEquals(5, $r['rows'][0]['volume']);
        $this->assertEquals(500, $r['rows'][0]['sales']);
        $this->assertSame('', $r['rows'][1]['enterprise']);
        $this->assertEquals(90, $r['rows'][1]['sales']);
        $this->assertEquals(690, $r['total_sales']);
    }

    public function test_void_sale_is_left_out()
    {
        $sale = \App\Models\Sale::where('sale_date', '2026-12-05')->first();
        $this->post('/sale-void/' . $sale->id, ['void_reason' => 'wrong entry']);
        $r = $this->get('/report-osac-sales?month=2026-12')->viewData('report');

        $this->assertEquals(590, $r['total_sales']);
    }

    public function test_print_and_excel_work()
    {
        $this->get('/report-osac-sales-print?month=2026-12')->assertOk()
            ->assertSee('MONTHLY SALES REPORT')->assertSee('Enterprise Name')->assertSee('Back to Monthly Sales Report');
        $res = $this->get('/report-osac-sales-excel?month=2026-12')->assertOk();
        $this->assertStringStartsWith('PK', file_get_contents($res->baseResponse->getFile()->getPathname()));
        $this->get('/report-osac-sales?month=bad')->assertOk();
    }

    public function test_pull_out_lowers_stock_and_shows_in_remarks()
    {
        $rice = \App\Models\Product::where('name', 'Rice')->first();
        $before = (float) $rice->stock;

        $this->post('/pull-out', ['pullout_date' => '2026-12-06', 'product_id' => $rice->id, 'quantity' => 4, 'reason' => 'Returned to supplier'])
            ->assertSessionHasNoErrors();

        $this->assertEquals($before - 4, (float) $rice->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', ['product_id' => $rice->id, 'type' => 'pullout', 'quantity' => -4]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'pullout']);

        $r = $this->get('/report-osac-sales?month=2026-12')->viewData('report');
        $this->assertCount(4, $r['rows']);
        $row = collect($r['rows'])->firstWhere('date', '2026-12-06');
        $this->assertEquals(4, $row['volume']);
        $this->assertSame('Pull out - Returned to supplier', $row['remarks']);
        $this->assertEquals(690, $r['total_sales']);
        $this->get('/report-osac-sales?month=2026-12')->assertSee('Pull out - Returned to supplier');
        $this->get('/report-osac-sales-excel?month=2026-12')->assertOk();
        $this->get('/pull-out')->assertOk()->assertSee('Returned to supplier');
    }

    public function test_pull_out_cannot_exceed_stock_and_needs_reason()
    {
        $rice = \App\Models\Product::where('name', 'Rice')->first();
        $this->post('/pull-out', ['product_id' => $rice->id, 'quantity' => 9999, 'reason' => 'x'])->assertSessionHasErrors();
        $this->post('/pull-out', ['product_id' => $rice->id, 'quantity' => 1, 'reason' => ''])->assertSessionHasErrors('reason');
        $this->assertDatabaseMissing('stock_movements', ['type' => 'pullout']);
    }
}
