<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ClearTestDataCommand extends Command
{
    protected $signature = 'osac:clear-test-data';

    protected $description = 'Clear all products, sales, receiving, cash and report data (keeps the staff accounts). Use it after a dry run.';

    // Tables that are never cleared
    const KEEP = ['users', 'migrations', 'password_resets', 'password_reset_tokens', 'failed_jobs', 'personal_access_tokens', 'sqlite_sequence'];

    public function handle(BackupService $backup)
    {
        // Written for SQLite only; refuse anywhere else so a hosted database is never cleared by mistake
        if (DB::connection()->getDriverName() !== 'sqlite') {
            $this->error('This command only works with SQLite. Nothing was changed.');

            return 1;
        }

        $tables = collect(DB::select("select name from sqlite_master where type = 'table' and name not like 'sqlite_%'"))
            ->pluck('name')
            ->reject(function ($t) { return in_array($t, self::KEEP, true); })
            ->values();

        $this->warn('This clears ALL products, stock, sales, receivings, payments, cash records and the activity log.');
        $this->warn('Staff accounts are kept. A backup is made first.');

        if ($this->ask('Type CLEAR to continue') !== 'CLEAR') {
            $this->info('Cancelled. Nothing was changed.');

            return 1;
        }

        $name = $backup->run('manual');
        $this->info('Backup made: ' . $name . ' (in the Backup page)');

        // Tables are cleared in any order, so the foreign key check is off until we are done
        DB::statement('PRAGMA foreign_keys = OFF');

        DB::transaction(function () use ($tables) {
            foreach ($tables as $t) {
                DB::table($t)->delete();
            }

            if (DB::table('sqlite_master')->where('name', 'sqlite_sequence')->exists()) {
                DB::table('sqlite_sequence')->whereIn('name', $tables->all())->delete();
            }
        });

        DB::statement('PRAGMA foreign_keys = ON');

        $this->info('Done. Cleared ' . $tables->count() . ' tables. Staff accounts were kept.');

        return 0;
    }
}
