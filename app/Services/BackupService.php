<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

// Copies of the database. A backup is a full SQLite file made with VACUUM INTO,
// which gives a consistent copy even while the system is in use.
class BackupService
{
    const KEEP_AUTO = 30;

    public function dir()
    {
        $dir = config('osac.backup_dir') ?: storage_path('app/backups');

        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        return $dir;
    }

    // The file backup only works with SQLite. On MySQL (hosted) the provider makes the backups.
    public function supported()
    {
        return DB::connection()->getDriverName() === 'sqlite';
    }

    // $kind: 'manual' or 'auto'. The backup is a .zip that holds a copy of the database file.
    public function run($kind = 'manual')
    {
        if (!$this->supported()) {
            throw new \RuntimeException('File backup is only available with SQLite. Use the database provider\'s backup.');
        }

        $base = 'osac_' . $kind . '_' . date('Ymd_His');
        $name = $base . '.zip';
        $n = 1;

        while (file_exists($this->dir() . DIRECTORY_SEPARATOR . $name)) {
            $name = $base . '_' . $n++ . '.zip';
        }

        $path = $this->dir() . DIRECTORY_SEPARATOR . $name;
        $tmp = tempnam(sys_get_temp_dir(), 'osacdb');
        @unlink($tmp);   // VACUUM INTO needs a file that does not exist yet

        try {
            DB::connection()->getPdo()->exec("VACUUM INTO '" . str_replace("'", "''", $tmp) . "'");

            $zip = new \ZipArchive();

            if ($zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('Could not create the backup file.');
            }

            $zip->addFile($tmp, 'database.sqlite');
            $zip->addFromString('README.txt', "OSAC Inventory System backup, made " . date('F d, Y h:i A') . ".\r\nThis is a safety copy of all records. Do not open it. To restore it, ask the person who maintains the system.\r\n");
            $zip->close();
        } finally {
            @unlink($tmp);
        }

        if ($kind === 'auto') {
            $this->prune();
        }

        return $name;
    }

    // One automatic backup per day, made when someone opens the dashboard
    public function autoDaily()
    {
        if (!$this->supported()) {
            return null;
        }

        if ($this->hasToday('auto')) {
            return null;
        }

        return $this->run('auto');
    }

    public function hasToday($kind)
    {
        return count(glob($this->dir() . DIRECTORY_SEPARATOR . 'osac_' . $kind . '_' . date('Ymd') . '_*.zip')) > 0;
    }

    public function files()
    {
        $rows = [];

        foreach (glob($this->dir() . DIRECTORY_SEPARATOR . 'osac_*.zip') as $f) {
            $rows[] = ['name' => basename($f), 'size' => filesize($f), 'time' => filemtime($f), 'kind' => strpos(basename($f), 'osac_auto_') === 0 ? 'Automatic' : 'Manual'];
        }

        usort($rows, function ($a, $b) { return [$b['time'], $b['name']] <=> [$a['time'], $a['name']]; });

        return $rows;
    }

    // The name the person sees when downloading, e.g. OSAC_Backup_2026-12-06_10-07PM.zip
    public function friendlyName($path)
    {
        return 'OSAC_Backup_' . date('Y-m-d_h-iA', filemtime($path)) . '.zip';
    }

    public function path($name)
    {
        if (!preg_match('/^osac_(auto|manual)_\d{8}_\d{6}(_\d+)?\.zip$/', $name)) {
            return null;
        }

        $path = $this->dir() . DIRECTORY_SEPARATOR . $name;

        return is_file($path) ? $path : null;
    }

    protected function prune()
    {
        $auto = array_values(array_filter($this->files(), function ($f) { return $f['kind'] === 'Automatic'; }));

        foreach (array_slice($auto, self::KEEP_AUTO) as $old) {
            @unlink($this->dir() . DIRECTORY_SEPARATOR . $old['name']);
        }
    }
}
