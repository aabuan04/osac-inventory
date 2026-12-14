<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartialPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
        Product::create([
            'product_code' => 'A', 'name' => 'Rice', 'category' => 'General',
            'stock' => 100, 'unit_price' => 5, 'sales_unit_price' => 10,
        ]);
    }

    private function creditData($quantity, array $extra = [])
    {
        return $extra + [
            'sale_date' => '2026-12-01', 'payment_mode' => 'credit', 'buyer_name' => 'Ana',
            'items' => [['name' => 'Rice', 'quantity' => $quantity]],
        ];
    }

    private function creditSale($quantity)
    {
        $this->post('/sale-save', $this->creditData($quantity))->assertSessionHasNoErrors();

        return Sale::latest('id')->first();
    }

    private function pay(Sale $sale, $amount, $date = '2026-12-02', $method = 'cash')
    {
        return $this->post('/sale-payment/' . $sale->id, ['amount' => $amount, 'method' => $method, 'paid_date' => $date]);
    }

    public function test_partial_then_full_payment()
    {
        $sale = $this->creditSale(10);

        $this->pay($sale, 40)->assertSessionHasNoErrors();
        $this->assertEquals('partial', $sale->fresh()->status);
        $this->assertEquals(60, $sale->fresh()->balance());

        $this->pay($sale, 60.01)->assertSessionHasErrors('amount');
        $this->pay($sale, 60, '2026-12-03', 'gcash')->assertSessionHasNoErrors();
        $this->assertEquals('paid', $sale->fresh()->status);
        $this->assertEquals('gcash', $sale->fresh()->paid_via);
        $this->pay($sale, 1)->assertSessionHasErrors('amount');

        $this->assertEquals(2, SalePayment::count());
        $this->assertEquals(2, AuditLog::where('action', 'payment')->count());
    }

    public function test_cash_report_and_dashboard_count_each_payment_on_its_date()
    {
        $sale = $this->creditSale(10);
        $this->pay($sale, 40, '2026-12-02');
        $this->pay($sale, 25, date('Y-m-d'));

        $report = $this->get('/report-daily?date=2026-12-02');
        $this->assertEquals(40, $report->viewData('creditCash'));
        $this->assertEquals(40, $report->viewData('totalCash'));
        $this->assertEquals(35, $report->viewData('unpaidCredit'));

        $dashboard = $this->get('/dashboard');
        $this->assertEquals(25, $dashboard->viewData('cashToday'));
        $this->assertEquals(35, $dashboard->viewData('unpaidCredit'));
        $this->assertEquals(1, $dashboard->viewData('unpaidCount'));
    }

    public function test_voiding_a_payment_brings_back_the_balance()
    {
        $sale = $this->creditSale(10);
        $this->pay($sale, 100);
        $payment = SalePayment::first();

        $this->post('/sale-void/' . $sale->id, ['void_reason' => 'x'])->assertSessionHasErrors('void_reason');
        $this->post('/payment-void/' . $payment->id)->assertSessionHasErrors('void_reason');
        $this->post('/payment-void/' . $payment->id, ['void_reason' => 'Wrong sale'])->assertSessionHasNoErrors();

        $this->assertEquals('unpaid', $sale->fresh()->status);
        $this->assertEquals(100, $sale->fresh()->balance());
        $this->assertEquals(0, $this->get('/report-daily?date=2026-12-02')->viewData('creditCash'));

        $this->post('/sale-void/' . $sale->id, ['void_reason' => 'Cancelled'])->assertSessionHasNoErrors();
        $this->assertEquals('void', $sale->fresh()->status);
        $this->pay($sale, 1)->assertSessionHasErrors('amount');
    }

    public function test_editing_a_partly_paid_sale()
    {
        $sale = $this->creditSale(10);
        $this->pay($sale, 40);
        $url = '/sale-update/' . $sale->id;

        $this->post($url, $this->creditData(3, ['reason' => 'x']))->assertSessionHasErrors('sale');
        $this->post($url, $this->creditData(10, ['payment_mode' => 'cash', 'reason' => 'x']))->assertSessionHasErrors('sale');
        $this->post($url, $this->creditData(4, ['reason' => 'Returned']))->assertSessionHasNoErrors();

        $this->assertEquals('paid', $sale->fresh()->status);
        $this->assertEquals(96, (float) Product::first()->stock);
    }

    public function test_customer_ledger()
    {
        $first = $this->creditSale(10);
        $this->creditSale(5);
        $this->pay($first, 30);

        $row = $this->get('/customers')->viewData('rows')[0];
        $this->assertEquals([150, 30, 120], [$row['credit'], $row['paid'], $row['balance']]);

        $ledger = $this->get('/customer-ledger/' . $first->buyer_id)->assertOk();
        $this->assertEquals([100, 150, 120], $ledger->viewData('entries')->pluck('balance')->all());
        $this->get('/credit-unpaid')->assertOk()->assertSee('120.00');
        $this->get('/sale-view/' . $first->id)->assertOk()->assertSee('PARTIAL');
        $this->get('/sale-list')->assertOk()->assertSee('Partial');
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get('/activity-log')->assertOk()->assertSee('Recorded payment');
    }

    public function test_existing_paid_credit_sales_are_migrated()
    {
        $paid = Sale::create(['sale_date' => '2026-11-01', 'payment_mode' => 'credit', 'total' => 80, 'status' => 'paid', 'paid_date' => '2026-11-05', 'paid_via' => 'gcash']);
        $unpaid = Sale::create(['sale_date' => '2026-11-01', 'payment_mode' => 'credit', 'total' => 50, 'status' => 'unpaid']);
        Sale::create(['sale_date' => '2026-11-01', 'payment_mode' => 'cash', 'total' => 20, 'status' => 'paid', 'paid_date' => '2026-11-01', 'paid_via' => 'cash']);

        require_once database_path('migrations/2026_12_06_220000_create_sale_payments.php');
        (new \CreateSalePayments)->backfill();

        $this->assertEquals(1, SalePayment::count());
        $this->assertEquals([80, 'gcash', '2026-11-05'], [(float) SalePayment::first()->amount, SalePayment::first()->method, substr(SalePayment::first()->paid_date, 0, 10)]);
        $this->assertEquals(0, $paid->fresh()->balance());
        $this->assertEquals(50, $unpaid->fresh()->balance());
    }
}
