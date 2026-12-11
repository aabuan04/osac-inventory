<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BackupTest extends TestCase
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
        $this->dir = sys_get_temp_dir() . '/osac_bk_' . uniqid();
        config(['osac.backup_dir' => $this->dir, 'osac.backup_in_tests' => true]);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($this->dir);
        DB::disconnect('sqlite');
        @unlink($this->dbFile);
        parent::tearDown();
    }

    private function admin()
    {
        $u = User::factory()->create();
        $u->is_admin = true;
        $u->save();

        return $u;
    }

    public function test_backup_file_contains_the_data()
    {
        $this->actingAs($this->admin());
        Product::create(['product_code' => 'A1', 'name' => 'Rice', 'category' => 'x', 'unit' => 'kg', 'unit_price' => 1, 'sales_unit_price' => 2, 'stock' => 5]);

        $this->post('/backup-run')->assertSessionHasNoErrors()->assertRedirect('/backup');

        $files = glob($this->dir . '/osac_manual_*.zip');
        $this->assertCount(1, $files);

        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($files[0]) === true);
        $db = sys_get_temp_dir() . '/osac_check_' . uniqid() . '.sqlite';
        file_put_contents($db, $zip->getFromName('database.sqlite'));
        $this->assertNotFalse($zip->getFromName('README.txt'));

        $copy = new \PDO('sqlite:' . $db);
        $this->assertEquals('Rice', $copy->query('select name from products')->fetchColumn());
        $this->assertEquals('ok', $copy->query('pragma integrity_check')->fetchColumn());
        $copy = null;
        @unlink($db);
    }

    public function test_only_admin_can_open_backup_pages()
    {
        $staff = User::factory()->create();
        $this->actingAs($staff);
        $this->get('/backup')->assertStatus(403);
        $this->post('/backup-run')->assertStatus(403);
        $this->post('/backup-download-now')->assertStatus(403);
        $this->assertEmpty(glob($this->dir . '/*') ?: []);
    }

    public function test_download_now_and_download_by_name()
    {
        $this->actingAs($this->admin());
        $res = $this->post('/backup-download-now')->assertOk();
        $this->assertMatchesRegularExpression('/OSAC_Backup_\d{4}-\d{2}-\d{2}_\d{2}-\d{2}[AP]M\.zip/', $res->headers->get('content-disposition'));

        $name = basename(glob($this->dir . '/osac_manual_*.zip')[0]);
        $this->get('/backup-file/' . $name)->assertOk();
        $page = $this->get('/backup')->assertOk()->assertSee('Download Backup')->getContent();
        $this->assertStringNotContainsString('.sqlite</td>', $page);
        $this->assertStringNotContainsString($name . '<', $page);

        // names that are not backups, or try to leave the folder, are refused
        $this->get('/backup-file/..%2F.env')->assertStatus(404);
        $this->get('/backup-file/osac_manual_20200101_000000.zip')->assertStatus(404);
        $this->get('/backup-file/notabackup.zip')->assertStatus(404);
    }

    public function test_automatic_daily_backup_runs_once_a_day_from_the_dashboard()
    {
        $this->actingAs(User::factory()->create());   // staff opens the dashboard
        $this->get('/dashboard')->assertOk();
        $this->get('/dashboard')->assertOk();

        $this->assertCount(1, glob($this->dir . '/osac_auto_*.zip'));
    }

    public function test_only_the_last_30_automatic_backups_are_kept()
    {
        $this->actingAs($this->admin());
        @mkdir($this->dir, 0775, true);

        for ($i = 1; $i <= 32; $i++) {
            $f = $this->dir . '/osac_auto_2026' . str_pad(intdiv($i, 28) + 1, 2, '0', STR_PAD_LEFT) . str_pad($i % 28 + 1, 2, '0', STR_PAD_LEFT) . '_010101.zip';
            file_put_contents($f, 'x');
            touch($f, time() - 86400 * (40 - $i));
        }
        $manual = $this->dir . '/osac_manual_20260101_010101.zip';
        file_put_contents($manual, 'x');
        touch($manual, time() - 86400 * 100);

        app(\App\Services\BackupService::class)->run('auto');

        $this->assertCount(30, glob($this->dir . '/osac_auto_*.zip'));
        $this->assertFileExists($manual);   // manual backups are never deleted
    }
}
