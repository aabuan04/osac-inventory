<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\CashAdvance;
use App\Models\Expense;
use App\Models\Receiving;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashAndPayablesTest extends TestCase
{
    use RefreshDatabase;

    private $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create();
        $this->admin->is_admin = true;
        $this->admin->save();
        $this->actingAs($this->admin);
    }

    private function receive($supplier, $date, $quantity, $price, $terms = 'consignment')
    {
        $this->post('/receiving-save', [
            'supplier_name' => $supplier, 'received_date' => $date, 'terms' => $terms,
            'items' => [['name' => 'Rice', 'quantity' => $quantity, 'unit' => 'sack', 'unit_price' => $price, 'sale_price' => 100]],
        ])->assertSessionHasNoErrors();

        return Receiving::latest('id')->first();
    }

    private function sell($date, $quantity, $mode = 'cash')
    {
        $this->post('/sale-save', [
            'sale_date' => $date, 'payment_mode' => $mode, 'buyer_name' => 'Ana',
            'items' => [['name' => 'Rice', 'quantity' => $quantity]],
        ])->assertSessionHasNoErrors();

        return Sale::latest('id')->first();
    }

    private function balances()
    {
        return $this->get('/suppliers')->viewData('rows')->mapWithKeys(function ($r) {
            return [$r['supplier']->name => $r['balance']];
        })->all();
    }

    public function test_cod_is_owed_at_once_and_consignment_only_when_sold()
    {
        $this->receive('First', '2026-12-01', 10, 50);
        $this->receive('Second', '2026-12-02', 10, 60);
        $this->receive('Cod', '2026-12-03', 2, 40, 'cod');
        $this->assertEquals(['Cod' => 80, 'First' => 0, 'Second' => 0], $this->balances());

        // Oldest stock is sold first
        $sale = $this->sell('2026-12-04', 13);
        $this->assertEquals(['First' => 500, 'Second' => 180, 'Cod' => 80], $this->balances());

        $this->post('/sale-void/' . $sale->id, ['void_reason' => 'x']);
        $this->assertEquals(['Cod' => 80, 'First' => 0, 'Second' => 0], $this->balances());
    }

    public function test_supplier_payments()
    {
        $this->receive('First', '2026-12-01', 10, 50, 'cod');
        $id = Supplier::first()->id;
        $data = ['date' => '2026-12-02', 'method' => 'cash'];

        $this->post('/supplier-pay/' . $id, $data + ['amount' => 501])->assertSessionHasErrors('amount');
        $this->post('/supplier-pay/' . $id, $data + ['amount' => 200])->assertSessionHasNoErrors();
        $this->assertEquals(['First' => 300], $this->balances());

        $payment = SupplierPayment::first();
        $this->post('/supplier-payment-void/' . $payment->id)->assertSessionHasErrors('void_reason');
        $this->post('/supplier-payment-void/' . $payment->id, ['void_reason' => 'Wrong']);
        $this->assertEquals(['First' => 500], $this->balances());
        $this->get('/supplier-view/' . $id)->assertOk()->assertSee('Wrong');
    }

    public function test_cash_advances_and_repayments()
    {
        $this->post('/cash-advance-save', ['date' => '2026-12-02', 'name' => 'Ben', 'amount' => 300])->assertSessionHasNoErrors();
        $a = CashAdvance::first();
        $url = '/cash-advance-repay/' . $a->id;

        $this->post($url, ['date' => '2026-12-01', 'amount' => 10, 'method' => 'cash'])->assertSessionHasErrors('date');
        $this->post($url, ['date' => '2026-12-03', 'amount' => 301, 'method' => 'cash'])->assertSessionHasErrors('amount');
        $this->post($url, ['date' => '2026-12-03', 'amount' => 100, 'method' => 'cash'])->assertSessionHasNoErrors();
        $this->assertEquals(200, $a->fresh()->balance());
        $this->assertEquals(200, $this->get('/cash-advances')->viewData('outstanding'));
        $this->post('/cash-advance-void/' . $a->id, ['void_reason' => 'x'])->assertSessionHasErrors('void_reason');

        $this->post($url, ['date' => '2026-12-04', 'amount' => 200, 'method' => 'cash']);
        $this->assertCount(0, $this->get('/cash-advances')->viewData('advances'));
        $this->assertCount(1, $this->get('/cash-advances?all=1')->viewData('advances'));
    }

    public function test_running_cash_balance_carries_over_to_the_next_day()
    {
        $this->post('/opening-cash', ['date' => '2026-12-01', 'amount' => 1000])->assertSessionHasNoErrors();
        $this->receive('First', '2026-12-01', 50, 50, 'cod');

        $this->sell('2026-12-01', 3);                 // cash +300
        $credit = $this->sell('2026-12-01', 5, 'credit');
        $this->sell('2026-12-01', 1, 'gcash');        // not cash
        $this->post('/sale-payment/' . $credit->id, ['amount' => 200, 'method' => 'cash', 'paid_date' => '2026-12-01']);
        $this->post('/cash-advance-save', ['date' => '2026-12-01', 'name' => 'Ben', 'amount' => 100]);
        $this->post('/expense-save', ['date' => '2026-12-01', 'category' => 'Supplies', 'description' => 'Tape', 'amount' => 50, 'method' => 'cash']);
        $this->post('/expense-save', ['date' => '2026-12-01', 'category' => 'Supplies', 'description' => 'Online', 'amount' => 70, 'method' => 'gcash']);
        $this->post('/supplier-pay/' . Supplier::first()->id, ['date' => '2026-12-01', 'amount' => 400, 'method' => 'cash']);

        $first = $this->get('/report-daily?date=2026-12-01')->assertOk();
        $this->assertEquals([1000, 950], [$first->viewData('beginning'), $first->viewData('ending')]);

        $second = $this->get('/report-daily?date=2026-12-02&counted=900');
        $this->assertEquals([950, 950], [$second->viewData('beginning'), $second->viewData('ending')]);
        $this->assertEquals(-50, $second->viewData('difference'));

        $this->assertNull($this->get('/report-daily?date=2026-11-30')->viewData('ending'));

        // A voided expense is returned to the balance
        $this->post('/expense-void/' . Expense::first()->id, ['void_reason' => 'Duplicate']);
        $this->assertEquals(1000, $this->get('/report-daily?date=2026-12-02')->viewData('ending'));
        $this->get('/activity-log')->assertOk()->assertSee('Duplicate')->assertSee('Opening Cash');
        $this->get('/expenses?from=2026-12-01&to=2026-12-01')->assertOk()->assertSee('Tape');
    }

    public function test_only_the_admin_sets_the_opening_cash_and_changes_need_a_reason()
    {
        $this->post('/opening-cash', ['date' => '2026-12-01', 'amount' => 10]);
        $this->post('/opening-cash', ['date' => '2026-12-01', 'amount' => 20])->assertSessionHasErrors('reason');

        $this->actingAs(User::factory()->create())
            ->post('/opening-cash', ['date' => '2026-12-01', 'amount' => 30, 'reason' => 'x'])
            ->assertForbidden();

        $this->assertEquals(10, $this->get('/report-daily?date=2026-12-01')->viewData('beginning'));
        $this->assertEquals(1, AuditLog::where('model', 'CashOpening')->count());
    }
}
