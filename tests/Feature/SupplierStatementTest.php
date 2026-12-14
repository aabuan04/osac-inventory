<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierStatementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());

        // Two deliveries of the same oil (24 + 10), one other product, one sale of 30, one pull out of 2
        $this->post('/receiving-save', ['supplier_name' => 'MP Enterprise', 'address' => 'Bauang', 'received_date' => '2026-02-05', 'terms' => 'consignment',
            'items' => [['name' => 'Chili Garlic Oil', 'quantity' => 24, 'unit' => 'bottle', 'unit_price' => 150, 'sale_price' => 180],
                        ['name' => 'Hot Sauce', 'quantity' => 6, 'unit' => 'bottle', 'unit_price' => 50, 'sale_price' => 80]]])->assertSessionHasNoErrors();
        $this->post('/receiving-save', ['supplier_name' => 'MP Enterprise', 'received_date' => '2026-03-05', 'terms' => 'consignment',
            'items' => [['name' => 'Chili Garlic Oil', 'quantity' => 10, 'unit' => 'bottle', 'unit_price' => 150, 'sale_price' => 180]]])->assertSessionHasNoErrors();
        $this->post('/receiving-save', ['supplier_name' => 'Other Sup', 'received_date' => '2026-02-05', 'terms' => 'cod',
            'items' => [['name' => 'Honey', 'quantity' => 5, 'unit' => 'jar', 'unit_price' => 100, 'sale_price' => 150]]])->assertSessionHasNoErrors();
        $this->post('/sale-save', ['sale_date' => '2026-04-01', 'payment_mode' => 'cash', 'buyer_name' => 'Ana',
            'items' => [['name' => 'Chili Garlic Oil', 'quantity' => 30], ['name' => 'Hot Sauce', 'quantity' => 2]]])->assertSessionHasNoErrors();
        $oil = Product::where('name', 'Chili Garlic Oil')->first();
        $this->post('/pull-out', ['pullout_date' => '2026-05-01', 'product_id' => $oil->id, 'quantity' => 2, 'reason' => 'Pulled out'])->assertSessionHasNoErrors();
    }

    public function test_one_row_per_product_with_totals_that_match_the_control_sheet()
    {
        $id = Supplier::where('name', 'MP Enterprise')->first()->id;
        $r = $this->get('/report-supplier-statement?supplier_id=' . $id)->assertOk()->assertSee('Supplier name:')->viewData('report');

        $this->assertCount(2, $r['rows']);
        $oil = collect($r['rows'])->firstWhere('product', 'Chili Garlic Oil');
        $this->assertEquals([34, 30, 5400, 2], [$oil['quantity'], $oil['sold'], $oil['sales'], $oil['ending']]);
        $this->assertEquals(180, $oil['price']);
        $sauce = collect($r['rows'])->firstWhere('product', 'Hot Sauce');
        $this->assertEquals([6, 2, 160, 4], [$sauce['quantity'], $sauce['sold'], $sauce['sales'], $sauce['ending']]);
        $this->assertEquals(5560, $r['total_sales']);

        $sheet = $this->get('/report-control-sheet?supplier_id=' . $id)->viewData('report');
        $this->assertEquals($sheet['total_sales'], $r['total_sales']);
    }

    public function test_history_records_are_included_and_other_suppliers_are_not()
    {
        $this->post('/supplier-record-save', ['supplier_name' => 'MP Enterprise', 'delivery_date' => '2026-01-10', 'commodity' => 'Chili Garlic Oil', 'unit' => 'bottle',
            'delivered' => 10, 'unit_price' => 150, 'sold_qty' => 8, 'sold_amount' => 1440, 'left_qty' => 2])->assertSessionHasNoErrors();
        $id = Supplier::where('name', 'MP Enterprise')->first()->id;
        $r = $this->get('/report-supplier-statement?supplier_id=' . $id)->viewData('report');
        $oil = collect($r['rows'])->firstWhere('product', 'Chili Garlic Oil');
        $this->assertEquals([44, 38, 6840, 4], [$oil['quantity'], $oil['sold'], $oil['sales'], $oil['ending']]);

        $other = Supplier::where('name', 'Other Sup')->first()->id;
        $o = $this->get('/report-supplier-statement?supplier_id=' . $other)->viewData('report');
        $this->assertCount(1, $o['rows']);
        $this->assertSame('Honey', $o['rows'][0]['product']);
    }

    public function test_print_excel_and_menu_work()
    {
        $id = Supplier::where('name', 'MP Enterprise')->first()->id;
        $this->get('/report-supplier-statement')->assertOk()->assertSee('Supplier Statement');
        $this->get('/report-supplier-statement-print?supplier_id=' . $id)->assertOk()->assertSee('SUPPLIER STATEMENT')->assertSee('MP Enterprise')->assertSee('Ending quantity')->assertSee('Back to Supplier Statement');
        $res = $this->get('/report-supplier-statement-excel?supplier_id=' . $id)->assertOk();
        $this->assertStringStartsWith('PK', file_get_contents($res->baseResponse->getFile()->getPathname()));
    }
}
