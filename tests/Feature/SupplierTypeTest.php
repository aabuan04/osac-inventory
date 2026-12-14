<?php

namespace Tests\Feature;

use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierTypeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    public function test_type_can_be_saved_edited_and_stays_blank_for_old_suppliers()
    {
        Supplier::create(['name' => 'Old Supplier']);
        $this->assertNull(Supplier::first()->type);

        $this->get('/supplier-new')->assertOk()->assertSee('Cooperative')->assertSee('Business / MSME');
        $this->post('/supplier-save', ['name' => 'Agri Coop', 'type' => 'Cooperative'])->assertSessionHasNoErrors();
        $s = Supplier::where('name', 'Agri Coop')->first();
        $this->assertSame('Cooperative', $s->type);

        $this->post('/supplier-update/' . $s->id, ['name' => 'Agri Coop', 'type' => 'Association'])->assertSessionHasNoErrors();
        $this->assertSame('Association', $s->fresh()->type);
        $this->assertDatabaseHas('audit_logs', ['action' => 'update']);

        $this->post('/supplier-update/' . $s->id, ['name' => 'Agri Coop', 'type' => ''])->assertSessionHasNoErrors();
        $this->assertNull($s->fresh()->type);

        $this->post('/supplier-save', ['name' => 'Bad Type Co', 'type' => 'Government'])->assertSessionHasErrors('type');
        $this->assertSame(0, Supplier::where('name', 'Bad Type Co')->count());
    }

    public function test_directory_shows_a_type_column_and_filter_and_stock_is_untouched()
    {
        Supplier::create(['name' => 'Coop One', 'type' => 'Cooperative']);
        Supplier::create(['name' => 'Juan Dela Cruz', 'type' => 'Individual']);
        Supplier::create(['name' => 'No Type Co']);

        $this->get('/supplier-directory')->assertOk()->assertSee('Coop One')->assertSee('Juan Dela Cruz')->assertSee('No Type Co')->assertSee('All types');
        $r = $this->get('/supplier-directory?type=Cooperative')->assertOk();
        $r->assertSee('Coop One')->assertDontSee('Juan Dela Cruz')->assertDontSee('No Type Co');

        $this->assertSame(0, \App\Models\Product::count());
        $this->assertDatabaseCount('stock_movements', 0);
    }
}
