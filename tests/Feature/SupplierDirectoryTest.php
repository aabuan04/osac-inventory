<?php

namespace Tests\Feature;

use App\Models\PastDelivery;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierDirectoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    public function test_add_edit_and_list_without_touching_stock()
    {
        $this->post('/supplier-save', ['name' => 'Agri Tayo Farmers Association Inc.', 'type' => 'FCA', 'address' => 'Bauang', 'contact_no' => '0999'])->assertSessionHasNoErrors();
        $s = Supplier::first();
        $this->assertSame(0, Product::count());

        $this->post('/supplier-update/' . $s->id, ['name' => 'Agri Tayo Farmers Association Inc.', 'type' => 'FCA', 'address' => 'Bauang LU'])->assertSessionHasNoErrors();
        $this->assertSame('Bauang LU', $s->fresh()->address);
        $this->assertDatabaseHas('audit_logs', ['action' => 'update']);

        $this->get('/supplier-directory')->assertOk()->assertSee('Agri Tayo')->assertSee('Bauang LU');
        $this->get('/supplier-directory?q=zzz')->assertOk()->assertDontSee('Agri Tayo');
        $this->get('/supplier-new')->assertOk();
        $this->get('/supplier-edit/' . $s->id)->assertOk()->assertSee('Bauang LU');
    }

    public function test_duplicate_name_is_refused()
    {
        $this->post('/supplier-save', ['name' => 'MP Enterprise', 'type' => 'MSME'])->assertSessionHasNoErrors();
        $this->post('/supplier-save', ['name' => 'mp enterprise', 'type' => 'MSME'])->assertSessionHasErrors('name');
        $this->assertSame(1, Supplier::count());
    }

    public function test_unique_suppliers_count_each_supplier_once_and_use_the_year()
    {
        $rec = function ($name, $date) {
            $this->post('/receiving-save', ['supplier_name' => $name, 'received_date' => $date, 'terms' => 'cod',
                'items' => [['name' => 'Oil', 'quantity' => 5, 'unit' => 'bottle', 'unit_price' => 150, 'sale_price' => 180]]])->assertSessionHasNoErrors();
        };
        $rec('MP Enterprise', '2026-02-05');
        $rec('MP Enterprise', '2026-03-05');
        $rec('Old Supplier', '2025-06-01');
        $this->post('/supplier-record-save', ['supplier_name' => 'History Only Co', 'delivery_date' => '2026-05-01', 'commodity' => 'Rice', 'unit' => 'sack',
            'delivered' => 10, 'unit_price' => 50, 'sold_qty' => 10])->assertSessionHasNoErrors();

        $v = $this->get('/supplier-directory?year=2026')->assertOk()->assertSee('Mar 05, 2026')->viewData('unique');
        $this->assertSame(2, $v);   // MP Enterprise (twice, counted once) + History Only Co
        $this->assertSame(3, $this->get('/supplier-directory')->viewData('unique'));
        $this->assertSame(3, $this->get('/supplier-directory')->viewData('total'));
    }
}
