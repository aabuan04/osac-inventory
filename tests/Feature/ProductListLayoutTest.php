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

        $this->get('/all-product')->assertOk()->assertSee('class="text-nowrap actions-cell"', false)->assertSee('Delete');
    }
}
