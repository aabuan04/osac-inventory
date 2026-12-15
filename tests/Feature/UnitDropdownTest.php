<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnitDropdownTest extends TestCase
{
    use RefreshDatabase;

    public function test_unit_boxes_use_dropdowns_with_common_used_and_custom_units()
    {
        $this->actingAs(User::factory()->create());
        $this->post('/receiving-save', ['supplier_name' => 'S', 'received_date' => '2026-10-01', 'terms' => 'cod',
            'items' => [['name' => 'Roselle', 'quantity' => 2, 'unit' => 'bottle (500 ml)', 'unit_price' => 150, 'sale_price' => 200]]])->assertSessionHasNoErrors();
        $id = Product::first()->id;

        foreach (['/receiving-new', '/sale-new', '/product-edit/' . $id] as $url) {
            $res = $this->get($url);
            $res->assertOk()->assertSee('data-unit-select', false)->assertSee('Other / custom')
                ->assertSee('value="sack"', false)->assertSee('value="bottle (500 ml)"', false)
                ->assertSee('<option value=""></option>', false)
                ->assertDontSee('Choose unit')->assertDontSee('Select unit')
                ->assertSee('form-validation.js?v=2');
            foreach (['box', 'boxes', 'pack', 'packs', 'liter', 'liters', 'bottle', 'bottles', 'piece', 'pieces', 'kilogram', 'kilograms', 'gram', 'grams'] as $unit) {
                $res->assertSee('value="' . $unit . '"', false);
            }
        }

        // Typing a unit that is not on the list still works
        $this->post('/receiving-save', ['supplier_name' => 'S', 'received_date' => '2026-10-02', 'terms' => 'cod',
            'items' => [['name' => 'Honey', 'quantity' => 1, 'unit' => 'jar (250 g)', 'unit_price' => 100, 'sale_price' => 150]]])->assertSessionHasNoErrors();
        $this->assertSame('jar (250 g)', Product::where('name', 'Honey')->first()->unit);
    }
}
