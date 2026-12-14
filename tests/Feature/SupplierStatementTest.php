<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierStatementTest extends TestCase
{
    use RefreshDatabase;

    public function test_redundant_payable_based_statement_routes_are_retired()
    {
        $this->actingAs(User::factory()->create());
        $this->get('/report-supplier-statement')->assertNotFound();
        $this->get('/report-supplier-statement-print')->assertNotFound();
        $this->get('/report-supplier-statement-excel')->assertNotFound();
        $this->get('/report-control-sheet')->assertOk();
    }
}
