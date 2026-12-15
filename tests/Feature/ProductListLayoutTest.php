<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductListLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_action_buttons_stay_on_one_line()
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->post('/system-settings', ['start_date' => '2026-12-14']);
        $this->post('/opening-stock', ['rows' => [['name' => 'Rice', 'unit' => 'kg', 'quantity' => 5, 'unit_price' => 50]]])->assertSessionHasNoErrors();

        $this->get('/all-product')
            ->assertOk()
            ->assertSee('class="text-nowrap actions-cell"', false)
            ->assertSee('<th class="text-nowrap">Code</th>', false)
            ->assertSee('<th class="text-nowrap">Name</th>', false)
            ->assertSee('<td class="text-nowrap">', false)
            ->assertSee('<th>Supplier</th>', false)
            ->assertSee('Not yet identified')
            ->assertDontSee('Assign supplier')
            ->assertSee('data-action-type="reason"', false)
            ->assertSee('amad-action-modal')
            ->assertDontSee('prompt(', false)
            ->assertSee('Delete');
    }
}
