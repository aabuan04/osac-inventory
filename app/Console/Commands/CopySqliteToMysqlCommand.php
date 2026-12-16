<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

// One-way copy of every record from the SQLite file into an empty MySQL database.
// The SQLite file is only read, never changed. Without --yes it only prints what it would do.
class CopySqliteToMysqlCommand extends Command
{
    protected $signature = 'osac:copy-sqlite-to-mysql {--sqlite= : Path of the SQLite file (default: database/database.sqlite)} {--yes : Really copy the data}';

    protected $description = 'Copy all data from the SQLite file into the empty MySQL database (run php artisan migrate first)';

    public function handle()
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->error('The current database is not MySQL. Set DB_CONNECTION=mysql first. Nothing was changed.');

            return 1;
        }

        $file = $this->option('sqlite') ?: database_path('database.sqlite');

        if (!is_file($file)) {
            $this->error('SQLite file not found: ' . $file);

            return 1;
        }

        config(['database.connections.osac_source' => ['driver' => 'sqlite', 'database' => $file, 'prefix' => '', 'foreign_key_constraints' => false]]);
        DB::purge('osac_source');
        $src = DB::connection('osac_source');
        $dst = DB::connection();

        $srcTables = collect($src->select("select name from sqlite_master where type = 'table' and name not like 'sqlite_%'"))->pluck('name')->all();
        $dstTables = collect($dst->select('show tables'))->map(function ($r) { return array_values((array) $r)[0]; })->all();

        $missing = array_values(array_diff($srcTables, $dstTables));

        if ($missing) {
            $this->error('These tables are in SQLite but not in MySQL: ' . implode(', ', $missing) . '. Run php artisan migrate first. Nothing was changed.');

            return 1;
        }

        $tables = array_values(array_diff($srcTables, ['migrations']));

        // A column that only SQLite has is skipped only when it is completely empty (an old unused column).
        // If it holds any value, stop, because that data would be lost.
        $columns = [];

        foreach ($tables as $t) {
            $s = collect($src->select('pragma table_info("' . $t . '")'))->pluck('name')->all();
            $d = collect($dst->select('show columns from `' . $t . '`'))->pluck('Field')->all();

            foreach (array_diff($s, $d) as $extra) {
                $used = $src->table($t)->whereNotNull($extra)->where($extra, '!=', '')->exists();

                if ($used) {
                    $this->error("Table {$t} has column {$extra} with data, but MySQL does not have that column. Nothing was changed.");

                    return 1;
                }

                $this->warn("Skipping empty column {$t}.{$extra} (not in MySQL).");
            }

            $columns[$t] = array_values(array_intersect($s, $d));
        }

        // The MySQL database must be empty (the users table is checked too)
        foreach ($tables as $t) {
            if ($dst->table($t)->count() > 0) {
                $this->error("MySQL table {$t} already has data. The copy needs an empty database. Nothing was changed.");

                return 1;
            }
        }

        $srcMigrations = $src->table('migrations')->pluck('migration')->sort()->values()->all();
        $dstMigrations = $dst->table('migrations')->pluck('migration')->sort()->values()->all();

        if ($srcMigrations !== $dstMigrations) {
            $this->warn('The migration lists are different between SQLite and MySQL. Make sure both have the same code version.');

            foreach (array_diff($srcMigrations, $dstMigrations) as $m) {
                $this->warn('  only in SQLite: ' . $m);
            }

            foreach (array_diff($dstMigrations, $srcMigrations) as $m) {
                $this->warn('  only in MySQL:  ' . $m);
            }
        }

        $this->line('Tables to copy: ' . count($tables));

        foreach ($tables as $t) {
            $this->line(sprintf('  %-32s %6d rows', $t, $src->table($t)->count()));
        }

        if (!$this->option('yes')) {
            $this->info('Nothing was copied. Run again with --yes to copy.');

            return 0;
        }

        $dst->statement('SET FOREIGN_KEY_CHECKS = 0');

        try {
            foreach ($tables as $t) {
                $src->table($t)->select($columns[$t])->orderByRaw('rowid')->chunk(500, function ($rows) use ($dst, $t) {
                    $dst->table($t)->insert($rows->map(function ($r) { return (array) $r; })->all());
                });
            }
        } finally {
            $dst->statement('SET FOREIGN_KEY_CHECKS = 1');
        }

        // Compare the number of rows table by table
        $bad = 0;

        foreach ($tables as $t) {
            $a = $src->table($t)->count();
            $b = $dst->table($t)->count();

            if ($a !== $b) {
                $bad++;
                $this->error("MISMATCH {$t}: SQLite {$a}, MySQL {$b}");
            }
        }

        if ($bad) {
            $this->error('Some tables do not match. Do not use this database. Drop it and start again.');

            return 1;
        }

        $this->info('Done. Every table has the same number of rows in MySQL as in SQLite.');

        return 0;
    }
}
