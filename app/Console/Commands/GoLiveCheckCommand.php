<?php

namespace App\Console\Commands;

use App\Models\CashOpening;
use App\Models\PastDelivery;
use App\Models\Receiving;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\SystemStart;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

// Read-only checklist before the system goes live. It never changes anything.
class GoLiveCheckCommand extends Command
{
    protected $signature = 'osac:golive-check';
    protected $description = 'Print OK or WARNING for each go-live item (read-only)';

    private $warnings = 0;

    public function handle()
    {
        $this->line('OSAC go-live check (nothing is changed)');
        $this->line('');

        // Database
        $driver = config('database.default');
        $dbFile = config('database.connections.' . $driver . '.database');
        if ($driver === 'sqlite' && $dbFile && $dbFile !== ':memory:' && file_exists($dbFile)) {
            $this->ok('Database: sqlite, file ' . $dbFile);
        } elseif ($driver === 'sqlite' && $dbFile === ':memory:') {
            $this->warn_('Database: sqlite in memory (nothing is saved).');
        } else {
            $this->warn_('Database: driver "' . $driver . '"' . ($driver === 'sqlite' ? ', file not found: ' . $dbFile : '. Expected sqlite.'));
        }

        // Timezone
        $tz = config('app.timezone');
        $tz === 'Asia/Manila' ? $this->ok('Timezone: Asia/Manila') : $this->warn_('Timezone is "' . $tz . '". It should be Asia/Manila.');

        try {
            // Start date
            $start = SystemStart::date();
            $start ? $this->ok('System start date: ' . $start) : $this->warn_('System start date is not set (System Settings).');

            // Opening cash
            $cash = CashOpening::orderByDesc('id')->first();
            $cash ? $this->ok('Opening cash: Php ' . number_format((float) $cash->amount, 2) . ' on ' . substr($cash->date, 0, 10)) : $this->warn_('Opening cash is not set (Daily Cash Report).');

            // Opening stock
            $withOpening = StockMovement::where('type', 'opening')->distinct()->count('product_id');
            $withOpening > 0 ? $this->ok('Products with an opening stock movement: ' . $withOpening) : $this->warn_('No product has an opening stock movement (Opening Stock page).');

            // Staff accounts
            $users = User::count();
            $admins = User::where('is_admin', true)->count();
            if ($users === 0 || $admins === 0) {
                $this->warn_('Staff accounts: ' . $users . ' (admins: ' . $admins . '). There must be at least one admin.');
            } else {
                $this->ok('Staff accounts: ' . $users . ' (admins: ' . $admins . ')');
            }

            // Test rows
            if ($start) {
                $sales = Sale::whereDate('sale_date', '<', $start)->count();
                $recs = Receiving::whereDate('received_date', '<', $start)->count();
                $hist = PastDelivery::whereNull('voided_at')->whereDate('delivery_date', '<', $start)->count();
                $parts = [];
                if ($sales) { $parts[] = $sales . ' sale(s)'; }
                if ($recs) { $parts[] = $recs . ' receiving(s)'; }
    
                // Supplier Records before the start date are normal history, so only sales and receivings are test rows
                if ($sales || $recs) {
                    $this->warn_('Rows dated before the start date: ' . implode(', ', $parts) . '. These may be test data (php artisan osac:clear-test-data).');
                } else {
                    $this->ok('No sales or receivings dated before the start date' . ($hist ? ' (' . $hist . ' supplier record(s) are history, which is fine)' : ''));
                }
            } else {
                $this->warn_('Test rows could not be checked because the start date is not set.');
            }

            // Last backup. The folder is only looked at, never created, so this command changes nothing.
            $dir = config('osac.backup_dir') ?: storage_path('app/backups');
            $files = is_dir($dir) ? glob($dir . DIRECTORY_SEPARATOR . 'osac_*.zip') : [];
            if ($files) {
                $latest = max(array_map('filemtime', $files));
                $this->ok('Last backup: ' . date('Y-m-d H:i', $latest));
            } else {
                $this->warn_('No backup found yet.');
            }
        } catch (\Throwable $e) {
            $this->warn_('The database could not be read: ' . $e->getMessage());
        }

        $this->line('');
        $this->line($this->warnings ? $this->warnings . ' warning(s).' : 'All OK.');

        return 0;
    }

    private function ok($text)
    {
        $this->line('OK       ' . $text);
    }

    private function warn_($text)
    {
        $this->warnings++;
        $this->line('WARNING  ' . $text);
    }
}
