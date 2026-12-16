<?php

namespace Tests\Feature;

use App\Models\Receiving;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\User;
use App\Services\CashService;
use App\Services\ReceivingPayableService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductPaymentSalesTest extends TestCase
{
    use RefreshDatabase;

    private function receive($supplierName, $items, $date = null)
    {
        $this->post('/receiving-save', [
            'supplier_name' => $supplierName, 'received_date' => $date ?: date('Y-m-d'), 'terms' => 'consignment',
            'items' => $items,
        ])->assertSessionHasNoErrors();

        return Receiving::latest('id')->first();
    }

    private function sell($name, $qty, $price = '')
    {
        $this->post('/sale-save', [
            'sale_date' => date('Y-m-d'), 'payment_mode' => 'cash',
            'items' => [['name' => $name, 'quantity' => $qty, 'unit_price' => $price]],
        ])->assertSessionHasNoErrors();
    }

    private function pay($receiving, $amount, $extra = [])
    {
        return $this->post('/product-payment-form/receiving/' . $receiving->id . '/pay', array_merge([
            'amount' => $amount, 'date' => date('Y-m-d'), 'method' => 'cash',
            'received_by' => 'Juan', 'request_key' => 'k' . uniqid(),
        ], $extra));
    }

    public function test_payable_is_sales_of_the_delivery_and_partial_payments_reduce_the_balance()
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $r = $this->receive('MP Enterprise', [
            ['name' => 'Honey', 'quantity' => 10, 'unit' => 'jar', 'unit_price' => 100, 'sale_price' => 150],
        ]);
        $svc = function () { return app(ReceivingPayableService::class); };

        $this->assertEquals(0, $svc()->payable($r));
        $this->pay($r, 50)->assertSessionHasErrors('amount'); // nothing to pay yet

        $this->sell('Honey', 4); // 4 x 150
        $this->assertEquals(600, $svc()->payable($r->fresh()));

        $this->pay($r, 200)->assertSessionHasNoErrors();
        $this->assertEquals(200, $svc()->paid($r));
        $this->pay($r, 500)->assertSessionHasErrors('amount'); // more than the balance of 400

        $this->sell('Honey', 2); // payable becomes 900
        $this->assertEquals(900, $svc()->payable($r->fresh()));
        $this->pay($r, 700)->assertSessionHasNoErrors(); // the full remaining balance

        $page = $this->get('/product-payment-form?receiving_id=' . $r->id)->assertOk();
        $page->assertSee('Paid in Full')->assertSee('900.00');
    }

    public function test_sales_go_to_the_oldest_delivery_first_and_prices_follow_the_actual_sale()
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $a = $this->receive('Supplier A', [['name' => 'Honey', 'quantity' => 3, 'unit' => 'jar', 'unit_price' => 100, 'sale_price' => 150]], date('Y-m-d', strtotime('-2 days')));
        $b = $this->receive('Supplier B', [['name' => 'Honey', 'quantity' => 5, 'unit' => 'jar', 'unit_price' => 100, 'sale_price' => 150]], date('Y-m-d', strtotime('-1 day')));

        $this->sell('Honey', 4, 160); // 3 from A, 1 from B, all at 160
        $svc = function () { return app(ReceivingPayableService::class); };

        $this->assertEquals(480, $svc()->payable($a->fresh()));
        $this->assertEquals(160, $svc()->payable($b->fresh()));
    }

    public function test_cash_payment_lowers_the_daily_cash_and_can_be_voided_and_printed()
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $r = $this->receive('MP Enterprise', [['name' => 'Honey', 'quantity' => 10, 'unit' => 'jar', 'unit_price' => 100, 'sale_price' => 150]]);
        $this->sell('Honey', 4);
        $this->pay($r, 250)->assertSessionHasNoErrors();

        $p = SupplierPayment::first();
        $this->assertEquals($r->id, $p->receiving_id);
        $this->assertEquals(250, app(CashService::class)->totals(date('Y-m-d'), date('Y-m-d'))['supplier_payments']);

        $this->get('/product-payment-form?receiving_id=' . $r->id . '&payment_id=' . $p->id)
            ->assertOk()->assertSee('PRODUCT PAYMENT FORM')->assertSee('250.00')->assertSee('Juan');

        $this->post('/product-payment-form/receiving-payment/' . $p->id . '/void', [])->assertSessionHasErrors('void_reason');
        $this->post('/product-payment-form/receiving-payment/' . $p->id . '/void', ['void_reason' => 'wrong amount'])->assertSessionHasNoErrors();
        $this->assertEquals(0, app(CashService::class)->totals(date('Y-m-d'), date('Y-m-d'))['supplier_payments']);
        $this->assertEquals(0, app(ReceivingPayableService::class)->paid($r));
    }

    public function test_same_request_key_is_saved_once_and_date_rules_apply()
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $r = $this->receive('MP Enterprise', [['name' => 'Honey', 'quantity' => 10, 'unit' => 'jar', 'unit_price' => 100, 'sale_price' => 150]]);
        $this->sell('Honey', 4);

        $this->pay($r, 100, ['request_key' => 'same']);
        $this->pay($r, 100, ['request_key' => 'same']);
        $this->assertEquals(1, SupplierPayment::count());

        $this->pay($r, 100, ['date' => date('Y-m-d', strtotime('+1 day'))])->assertSessionHasErrors('date');
        $this->pay($r, 100, ['date' => date('Y-m-d', strtotime('-5 days'))])->assertSessionHasErrors('date');
        $this->pay($r, 100, ['method' => 'check'])->assertSessionHasErrors('method');
    }
}
