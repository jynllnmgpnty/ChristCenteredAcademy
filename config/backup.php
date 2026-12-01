<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Backup Storage Configuration
    |--------------------------------------------------------------------------
    */
    'disk' => env('BACKUP_DISK', 'local'),
    'directory' => env('BACKUP_DIRECTORY', 'backups'),

    /*
    |--------------------------------------------------------------------------
    | Retention Policy
    |--------------------------------------------------------------------------
    | Automatically delete backups older than X days or when exceeding count,
    | while always preserving at least the last 3 safety snapshots.
    */
    'retention_days' => (int) env('BACKUP_RETENTION_DAYS', 30),
    'max_backups' => (int) env('BACKUP_MAX_COUNT', 50),
    'min_preserved' => 3,

    /*
    |--------------------------------------------------------------------------
    | Binary Executable Overrides (Optional)
    |--------------------------------------------------------------------------
    | When null, DatabaseDumper automatically detects standard Linux
    | /usr/bin/pg_dump and psql binaries or falls back to native PHP PDO.
    */
    'pg_dump_path' => env('PG_DUMP_PATH', null),
    'psql_path' => env('PSQL_PATH', null),

    /*
    |--------------------------------------------------------------------------
    | Safety & Disaster Recovery Policies
    |--------------------------------------------------------------------------
    | Automatically take a clean database safety dump immediately before
    | executing any restore operation.
    */
    'auto_snapshot_before_restore' => env('BACKUP_AUTO_PRE_RESTORE_SNAPSHOT', true),

    /*
    |--------------------------------------------------------------------------
    | Tables & Storage Directories Excluded from Dumps
    |--------------------------------------------------------------------------
    */
    'excluded_data_tables' => [
        // Transient cache/session tables where schema is dumped but volatile data skipped
        'sessions',
        'cache',
        'cache_locks',
        'jobs',
        'failed_jobs',
        'job_batches',
    ],

    'storage_media_paths' => [
        'app/public',
    ],
];
