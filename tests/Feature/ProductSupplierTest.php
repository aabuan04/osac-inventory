<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Receiving;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSupplierTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(
            User::factory()->create([
                'is_admin' => true
            ])
        );

        $this->post('/system-settings', [
            'start_date' => '2026-12-14'
        ])->assertSessionHasNoErrors();
    }

    private function createSupplier($name = 'Test Supplier')
    {
        return Supplier::create([
            'name' => $name,
            'type' => 'Individual',
            'address' => 'Test Address',
            'contact_no' => '09123456789',
        ]);
    }

    private function createReceiving($supplier)
    {
        $this->post('/receiving-save', [
            'supplier_id' => $supplier->id,
            'received_date' => '2026-12-14',
            'terms' => 'cod',

            'items' => [
                [
                    'name' => 'Coffee Blend',
                    'quantity' => 5,
                    'unit' => 'pack',
                    'unit_price' => 150,
                ]
            ]

        ])->assertSessionHasNoErrors();

        return Product::where(
            'name',
            'Coffee Blend'
        )->firstOrFail();
    }

    public function test_supplier_can_be_assigned_without_opening_stock()
    {
        $supplier = $this->createSupplier();

        $product = $this->createReceiving($supplier);

        $this->assertNull($product->supplier_id);

        $this->assertNull($product->openingMovement);

        $this->get('/product-edit/' . $product->id)
            ->assertOk()
            ->assertSee('Supplier Information')
            ->assertSee('Verified Supplier Name');

        $this->post(
            '/product-opening-supplier/' . $product->id,
            [
                'scope' => 'product',
                'supplier_id' => $supplier->id,
                'confirmed' => 1,
            ]
        )->assertSessionHasNoErrors();

        $this->assertEquals(
            $supplier->id,
            $product->fresh()->supplier_id
        );

        $this->assertEquals(
            5,
            $product->fresh()->stock
        );

        $this->assertEquals(
            150,
            $product->fresh()->unit_price
        );

        $this->assertDatabaseCount(
            'stock_movements',
            1
        );

        $this->assertDatabaseCount(
            'receivings',
            1
        );

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'product_supplier',
            'model_id' => $product->id,
        ]);
    }

    public function test_receiving_supplier_is_displayed_without_automatic_verification()
    {
        $supplier = $this->createSupplier(
            'Recorded Delivery Supplier'
        );

        $product = $this->createReceiving($supplier);

        $this->assertNull(
            $product->fresh()->supplier_id
        );

        $this->get('/all-product')
            ->assertOk()
            ->assertSee('Not yet identified')
            ->assertSee('Recorded delivery:')
            ->assertSee($supplier->name)
            ->assertSee('Assign supplier');
    }

    public function test_assigning_product_supplier_does_not_automatically_assign_opening_stock()
    {
        $supplier = $this->createSupplier();

        $this->post('/opening-stock', [
            'rows' => [
                [
                    'name' => 'Rice',
                    'unit' => 'kg',
                    'quantity' => 10,
                    'unit_price' => 50,
                ]
            ]
        ])->assertSessionHasNoErrors();

        $product = Product::where(
            'name',
            'Rice'
        )->firstOrFail();

        $movement = StockMovement::where(
            'product_id',
            $product->id
        )->where('type', 'opening')->firstOrFail();

        $this->post(
            '/product-opening-supplier/' . $product->id,
            [
                'scope' => 'product',
                'supplier_id' => $supplier->id,
                'confirmed' => 1,
            ]
        )->assertSessionHasNoErrors();

        $this->assertEquals(
            $supplier->id,
            $product->fresh()->supplier_id
        );

        $this->assertNull(
            $movement->fresh()->supplier_id
        );

        $this->assertEquals(
            10,
            $product->fresh()->stock
        );

        $this->post(
            '/product-opening-supplier/' . $product->id,
            [
                'scope' => 'product',
                'supplier_id' => $supplier->id,
                'verify_opening' => 1,
                'confirmed' => 1,
            ]
        )->assertSessionHasNoErrors();

        $this->assertEquals(
            $supplier->id,
            $movement->fresh()->supplier_id
        );

        $this->assertEquals(
            10,
            $product->fresh()->stock
        );

        $this->assertDatabaseCount(
            'stock_movements',
            1
        );
    }

    public function test_supplier_assignment_requires_confirmation()
    {
        $supplier = $this->createSupplier();

        $product = $this->createReceiving($supplier);

        $this->post(
            '/product-opening-supplier/' . $product->id,
            [
                'scope' => 'product',
                'supplier_id' => $supplier->id,
            ]
        )->assertSessionHasErrors('confirmed');

        $this->assertNull(
            $product->fresh()->supplier_id
        );
    }

    public function test_invalid_supplier_is_rejected()
    {
        $supplier = $this->createSupplier();

        $product = $this->createReceiving($supplier);

        $this->post(
            '/product-opening-supplier/' . $product->id,
            [
                'scope' => 'product',
                'supplier_id' => 999999,
                'confirmed' => 1,
            ]
        )->assertSessionHasErrors('supplier_id');

        $this->assertNull(
            $product->fresh()->supplier_id
        );
    }

    public function test_verified_supplier_can_be_removed_without_changing_stock()
    {
        $supplier = $this->createSupplier();

        $product = $this->createReceiving($supplier);

        $this->post(
            '/product-opening-supplier/' . $product->id,
            [
                'scope' => 'product',
                'supplier_id' => $supplier->id,
                'confirmed' => 1,
            ]
        )->assertSessionHasNoErrors();

        $this->post(
            '/product-opening-supplier/' . $product->id,
            [
                'scope' => 'product',
                'supplier_id' => '',
                'confirmed' => 1,
            ]
        )->assertSessionHasNoErrors();

        $this->assertNull(
            $product->fresh()->supplier_id
        );

        $this->assertEquals(
            5,
            $product->fresh()->stock
        );
    }

    public function test_voided_receiving_is_not_listed_as_recorded_supplier()
    {
        $supplier = $this->createSupplier();

        $product = $this->createReceiving($supplier);

        $receiving = Receiving::firstOrFail();

        $this->post(
            '/receiving-void/' . $receiving->id,
            [
                'void_reason' => 'Test cancellation'
            ]
        )->assertSessionHasNoErrors();

        $product = $product->fresh();

        $this->assertCount(
            0,
            $product->recorded_suppliers
        );
    }
}