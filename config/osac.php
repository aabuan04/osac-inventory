<?php

return [
    // Where database backups are kept. Empty means storage/app/backups
    'backup_dir' => env('OSAC_BACKUP_DIR', null),

    // Automatic daily backup is skipped while running tests, unless a test turns this on
    'backup_in_tests' => false,
];
