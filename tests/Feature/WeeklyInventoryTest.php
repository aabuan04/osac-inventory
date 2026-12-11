<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WeeklyInventoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());

        $this->post('/receiving-save', ['supplier_name' => 'Sup A', 'received_date' => '2026-09-20', 'terms' => 'cod', 'items' => [
            ['name' => 'Rice', 'quantity' => 100, 'unit' => 'sack', 'unit_price' => 50, 'sale_price' => 100],
        ]])->assertSessionHasNoErrors();
        $sale = function ($date, $qty) {
            $this->post('/sale-save', ['sale_date' => $date, 'payment_mode' => 'cash', 'buyer_name' => 'Ana',
                'items' => [['name' => 'Rice', 'quantity' => $qty]]])->assertSessionHasNoErrors();
        };
        $sale('2026-10-02', 10);   // week 1
        $sale('2026-10-09', 5);    // week 2
        $this->post('/receiving-save', ['supplier_name' => 'Sup A', 'received_date' => '2026-10-16', 'terms' => 'cod', 'items' => [
            ['name' => 'Rice', 'quantity' => 20, 'unit' => 'sack', 'unit_price' => 50, 'sale_price' => 100],
        ]])->assertSessionHasNoErrors();   // week 3
        $this->post('/pull-out', ['pullout_date' => '2026-10-23', 'product_id' => Product::first()->id, 'quantity' => 3, 'reason' => 'Returned'])
            ->assertSessionHasNoErrors();  // week 4
    }

    public function test_weekly_beginning_and_ending()
    {
        $r = $this->get('/report-weekly-inventory?month=2026-10')->assertOk()->viewData('report');

        $this->assertCount(5, $r['weeks']);
        $this->assertSame('2026-10-29', $r['weeks'][4]['from']);
        $this->assertSame('2026-10-31', $r['weeks'][4]['to']);

        $row = $r['rows'][0];
        $this->assertSame('Sup A', $row['enterprise']);
        $this->assertEquals([100, 90], [$row['weeks'][0]['beginning'], $row['weeks'][0]['ending']]);
        $this->assertEquals([90, 85], [$row['weeks'][1]['beginning'], $row['weeks'][1]['ending']]);
        $this->assertEquals([85, 105], [$row['weeks'][2]['beginning'], $row['weeks'][2]['ending']]);
        $this->assertEquals([105, 102], [$row['weeks'][3]['beginning'], $row['weeks'][3]['ending']]);
        $this->assertEquals([102, 102], [$row['weeks'][4]['beginning'], $row['weeks'][4]['ending']]);
        $this->assertEquals([20, 15, 3], [$row['received'], $row['sold'], $row['pulled']]);
    }

    public function test_other_month_and_print_and_excel()
    {
        // November: stock arrived on the 20th, so it shows
        $r = $this->get('/report-weekly-inventory?month=2026-09')->viewData('report');
        $this->assertEquals(100, $r['rows'][0]['received']);
        $this->assertEquals(0, $r['rows'][0]['weeks'][0]['beginning']);

        $this->get('/report-weekly-inventory-print?month=2026-10')->assertOk()->assertSee('INVENTORY REPORT')->assertSee('Back to Weekly Inventory');
        $res = $this->get('/report-weekly-inventory-excel?month=2026-10')->assertOk();
        $this->assertStringStartsWith('PK', file_get_contents($res->baseResponse->getFile()->getPathname()));
        $this->get('/report-weekly-inventory?month=bad')->assertOk();
    }
}
