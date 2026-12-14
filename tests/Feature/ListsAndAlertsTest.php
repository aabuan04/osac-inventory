<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ListsAndAlertsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
        $this->post('/receiving-save', ['supplier_name' => 'Sup', 'received_date' => '2026-10-01', 'terms' => 'cod', 'paper_ref' => 'R-1',
            'items' => [['name' => 'Rice', 'quantity' => 1000, 'unit' => 'sack', 'unit_price' => 50, 'sale_price' => 100]]])->assertSessionHasNoErrors();
    }

    private function sell($date, $mode = 'cash', $buyer = 'Ana', $ref = null)
    {
        $this->post('/sale-save', ['sale_date' => $date, 'payment_mode' => $mode, 'buyer_name' => $buyer, 'paper_ref' => $ref,
            'items' => [['name' => 'Rice', 'quantity' => 1]]])->assertSessionHasNoErrors();

        return Sale::latest('id')->first();
    }

    public function test_sales_list_is_paged_by_50_and_filters_work()
    {
        for ($i = 1; $i <= 55; $i++) {
            $this->sell('2026-11-' . str_pad(($i % 28) + 1, 2, '0', STR_PAD_LEFT), 'cash', 'Ana');
        }
        $this->sell('2026-12-05', 'credit', 'Ben', 'REF-9');

        $r = $this->get('/sale-list')->assertOk();
        $this->assertCount(50, $r->viewData('sales'));
        $this->assertEquals(56, $r->viewData('sales')->total());
        $this->assertCount(6, $this->get('/sale-list?page=2')->viewData('sales'));

        $this->assertEquals(1, $this->get('/sale-list?mode=credit')->viewData('sales')->total());
        $this->assertEquals(1, $this->get('/sale-list?q=REF-9')->viewData('sales')->total());
        $this->assertEquals(1, $this->get('/sale-list?from=2026-12-01&to=2026-12-31')->viewData('sales')->total());
        $this->assertEquals(1, $this->get('/sale-list?status=unpaid')->viewData('sales')->total());
        $this->get('/sale-list?from=bad&mode=zzz&status=zzz')->assertOk();
    }

    public function test_receiving_list_filters_and_totals()
    {
        $r = $this->get('/receiving-list')->assertOk();
        $this->assertEquals(1, $r->viewData('receivings')->total());
        $this->assertEquals(50000, $r->viewData('receivings')->first()->items_total);
        $this->assertEquals(1, $this->get('/receiving-list?terms=cod&from=2026-10-01&to=2026-10-31')->viewData('receivings')->total());
        $this->assertEquals(0, $this->get('/receiving-list?terms=consignment')->viewData('receivings')->total());
        $this->assertEquals(0, $this->get('/receiving-list?status=void')->viewData('receivings')->total());
        $this->assertEquals(1, $this->get('/receiving-list?q=R-1')->viewData('receivings')->total());
    }

    public function test_product_list_filters()
    {
        Product::create(['product_code' => 'E1', 'name' => 'Empty', 'category' => 'Misc', 'unit' => 'pc', 'stock' => 0, 'unit_price' => 1, 'sales_unit_price' => 2, 'reorder_level' => 5]);
        Product::create(['product_code' => 'N1', 'name' => 'Neg', 'category' => 'Misc', 'unit' => 'pc', 'stock' => -3, 'unit_price' => 1, 'sales_unit_price' => 2, 'reorder_level' => 5]);

        $productsPage = $this->get('/all-product')
            ->assertOk()
            ->assertSee('table-actions-nowrap', false);
        $this->assertEquals(3, $productsPage->viewData('products')->total());
        $this->assertEquals(2, $this->get('/all-product?category=Misc')->viewData('products')->total());
        $this->assertEquals(1, $this->get('/all-product?stock=negative')->viewData('products')->total());
        $this->assertEquals(1, $this->get('/all-product?stock=out')->viewData('products')->total());
        $this->assertEquals(2, $this->get('/all-product?stock=low')->viewData('products')->total());
        $this->assertEquals(1, $this->get('/all-product?q=Rice')->viewData('products')->total());
    }

    public function test_dashboard_lists_credit_older_than_30_days()
    {
        $old = $this->sell(date('Y-m-d', strtotime('-45 days')), 'credit', 'Old Buyer');
        $this->sell(date('Y-m-d', strtotime('-5 days')), 'credit', 'New Buyer');
        $paid = $this->sell(date('Y-m-d', strtotime('-60 days')), 'credit', 'Paid Buyer');
        $this->post('/sale-payment/' . $paid->id, ['amount' => 100, 'method' => 'cash', 'paid_date' => date('Y-m-d')])->assertSessionHasNoErrors();

        $r = $this->get('/dashboard')->assertOk();
        $this->assertCount(1, $r->viewData('oldCredit'));
        $this->assertEquals(100, $r->viewData('oldCreditTotal'));
        $r->assertSee('older than 30 days');
    }

    public function test_inventory_report_query_count_does_not_grow_with_products()
    {
        $count = function () {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get('/report-inventory')->assertOk();

            return count(DB::getQueryLog());
        };

        $before = $count();
        for ($i = 0; $i < 30; $i++) {
            $this->post('/receiving-save', ['supplier_name' => 'Sup', 'received_date' => '2026-11-01', 'terms' => 'cod',
                'items' => [['name' => 'Item ' . $i, 'quantity' => 5, 'unit' => 'pc', 'unit_price' => 1, 'sale_price' => 2]]])->assertSessionHasNoErrors();
        }
        $after = $count();

        $this->assertLessThanOrEqual($before + 2, $after);
    }
}
