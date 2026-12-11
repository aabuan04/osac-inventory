<?php

namespace Tests\Feature;

use App\Models\CashCount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashCountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $u = User::factory()->create();
        $u->is_admin = true;
        $u->save();
        $this->actingAs($u);

        $this->post('/receiving-save', ['supplier_name' => 'S', 'received_date' => '2026-10-01', 'terms' => 'cod',
            'items' => [['name' => 'Rice', 'quantity' => 50, 'unit' => 'sack', 'unit_price' => 50, 'sale_price' => 100]]])->assertSessionHasNoErrors();
        $this->post('/opening-cash', ['date' => '2026-10-05', 'amount' => 1000])->assertSessionHasNoErrors();
        $this->post('/sale-save', ['sale_date' => '2026-10-05', 'payment_mode' => 'cash', 'buyer_name' => 'Ana',
            'items' => [['name' => 'Rice', 'quantity' => 2]]])->assertSessionHasNoErrors();   // system cash = 1200
    }

    public function test_count_is_totaled_and_compared_with_the_system()
    {
        $this->post('/cash-count-save', ['date' => '2026-10-05', 'qty' => ['1000' => 1, '100' => 1, '50' => 1, '20' => 2, '0_25' => 2], 'remarks' => 'End of day'])
            ->assertSessionHasNoErrors();

        $c = CashCount::first();
        $this->assertEquals(1190.50, (float) $c->total);
        $this->assertEquals(1200, (float) $c->system_cash);
        $this->assertEquals(-9.50, (float) $c->difference);
        $this->assertSame(['1000' => 1, '100' => 1, '50' => 1, '20' => 2, '0.25' => 2], $c->counts);
        $this->assertDatabaseHas('audit_logs', ['action' => 'cash_count']);
        $this->get('/cash-count?date=2026-10-05')->assertOk()->assertSee('1,200.00')->assertSee('(short)');
    }

    public function test_count_does_not_change_the_cash_balance_and_needs_something_entered()
    {
        $this->post('/cash-count-save', ['date' => '2026-10-05', 'qty' => ['500' => 3]])->assertSessionHasNoErrors();
        $this->assertEquals(1200, app(\App\Services\CashService::class)->day('2026-10-05')['ending']);

        $this->post('/cash-count-save', ['date' => '2026-10-05', 'qty' => ['500' => 0]])->assertSessionHasErrors('qty');
        $this->assertSame(1, CashCount::count());
    }

    public function test_date_without_opening_cash_and_void()
    {
        $this->post('/cash-count-save', ['date' => '2026-10-01', 'qty' => ['100' => 5]])->assertSessionHasNoErrors();
        $c = CashCount::first();
        $this->assertNull($c->system_cash);
        $this->assertNull($c->difference);

        $this->post('/cash-count-void/' . $c->id, ['void_reason' => ''])->assertSessionHasErrors('void_reason');
        $this->post('/cash-count-void/' . $c->id, ['void_reason' => 'Counted twice'])->assertSessionHasNoErrors();
        $this->assertNotNull($c->fresh()->voided_at);
        $this->get('/cash-count')->assertOk()->assertSee('Counted twice');
    }
}
