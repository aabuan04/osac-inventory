<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessibilityPreferencesTest extends TestCase
{
    use RefreshDatabase;

    public function test_accessibility_controls_are_available_to_staff()
    {
        $response = $this->actingAs(User::factory()->create())->get('/dashboard');

        $response->assertOk()
            ->assertSee('Skip to main content')
            ->assertSee('Accessibility settings')
            ->assertSee('class="amad-back-button"', false)
            ->assertSee('Go back to the previous system page')
            ->assertSee('id="amad-action-modal"', false)
            ->assertSee('class="amad-account-bar"', false)
            ->assertSee('class="amad-logout-button"', false)
            ->assertSee('High-contrast theme')
            ->assertSee('type="range"', false)
            ->assertSee('Increase text size')
            ->assertSee('Decrease text size')
            ->assertSee('Logout')
            ->assertSee('id="main-content"', false);
    }
}
