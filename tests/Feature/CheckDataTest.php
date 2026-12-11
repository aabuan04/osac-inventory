<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CheckDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_reports_duplicate_names_without_changing_data()
    {
        DB::statement('DROP INDEX products_name_active_unique');
        foreach (['A' => 'Rice', 'B' => 'rice '] as $code => $name) {
            DB::table('products')->insert([
                'product_code' => $code, 'name' => $name, 'category' => 'General',
            ]);
        }

        $this->artisan('osac:check-data')
            ->expectsOutput('Duplicate product names: 1')
            ->assertExitCode(0);

        $this->assertEquals(2, DB::table('products')->count());
    }
}