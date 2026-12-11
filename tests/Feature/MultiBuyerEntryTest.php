<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiBuyerEntryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());

        foreach ([['Rice', 60, 100], ['Soy Sauce', 40, 50]] as $i => [$name, $price, $stock]) {
            $this->post('/receiving-save', [
                'supplier_name' => 'Supplier', 'received_date' => '2026-12-01', 'terms' => 'cod',
                'items' => [['name' => $name, 'quantity' => $stock, 'unit' => 'pc', 'unit_price' => $price - 10, 'sale_price' => $price]],
            ])->assertSessionHasNoErrors();
        }
    }

    private function row($buyer, $office, $item, $qty, $price = '', $mode = 'cash')
    {
        return ['buyer_name' => $buyer, 'office_division' => $office, 'name' => $item, 'quantity' => $qty, 'unit' => '', 'unit_price' => $price, 'payment_mode' => $mode];
    }

    private function stock($name)
    {
        return (float) Product::where('name', $name)->value('stock');
    }

    public function test_the_page_opens_and_is_in_the_menu()
    {
        $this->get('/sale-multi')->assertOk()->assertSee('Multi-Buyer Entry')->assertSee('Save All Sales');
    }

    public function test_one_paper_makes_one_sale_per_buyer_with_the_same_paper_ref()
    {
        $this->post('/sale-multi-save', [
            'sale_date' => '2026-12-05', 'paper_ref' => 'P-77',
            'rows' => [
                $this->row('Ana Lim', 'HR', 'Rice', 2),
                $this->row('', '', 'Soy Sauce', 1),                      // same buyer as above
                $this->row('Ben Cruz', 'IT', 'Rice', 3, 65, 'credit'),   // different price, on credit
            ],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $sales = Sale::orderBy('id')->get();
        $this->assertCount(2, $sales);
        $this->assertEquals(['P-77', 'P-77'], $sales->pluck('paper_ref')->all());
        $this->assertEquals(['paid', 'unpaid'], $sales->pluck('status')->all());
        $this->assertEquals(2 * 60 + 40, (float) $sales[0]->total);
        $this->assertEquals(3 * 65, (float) $sales[1]->total);
        $this->assertCount(2, $sales[0]->items);
        $this->assertEquals(['Ana Lim', 'Ben Cruz'], $sales->map(function ($s) { return $s->buyer->name; })->all());

        $this->assertEquals(100 - 2 - 3, $this->stock('Rice'));
        $this->assertEquals(50 - 1, $this->stock('Soy Sauce'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'price_override']);
    }

    public function test_a_row_below_uses_the_payment_of_the_buyer_above()
    {
        $this->post('/sale-multi-save', [
            'sale_date' => '2026-12-05',
            'rows' => [
                $this->row('Ben Cruz', 'IT', 'Rice', 1, '', 'credit'),
                $this->row('', '', 'Soy Sauce', 1, '', 'cash'),  // the box says cash, but the buyer above pays on credit
            ],
        ])->assertSessionHasNoErrors();

        $this->assertCount(1, Sale::all());
        $this->assertEquals('credit', Sale::first()->payment_mode);
        $this->assertCount(2, SaleItem::all());
    }

    public function test_nothing_is_saved_when_one_row_is_wrong()
    {
        $this->post('/sale-multi-save', [
            'sale_date' => '2026-12-05',
            'rows' => [
                $this->row('Ana Lim', 'HR', 'Rice', 2),
                $this->row('Ben Cruz', 'IT', 'Not a product', 1),
            ],
        ])->assertSessionHasErrors();

        $this->assertCount(0, Sale::all());
        $this->assertEquals(100, $this->stock('Rice'));
    }

    public function test_row_errors_name_the_row_and_credit_needs_a_buyer()
    {
        $response = $this->post('/sale-multi-save', [
            'sale_date' => '2026-12-05',
            'rows' => [
                $this->row('Ana Lim', 'HR', 'Rice', 'abc'),
                $this->row('', '', 'Rice', 1, '', 'credit'),
            ],
        ]);

        $response->assertSessionHasErrors('rows');
        $text = implode(' ', session('errors')->get('rows'));
        $this->assertStringContainsString('Row 1', $text);
        $this->assertCount(0, Sale::all());
    }

    public function test_credit_without_a_buyer_is_refused()
    {
        $this->post('/sale-multi-save', [
            'sale_date' => '2026-12-05',
            'rows' => [$this->row('', '', 'Rice', 1, '', 'credit')],
        ])->assertSessionHasErrors('rows');

        $this->assertCount(0, Sale::all());
    }

    public function test_blank_rows_are_ignored_and_an_empty_form_is_refused()
    {
        $this->post('/sale-multi-save', [
            'sale_date' => '2026-12-05',
            'rows' => [$this->row('', '', '', ''), $this->row('Ana Lim', '', 'Rice', 1), $this->row('', '', '', '')],
        ])->assertSessionHasNoErrors();
        $this->assertCount(1, Sale::all());

        $this->post('/sale-multi-save', ['sale_date' => '2026-12-05', 'rows' => [$this->row('', '', '', '')]])->assertSessionHasErrors('rows');
    }

    public function test_reusing_a_paper_ref_shows_one_warning_and_still_saves()
    {
        Sale::query()->delete();
        $this->post('/sale-multi-save', ['sale_date' => '2026-12-05', 'paper_ref' => 'P-1', 'rows' => [$this->row('Ana Lim', '', 'Rice', 1)]]);
        $r = $this->post('/sale-multi-save', ['sale_date' => '2026-12-05', 'paper_ref' => 'P-1', 'rows' => [
            $this->row('Ben Cruz', '', 'Rice', 1), $this->row('Cy Dee', '', 'Rice', 1),
        ]]);

        $warnings = session('warnings');
        $this->assertCount(1, array_filter($warnings, function ($w) { return strpos($w, 'already used') !== false; }));
        $this->assertCount(3, Sale::all());
    }

    public function test_stock_may_go_negative_with_a_warning()
    {
        $this->post('/sale-multi-save', ['sale_date' => '2026-12-05', 'rows' => [$this->row('Ana Lim', '', 'Rice', 150)]])
            ->assertSessionHasNoErrors();

        $this->assertEquals(-50, $this->stock('Rice'));
        $this->assertStringContainsString('Negative stock', implode(' ', session('warnings')));
    }

    public function test_guests_cannot_use_it()
    {
        auth()->logout();
        $this->get('/sale-multi')->assertRedirect('/login');
        $this->post('/sale-multi-save', [])->assertRedirect('/login');
    }
}
