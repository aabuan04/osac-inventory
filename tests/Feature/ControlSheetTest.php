<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ControlSheetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());

        // Like the paper: 24 delivered, 10 pulled out, 10 sold, 4 pulled out
        $this->post('/receiving-save', ['supplier_name' => 'MP Enterprise', 'address' => 'Bauang', 'contact_no' => '0995', 'received_date' => '2026-02-05',
            'terms' => 'consignment', 'items' => [['name' => 'Chili Garlic Oil', 'quantity' => 24, 'unit' => 'bottle', 'unit_price' => 150, 'sale_price' => 180]]])->assertSessionHasNoErrors();
        $this->post('/receiving-save', ['supplier_name' => 'Other Sup', 'received_date' => '2026-02-05', 'terms' => 'cod',
            'items' => [['name' => 'Honey', 'quantity' => 5, 'unit' => 'jar', 'unit_price' => 100, 'sale_price' => 150]]])->assertSessionHasNoErrors();
        $oil = Product::where('name', 'Chili Garlic Oil')->first();
        $this->post('/pull-out', ['pullout_date' => '2026-03-04', 'product_id' => $oil->id, 'quantity' => 10, 'reason' => 'Pulled out'])->assertSessionHasNoErrors();
        $this->post('/sale-save', ['sale_date' => '2026-04-01', 'payment_mode' => 'cash', 'buyer_name' => 'Ana',
            'items' => [['name' => 'Chili Garlic Oil', 'quantity' => 10]]])->assertSessionHasNoErrors();
        $this->post('/pull-out', ['pullout_date' => '2026-06-08', 'product_id' => $oil->id, 'quantity' => 4, 'reason' => 'Pulled out'])->assertSessionHasNoErrors();
    }

    public function test_sheet_shows_delivered_without_attributing_sales()
    {
        $id = Supplier::where('name', 'MP Enterprise')->first()->id;
        $r = $this->get('/report-control-sheet?supplier_id=' . $id)->assertOk()->viewData('report');

        $this->assertCount(1, $r['rows']);
        $x = $r['rows'][0];
        $this->assertSame('Chili Garlic Oil', $x['commodity']);
        $this->assertEquals(24, $x['delivered']);
        $this->assertNull($x['sold']);
        $this->assertNull($x['sales']);
        $this->assertNull($x['left']);
        $this->assertEquals(0, $r['total_sales']);
    }

    public function test_left_before_all_pull_outs_and_print_excel()
    {
        $id = Supplier::where('name', 'Other Sup')->first()->id;
        $r = $this->get('/report-control-sheet?supplier_id=' . $id)->viewData('report');
        $this->assertEquals(5, $r['rows'][0]['delivered']);
        $this->assertNull($r['rows'][0]['sold']);
        $this->assertNull($r['rows'][0]['left']);

        $mp = Supplier::where('name', 'MP Enterprise')->first()->id;
        $this->get('/report-control-sheet-print?supplier_id=' . $mp)->assertOk()
            ->assertSee('INVENTORY CONTROL SHEET')->assertSee('MP Enterprise')->assertSee('Inventoried by')->assertSee('Back to Inventory Control Sheet');
        $res = $this->get('/report-control-sheet-excel?supplier_id=' . $mp)->assertOk();
        $this->assertStringStartsWith('PK', file_get_contents($res->baseResponse->getFile()->getPathname()));
        $this->get('/report-control-sheet')->assertOk();
    }
}
