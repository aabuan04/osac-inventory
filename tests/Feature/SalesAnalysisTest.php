<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesAnalysisTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());

        $this->post('/receiving-save', ['supplier_name' => 'Sup A', 'received_date' => '2026-12-01', 'terms' => 'cod', 'items' => [
            ['name' => 'Rice', 'quantity' => 100, 'unit' => 'sack', 'unit_price' => 60, 'sale_price' => 100, 'category' => 'Grains'],
            ['name' => 'Corn', 'quantity' => 50, 'unit' => 'sack', 'unit_price' => 20, 'sale_price' => 30, 'category' => 'Grains'],
        ]])->assertSessionHasNoErrors();
        $this->post('/receiving-save', ['supplier_name' => 'Sup B', 'received_date' => '2026-12-01', 'terms' => 'cod', 'items' => [
            ['name' => 'Soy', 'quantity' => 10, 'unit' => 'kg', 'unit_price' => 5, 'sale_price' => 9, 'category' => 'Beans'],
        ]])->assertSessionHasNoErrors();

        \App\Models\Product::whereIn('name', ['Rice', 'Corn'])->update(['category' => 'Grains']);
        \App\Models\Product::where('name', 'Soy')->update(['category' => 'Beans']);

        $sale = function ($date, $name, $qty) {
            $this->post('/sale-save', ['sale_date' => $date, 'payment_mode' => 'cash', 'buyer_name' => 'Ana', 'items' => [['name' => $name, 'quantity' => $qty]]])->assertSessionHasNoErrors();
        };
        $sale('2026-12-02', 'Rice', 10);   // 1000 sales, cost 600
        $sale('2026-12-03', 'Corn', 5);    // 150 sales, cost 100
        $sale('2026-11-15', 'Corn', 1);    // outside the period
    }

    public function test_by_product_has_margin_and_movement()
    {
        $v = $this->get('/report-sales-analysis?from=2026-12-01&to=2026-12-31&group=product')->assertOk()->viewData('rows');
        $by = collect($v)->keyBy('name');

        $this->assertEquals(1000, $by['Rice']['amount']);
        $this->assertEquals(600, $by['Rice']['cost']);
        $this->assertEquals(400, $by['Rice']['margin']);
        $this->assertEquals(40, $by['Rice']['margin_pct']);
        $this->assertEquals('Fast', $by['Rice']['movement']);
        $this->assertEquals('Slow', $by['Corn']['movement']);
        $this->assertEquals('Dead', $by['Soy']['movement']);
        $this->assertArrayNotHasKey('supplier', $by['Rice']);
        $this->assertEquals(5, $by['Corn']['qty']);   // the November sale is not counted
    }

    public function test_by_category_and_total_and_legacy_supplier_filter_falls_back()
    {
        $r = $this->get('/report-sales-analysis?from=2026-12-01&to=2026-12-31&group=category')->assertOk();
        $rows = collect($r->viewData('rows'))->keyBy('name');
        $this->assertEquals(1150, $rows['Grains']['amount']);
        $this->assertEquals(450, $rows['Grains']['margin']);
        $this->assertEquals(0, $rows['Beans']['amount']);
        $this->assertEquals(1150, $r->viewData('total')['amount']);

        $legacy = $this->get('/report-sales-analysis?from=2026-12-01&to=2026-12-31&group=supplier')->assertOk();
        $this->assertSame('product', $legacy->viewData('group'));
        $this->assertEquals(1150, $legacy->viewData('total')['amount']);
    }

    public function test_void_sale_is_left_out_and_bad_input_is_safe()
    {
        $sale = \App\Models\Sale::where('sale_date', 'like', '2026-12-02%')->first();
        $this->post('/sale-void/' . $sale->id, ['void_reason' => 'x'])->assertSessionHasNoErrors();
        $this->assertEquals(150, $this->get('/report-sales-analysis?from=2026-12-01&to=2026-12-31')->viewData('total')['amount']);
        $this->get('/report-sales-analysis?from=zzz&to=&group=hack')->assertOk();
        $this->get('/report-sales-analysis?from=2026-12-31&to=2026-12-01')->assertOk();   // swapped dates
    }

    public function test_excel_export()
    {
        $file = $this->get('/report-sales-excel?from=2026-12-01&to=2026-12-31&group=product')->assertOk()->baseResponse->getFile()->getPathname();
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($file) === true);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $this->assertNotFalse(simplexml_load_string($sheet));
        $this->assertStringContainsString('Rice', $sheet);
        $this->assertStringContainsString('TOTAL', $sheet);
    }

    public function test_print_page_is_plain()
    {
        $this->get('/report-sales-print?from=2026-12-01&to=2026-12-31&group=product')
            ->assertOk()->assertSee('Rice')->assertSee('Back to Sales Analysis')->assertDontSee('badge', false);
        $this->get('/report-sales-print?group=supplier')->assertOk();
    }
}
