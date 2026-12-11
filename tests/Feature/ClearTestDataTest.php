<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ClearTestDataTest extends TestCase
{
    // A real temporary database file: a backup cannot be made inside the transaction RefreshDatabase uses
    private $dir;
    private $dbFile;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dbFile = sys_get_temp_dir() . '/osac_test_' . uniqid() . '.sqlite';
        touch($this->dbFile);
        config(['database.connections.sqlite.database' => $this->dbFile]);
        DB::purge('sqlite');
        $this->artisan('migrate', ['--force' => true]);
        $this->dir = sys_get_temp_dir() . '/osac_clear_' . uniqid();
        config(['osac.backup_dir' => $this->dir, 'osac.backup_in_tests' => true]);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($this->dir);
        DB::purge('sqlite');
        @unlink($this->dbFile);
        parent::tearDown();
    }

    private function addData()
    {
        $this->actingAs(User::factory()->create(['email' => 'keep@a.com']));
        $this->post('/receiving-save', ['supplier_name' => 'S', 'received_date' => '2026-10-01', 'terms' => 'cod',
            'items' => [['name' => 'Rice', 'quantity' => 5, 'unit' => 'sack', 'unit_price' => 50, 'sale_price' => 100]]])->assertSessionHasNoErrors();
        $this->post('/sale-save', ['sale_date' => '2026-10-02', 'payment_mode' => 'credit', 'buyer_name' => 'Ana',
            'items' => [['name' => 'Rice', 'quantity' => 1]]])->assertSessionHasNoErrors();
        $this->post('/expense-save', ['date' => '2026-10-02', 'category' => 'Fuel', 'description' => 'x', 'amount' => 10, 'method' => 'cash'])->assertSessionHasNoErrors();
    }

    public function test_it_clears_records_but_keeps_accounts()
    {
        $this->addData();
        $this->assertGreaterThan(0, Product::count());

        $this->artisan('osac:clear-test-data')->expectsQuestion('Type CLEAR to continue', 'CLEAR')->assertExitCode(0);

        foreach (['products', 'sales', 'sale_items', 'receivings', 'receiving_items', 'stock_movements', 'expenses', 'audit_logs', 'suppliers'] as $t) {
            $this->assertDatabaseCount($t, 0);
        }
        $this->assertDatabaseHas('users', ['email' => 'keep@a.com']);
        $this->assertNotEmpty(glob($this->dir . '/*.zip'));
    }

    public function test_it_changes_nothing_unless_clear_is_typed()
    {
        $this->addData();

        $this->artisan('osac:clear-test-data')->expectsQuestion('Type CLEAR to continue', 'yes')->assertExitCode(1);

        $this->assertGreaterThan(0, Product::count());
    }
}
