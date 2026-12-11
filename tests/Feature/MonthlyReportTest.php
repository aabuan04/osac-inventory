<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonthlyReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $u = User::factory()->create();
        $u->is_admin = true;
        $u->save();
        $this->actingAs($u);

        $this->post('/receiving-save', ['supplier_name' => 'S', 'received_date' => '2026-11-20', 'terms' => 'cod',
            'items' => [['name' => 'Rice', 'quantity' => 50, 'unit' => 'sack', 'unit_price' => 50, 'sale_price' => 100]]])->assertSessionHasNoErrors();
        $this->post('/opening-cash', ['date' => '2026-12-01', 'amount' => 1000])->assertSessionHasNoErrors();
        // before the month: credit 300
        $this->post('/sale-save', ['sale_date' => '2026-11-25', 'payment_mode' => 'credit', 'buyer_name' => 'Ben',
            'items' => [['name' => 'Rice', 'quantity' => 3]]])->assertSessionHasNoErrors();
        // in the month
        $this->post('/sale-save', ['sale_date' => '2026-12-02', 'payment_mode' => 'cash', 'buyer_name' => 'Ana',
            'items' => [['name' => 'Rice', 'quantity' => 2]]])->assertSessionHasNoErrors();   // +200 cash
        $this->post('/sale-save', ['sale_date' => '2026-12-02', 'payment_mode' => 'credit', 'buyer_name' => 'Ben',
            'items' => [['name' => 'Rice', 'quantity' => 1]]])->assertSessionHasNoErrors();   // credit +100
        $this->post('/sale-save', ['sale_date' => '2026-12-03', 'payment_mode' => 'gcash', 'buyer_name' => 'Cai',
            'items' => [['name' => 'Rice', 'quantity' => 1]]])->assertSessionHasNoErrors();   // gcash 100, no cash
        $this->post('/expense-save', ['date' => '2026-12-03', 'category' => 'Fuel', 'description' => 'Trip', 'amount' => 150, 'method' => 'cash'])->assertSessionHasNoErrors();
        $this->post('/cash-advance-save', ['date' => '2026-12-04', 'name' => 'Staff', 'amount' => 500, 'purpose' => 'x'])->assertSessionHasNoErrors();
    }

    public function test_monthly_rows_totals_and_running_balance()
    {
        $r = $this->get('/report-monthly?month=2026-12')->assertOk()->viewData('report');

        $this->assertCount(5, $r['rows']);
        $t = $r['total'];
        $this->assertEquals(300, $t['cash_sales']);   // 200 cash + 100 gcash
        $this->assertEquals(100, $t['credit_sales']);
        $this->assertEquals(400, $t['total_sales']);
        $this->assertEquals(150, $t['payments']);
        $this->assertEquals(500, $t['borrowed']);
        // credit: 300 before the month + 100 in the month
        $this->assertEquals(400, $t['credit_balance']);
        $this->assertEquals(300, $r['beginning_credit']);
        // cash: 1000 + 200 - 150 - 500 = 550 (gcash is not cash)
        $this->assertEquals(550, $t['running']);
        $this->assertEquals(550, end($r['rows'])['running']);
        $this->assertEquals(1000, $r['beginning_cash']);
    }

    public function test_void_sale_is_left_out_and_month_filter_works()
    {
        $sale = \App\Models\Sale::where('payment_mode', 'cash')->first();
        $this->post('/sale-void/' . $sale->id, ['void_reason' => 'wrong'])->assertSessionHasNoErrors();
        $r = $this->get('/report-monthly?month=2026-12')->viewData('report');
        $this->assertCount(4, $r['rows']);
        $this->assertEquals(350, $r['total']['running']);
        $this->assertCount(1, $this->get('/report-monthly?month=2026-11')->viewData('report')['rows']);
    }

    public function test_excel_export_is_a_valid_workbook()
    {
        $res = $this->get('/report-monthly-excel?month=2026-12')->assertOk();
        $file = $res->baseResponse->getFile()->getPathname();
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($file) === true);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $this->assertNotFalse($sheet);
        $this->assertStringContainsString('TOTAL', $sheet);
        $this->assertStringContainsString('Running Balance Cash Only', $sheet);
        $this->assertNotFalse(simplexml_load_string($sheet));
        $this->assertStringContainsString('550', $sheet);
    }

    public function test_print_page_leaves_paper_size_to_the_print_window()
    {
        $this->get('/report-monthly-print?month=2026-12')->assertOk()->assertSee('TOTAL')->assertSee('Back to Monthly Report');
        $this->assertDoesNotMatchRegularExpression('/@page[^}]*\\bsize\\s*:/', $this->get('/report-monthly-print?month=2026-12')->getContent());
        $this->get('/report-monthly?month=bad')->assertOk();
    }
}
