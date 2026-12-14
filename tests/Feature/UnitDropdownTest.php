<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnitDropdownTest extends TestCase
{
    use RefreshDatabase;

    public function test_unit_boxes_offer_a_list_with_common_and_used_units()
    {
        $this->actingAs(User::factory()->create());
        $this->post('/receiving-save', ['supplier_name' => 'S', 'received_date' => '2026-10-01', 'terms' => 'cod',
            'items' => [['name' => 'Roselle', 'quantity' => 2, 'unit' => 'bottle (500 ml)', 'unit_price' => 150, 'sale_price' => 200]]])->assertSessionHasNoErrors();
        $id = Product::first()->id;

        foreach (['/receiving-new', '/sale-new', '/sale-multi', '/product-edit/' . $id] as $url) {
            $res = $this->get($url);
            $res->assertOk()->assertSee('list="unitList"', false)->assertSee('<datalist id="unitList">', false)
                ->assertSee('value="sack"', false)->assertSee('value="bottle (500 ml)"', false);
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
