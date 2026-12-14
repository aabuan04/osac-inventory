<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\CashOpening;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GoLiveCheckTest extends TestCase
{
    use RefreshDatabase;

    private function counts()
    {
        return [
            \DB::table('users')->count(), \DB::table('sales')->count(), \DB::table('receivings')->count(),
            \DB::table('stock_movements')->count(), \DB::table('audit_logs')->count(), \DB::table('app_settings')->count(),
            \DB::table('cash_openings')->count(),
        ];
    }

    public function test_empty_system_shows_warnings_and_changes_nothing()
    {
        $before = $this->counts();

        $this->artisan('osac:golive-check')
            ->expectsOutput('OK       Timezone: Asia/Manila')
            ->expectsOutput('WARNING  System start date is not set (System Settings).')
            ->expectsOutput('WARNING  Opening cash is not set (Daily Cash Report).')
            ->expectsOutput('WARNING  No product has an opening stock movement (Opening Stock page).')
            ->expectsOutput('WARNING  Staff accounts: 0 (admins: 0). There must be at least one admin.')
            ->expectsOutput('WARNING  Test rows could not be checked because the start date is not set.')
            ->assertExitCode(0);

        $this->assertSame($before, $this->counts());
    }

    public function test_ready_system_shows_ok_and_test_rows_are_flagged()
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        AppSetting::create(['key' => 'system_start_date', 'value' => '2026-12-14']);
        CashOpening::create(['date' => '2026-12-14', 'amount' => 5000]);
        $this->post('/opening-stock', ['rows' => [['name' => 'Rice', 'unit' => 'sack', 'quantity' => 5, 'unit_price' => 50]]])->assertSessionHasNoErrors();

        $this->artisan('osac:golive-check')
            ->expectsOutput('OK       System start date: 2026-12-14')
            ->expectsOutput('OK       Opening cash: Php 5,000.00 on 2026-12-14')
            ->expectsOutput('OK       Products with an opening stock movement: 1')
            ->expectsOutput('OK       Staff accounts: 1 (admins: 1)')
            ->expectsOutput('OK       No sales or receivings dated before the start date')
            ->assertExitCode(0);

        // a test receiving dated before the start date is flagged (inserted directly, as the app would not create it any more)
        $supplier = \App\Models\Supplier::create(['name' => 'S']);
        \App\Models\Receiving::create(['supplier_id' => $supplier->id, 'received_date' => '2026-12-01', 'terms' => 'cod', 'received_by' => 'x', 'created_by' => 1]);

        $this->artisan('osac:golive-check')
            ->expectsOutput('WARNING  Rows dated before the start date: 1 receiving(s). These may be test data (php artisan osac:clear-test-data).')
            ->assertExitCode(0);
    }
}
