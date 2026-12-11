<?php

namespace Tests\Feature;

use App\Services\ImportDryRun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ImportDryRunTest extends TestCase
{
    use RefreshDatabase;

    private function sample()
    {
        return base_path('database/samples/OSAC_Sales_SAMPLE.xlsx');
    }

    private function snapshot()
    {
        $out = [];
        foreach (DB::select("select name from sqlite_master where type='table' and name not like 'sqlite_%'") as $t) {
            $out[$t->name] = DB::table($t->name)->count();
        }

        return $out;
    }

    public function test_dry_run_changes_nothing_in_the_database()
    {
        \App\Models\Product::create(['product_code' => 'P1', 'name' => 'Bigas (kg)', 'category' => 'Bigas', 'unit' => 'kg', 'unit_price' => 48, 'sales_unit_price' => 60, 'stock' => 5, 'reorder_level' => 1]);
        $before = $this->snapshot();
        $stock = DB::table('products')->value('stock');

        $this->artisan('osac:import-dry-run', ['file' => $this->sample()])->assertExitCode(0);

        $this->assertSame($before, $this->snapshot());
        $this->assertEquals($stock, DB::table('products')->value('stock'));
        foreach (glob(storage_path('app/import_report_*.txt')) as $f) {
            @unlink($f);
        }
    }

    public function test_report_finds_the_known_problems_in_the_sample()
    {
        $s = new ImportDryRun();
        $r = $s->run($this->sample());

        $this->assertCount(5, $r['sheets']);
        $this->assertEquals(15000, $r['cash']['opening']);
        $this->assertEquals(1650.5, array_sum(array_column($r['credit'], 'balance')));
        $this->assertEquals(7, $r['sales']['ok']);
        $this->assertEquals(4, $r['sales']['bad']);
        $this->assertArrayHasKey('Juan Dela Cruz (Planning)', $r['buyers_co']);
        $this->assertArrayHasKey('Mantika (1 L)', $r['unknown_items']);

        $flat = array_map('implode', array_map(function ($g) { sort($g); return $g; }, $r['similar']));
        $this->assertTrue(count(array_filter($r['similar'], function ($g) { return in_array('Toyo (500 ml)', $g) && in_array('Toyo 500ml', $g); })) === 1);
        $this->assertTrue(count(array_filter($r['similar'], function ($g) { return in_array('Sukarap', $g) && in_array('sukarap, 1 lit', $g); })) >= 1);

        $text = $s->text($r);
        $this->assertStringContainsString('nothing was saved', $text);
        $this->assertStringContainsString('"two" is not a number', $text);
        $this->assertStringContainsString('11/32/2026', $text);
    }
}
