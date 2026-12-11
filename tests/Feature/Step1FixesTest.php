<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Receiving;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Step1FixesTest extends TestCase
{
    use RefreshDatabase;

    private function staff()
    {
        return User::factory()->create();
    }

    private function creditSale()
    {
        return Sale::create([
            'sale_date' => '2026-12-03', 'payment_mode' => 'credit',
            'total' => 100, 'status' => 'unpaid',
        ]);
    }

    public function test_stock_and_prices_keep_decimals()
    {
        $p = new Product;
        $p->product_code = 'T-1';
        $p->name = 'Test';
        $p->category = 'General';
        $p->stock = 2.5;
        $p->unit_price = 10.25;
        $p->sales_unit_price = 12.75;
        $p->save();

        $p->refresh();
        $this->assertEquals(2.5, (float) $p->stock);
        $this->assertEquals(10.25, (float) $p->unit_price);
        $this->assertEquals(12.75, (float) $p->sales_unit_price);
    }

    public function test_receiving_records_who_encoded_it()
    {
        $user = $this->staff();

        $this->actingAs($user)->post('/receiving-save', [
            'supplier_name' => 'Supplier', 'received_date' => '2026-12-05', 'terms' => 'cod',
            'items' => [['name' => 'Rice', 'quantity' => 1.5, 'unit' => 'sack', 'unit_price' => 100]],
        ])->assertSessionHasNoErrors();

        $this->assertEquals($user->id, Receiving::first()->created_by);
        $this->assertEquals(1.5, (float) Product::first()->stock);
        $this->actingAs($user)->get('/receiving-view/' . Receiving::first()->id)->assertSee($user->name);
    }

    public function test_timezone_is_manila()
    {
        $this->assertEquals('Asia/Manila', config('app.timezone'));
    }

    public function test_payment_date_cannot_be_before_sale_date()
    {
        $sale = $this->creditSale();

        $this->actingAs($this->staff())
            ->post('/sale-payment/' . $sale->id, ['amount' => 100, 'method' => 'cash', 'paid_date' => '2026-12-02'])
            ->assertSessionHasErrors('paid_date');

        $this->assertEquals('unpaid', $sale->fresh()->status);
    }

    public function test_payment_on_or_after_sale_date_is_accepted()
    {
        $sale = $this->creditSale();

        $this->actingAs($this->staff())
            ->post('/sale-payment/' . $sale->id, ['amount' => 100, 'method' => 'cash', 'paid_date' => '2026-12-03'])
            ->assertSessionHasNoErrors();

        $this->assertEquals('paid', $sale->fresh()->status);
    }
}
