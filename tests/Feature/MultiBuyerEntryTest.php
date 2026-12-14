<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiBuyerEntryTest extends TestCase
{
    use RefreshDatabase;

    public function test_multi_buyer_routes_are_retired_and_single_sale_remains()
    {
        $this->actingAs(User::factory()->create());
        $this->get('/sale-multi')->assertNotFound();
        $this->post('/sale-multi-save', [])->assertNotFound();
        $this->get('/sale-new')->assertOk()->assertDontSee('Multi-Buyer Entry')->assertDontSee('Stock Sources');
    }
}
