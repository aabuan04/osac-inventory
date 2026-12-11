<?php

namespace App\Console\Commands;

use App\Services\ImportDryRun;
use Illuminate\Console\Command;

class ImportDryRunCommand extends Command
{
    protected $signature = 'osac:import-dry-run {file : Path to the Excel (.xlsx) file}';

    protected $description = 'Read the old Excel file and report what an import would do. Saves NOTHING to the database.';

    public function handle()
    {
        $file = $this->argument('file');
        if (! is_file($file)) {
            $this->error('File not found: ' . $file);

            return 1;
        }

        $service = new ImportDryRun();
        $text = $service->text($service->run($file));

        $dir = storage_path('app');
        $out = $dir . DIRECTORY_SEPARATOR . 'import_report_' . date('Ymd_His') . '.txt';
        file_put_contents($out, $text);

        $this->line($text);
        $this->info('Report saved: ' . $out);

        return 0;
    }
}
