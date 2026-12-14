<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CleanupTest extends TestCase
{
    use RefreshDatabase;

    public function test_old_pages_are_gone()
    {
        $this->actingAs(User::factory()->create());

        foreach (['/add-product', '/available-products', '/new-invoice', '/all-invoice', '/all-orders', '/new-order', '/add-customer', '/all-customers', '/sold-products'] as $url) {
            $this->get($url)->assertNotFound();
        }
    }

    public function test_remaining_pages_and_their_links_work()
    {
        $user = User::factory()->create();
        $user->is_admin = true;
        $user->save();
        $this->actingAs($user);

        foreach (['/dashboard', '/all-product', '/receiving-list', '/receiving-new', '/sale-list', '/sale-new', '/credit-unpaid', '/report-daily', '/report-inventory', '/staff', '/stock-adjust', '/activity-log', '/customers', '/supplier-directory', '/expenses', '/cash-advances'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();

            preg_match_all('/href="http:\/\/localhost(\/[a-z-]+)"/', $html, $m);
            foreach (array_unique($m[1]) as $link) {
                $this->get($link)->assertOk();
            }
        }
    }
}
