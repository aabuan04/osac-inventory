<?php

namespace Tests\Feature;

use App\Services\ImportDryRun;
use App\Services\XlsxWriter;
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

    public function test_dry_run_recognizes_the_combined_receiving_workbook_without_treating_summaries_as_sales()
    {
        $path = tempnam(storage_path('app'), 'import_dry_run_');

        try {
            XlsxWriter::make('Sheet1', [
                ['Date Received', 'Supplier Name', 'Transaction Type', 'Product Name / Description', 'Quantity / Volume', 'Unit of Measurement', 'Unit Price (PHP)', 'Total Amount (PHP)', 'Sales (Unit)', 'Sales (peso)', 'Quantity left (unit)'],
                ['2026-01-05', 'Example Cooperative', 'Consignment', 'Coffee', 10, 'packs', 20, 200, 3, 60, 7],
                [null, null, null, 'Tea', 5, 'packs', 15, 75, null, null, null],
            ], array_fill(0, 11, 18), $path);

            $service = new ImportDryRun();
            $before = $this->snapshot();
            $report = $service->run($path);

            $this->assertSame($before, $this->snapshot());
            $this->assertSame('receiving', $report['sheets'][0]['type']);
            $this->assertSame(1, $report['sheets'][0]['header_row']);
            $this->assertSame(2, $report['receiving']['ok']);
            $this->assertCount(1, $report['receiving']['suppliers']);
            $this->assertSame(1, $report['receiving']['sales_summary_rows']);
            $this->assertSame(1, $report['receiving']['stock_left_rows']);
            $this->assertEmpty($report['sales']);
            $this->assertStringContainsString('not treated as individual sales', $service->text($report));
        } finally {
            @unlink($path);
        }
    }
}
