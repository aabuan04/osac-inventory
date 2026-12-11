<?php

namespace Tests\Feature;

use App\Models\Receiving;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReceivingNotesTest extends TestCase
{
    use RefreshDatabase;

    private function data($notes)
    {
        return ['supplier_name' => 'Hazel', 'received_date' => '2026-07-22', 'terms' => 'consignment', 'notes' => $notes,
            'items' => [['name' => 'Avocado', 'quantity' => 18, 'unit' => 'kg', 'unit_price' => 100, 'sale_price' => 130]]];
    }

    public function test_note_is_saved_shown_on_the_form_and_can_be_edited()
    {
        $this->actingAs(User::factory()->create());
        $this->post('/receiving-save', $this->data('Rejected 2 kgs'))->assertSessionHasNoErrors();

        $r = Receiving::first();
        $this->assertSame('Rejected 2 kgs', $r->notes);
        $this->get('/receiving-view/' . $r->id)->assertOk()->assertSee('Rejected 2 kgs');
        $this->get('/receiving-edit/' . $r->id)->assertOk()->assertSee('Rejected 2 kgs');
    }

    public function test_note_is_optional()
    {
        $this->actingAs(User::factory()->create());
        $this->post('/receiving-save', $this->data(''))->assertSessionHasNoErrors();
        $this->assertNull(Receiving::first()->notes);
        $this->get('/receiving-new')->assertOk()->assertSee('name="notes"', false);
    }
}
