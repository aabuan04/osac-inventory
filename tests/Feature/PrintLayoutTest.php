<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrintLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_print_page_has_zero_page_margin_and_the_letterhead()
    {
        $this->actingAs(User::factory()->create());
        $this->post('/receiving-save', ['supplier_name' => 'S', 'received_date' => '2026-12-01', 'terms' => 'cod',
            'items' => [['name' => 'Rice', 'quantity' => 5, 'unit' => 'sack', 'unit_price' => 50, 'sale_price' => 100]]])->assertSessionHasNoErrors();
        $this->post('/sale-save', ['sale_date' => '2026-12-02', 'payment_mode' => 'cash', 'buyer_name' => 'Ana',
            'items' => [['name' => 'Rice', 'quantity' => 1]]])->assertSessionHasNoErrors();

        // pages inside the normal layout
        foreach (['/report-daily', '/report-inventory', '/report-monthly', '/report-sales', '/credit-unpaid', '/customers'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringContainsString('@page { margin: 0; }', $html, $url);
            $this->assertStringContainsString('DEPARTMENT OF AGRICULTURE', $html, $url);
        }

        // standalone print pages
        foreach (['/report-monthly-print?month=2026-12', '/report-sales-print'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringContainsString('@page { margin: 0; }', $html, $url);
            $this->assertStringContainsString('DEPARTMENT OF AGRICULTURE', $html, $url);
        }

        // the paper forms have their own header like the paper, so the general letterhead is not added
        foreach (['/sale-view/1', '/receiving-view/1'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringContainsString('@page { margin: 0; }', $html, $url);
        }
        $this->assertEquals(1, substr_count($this->get('/sale-view/1')->getContent(), '<b>DEPARTMENT OF AGRICULTURE</b>'));
        $this->assertEquals(0, substr_count($this->get('/receiving-view/1')->getContent(), 'DEPARTMENT OF AGRICULTURE'));
        $this->assertStringContainsString('PRODUCT RECEIVING FORM', $this->get('/receiving-view/1')->getContent());

        // @page cannot sit inside @media: the browser would ignore it and print its own date and page number
        $this->assertDoesNotMatchRegularExpression('/@media\s+print\s*\{[^@]{0,400}@page/s', $this->get('/report-daily')->getContent());

        // no page may bring back its own page margin
        foreach (glob(resource_path('views/Admin/*.blade.php')) as $file) {
            $this->assertDoesNotMatchRegularExpression('/@page\s*\{\s*margin:\s*[1-9]/', file_get_contents($file), basename($file));
        }
    }
}
