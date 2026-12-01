<?php

namespace App\Services\Backup;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

class DatabaseDumper
{
    /**
     * Resolve the absolute path to pg_dump binary.
     */
    public static function getDumpBinaryPath(): string
    {
        $configured = config('backup.pg_dump_path');
        if ($configured && @file_exists($configured)) {
            return $configured;
        }

        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            $candidates = glob('C:\\Program Files\\PostgreSQL\\*\\bin\\pg_dump.exe') ?: [];
            foreach ($candidates as $cand) {
                if (@file_exists($cand)) {
                    return $cand;
                }
            }

            return 'pg_dump.exe';
        }

        foreach (['/usr/bin/pg_dump', '/usr/local/bin/pg_dump'] as $cand) {
            if (@file_exists($cand)) {
                return $cand;
            }
        }

        return 'pg_dump';
    }

    /**
     * Resolve the absolute path to psql binary.
     */
    public static function getRestoreBinaryPath(): string
    {
        $configured = config('backup.psql_path');
        if ($configured && @file_exists($configured)) {
            return $configured;
        }

        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            $candidates = glob('C:\\Program Files\\PostgreSQL\\*\\bin\\psql.exe') ?: [];
            foreach ($candidates as $cand) {
                if (@file_exists($cand)) {
                    return $cand;
                }
            }

            return 'psql.exe';
        }

        foreach (['/usr/bin/psql', '/usr/local/bin/psql'] as $cand) {
            if (@file_exists($cand)) {
                return $cand;
            }
        }

        return 'psql';
    }

    /**
     * Resolve active PostgreSQL connection parameters (supports DB_URL / DATABASE_URL or discrete vars).
     */
    protected function resolvePgsqlConfig(): array
    {
        $connectionName = config('database.default', 'pgsql');
        $dbConfig = config("database.connections.{$connectionName}", config('database.connections.pgsql', []));

        $url = $dbConfig['url'] ?? null;
        if (is_string($url) && $url !== '') {
            $parsed = parse_url($url);
            if (is_array($parsed)) {
                parse_str($parsed['query'] ?? '', $queryParams);
                return [
                    'host' => $parsed['host'] ?? ($dbConfig['host'] ?? '127.0.0.1'),
                    'port' => (string) ($parsed['port'] ?? ($dbConfig['port'] ?? '5432')),
                    'database' => isset($parsed['path']) ? ltrim($parsed['path'], '/') : ($dbConfig['database'] ?? 'postgres'),
                    'username' => isset($parsed['user']) ? urldecode($parsed['user']) : ($dbConfig['username'] ?? 'postgres'),
                    'password' => isset($parsed['pass']) ? urldecode($parsed['pass']) : ($dbConfig['password'] ?? ''),
                    'sslmode' => $queryParams['sslmode'] ?? ($dbConfig['sslmode'] ?? 'prefer'),
                ];
            }
        }

        return [
            'host' => $dbConfig['host'] ?? '127.0.0.1',
            'port' => (string) ($dbConfig['port'] ?? '5432'),
            'database' => $dbConfig['database'] ?? 'postgres',
            'username' => $dbConfig['username'] ?? 'postgres',
            'password' => $dbConfig['password'] ?? '',
            'sslmode' => $dbConfig['sslmode'] ?? 'prefer',
        ];
    }

    /**
     * Export database to raw SQL or gzip compressed SQL.
     */
    public function dump(string $targetPath, bool $compressGzip = true): bool
    {
        $driver = DB::connection()->getDriverName();

        $tempSqlFile = $compressGzip
            ? sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cca_dump_' . uniqid() . '.sql'
            : $targetPath;

        $targetDir = dirname($targetPath);
        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0755, true);
        }

        $success = false;

        if ($driver === 'pgsql') {
            $pg = $this->resolvePgsqlConfig();
            $binary = self::getDumpBinaryPath();

            try {
                $cmd = [
                    $binary,
                    '--host=' . $pg['host'],
                    '--port=' . $pg['port'],
                    '--username=' . $pg['username'],
                    '--dbname=' . $pg['database'],
                    '--no-owner',
                    '--no-acl',
                    '--clean',
                    '--if-exists',
                ];

                $excludedDataTables = config('backup.excluded_data_tables', []);
                foreach ($excludedDataTables as $exTable) {
                    $cmd[] = '--exclude-table-data=public.' . $exTable;
                }

                $env = [];
                if ($pg['password'] !== '') {
                    $env['PGPASSWORD'] = $pg['password'];
                }
                if (!empty($pg['sslmode'])) {
                    $env['PGSSLMODE'] = $pg['sslmode'];
                }

                $process = new Process($cmd, null, $env);
                $process->setTimeout(300);

                $fileHandle = fopen($tempSqlFile, 'w');
                if ($fileHandle) {
                    $process->run(function ($type, $buffer) use ($fileHandle) {
                        if ($type === Process::OUT) {
                            fwrite($fileHandle, $buffer);
                        }
                    });
                    fclose($fileHandle);

                    if ($process->isSuccessful() && file_exists($tempSqlFile) && filesize($tempSqlFile) > 0) {
                        $success = true;
                    } else {
                        Log::warning('pg_dump binary process failed: ' . $process->getErrorOutput() . ' - Falling back to PDO export.');
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('pg_dump exception encountered: ' . $e->getMessage() . ' - Falling back to PDO export.');
            }
        }

        // Native PHP PDO fallback (also handles SQLite test/local environments)
        if (!$success) {
            $success = $this->dumpViaPdo($tempSqlFile);
        }

        if (!$success) {
            if (file_exists($tempSqlFile) && $tempSqlFile !== $targetPath) {
                @unlink($tempSqlFile);
            }
            throw new \RuntimeException('Failed to create database dump via both pg_dump and PDO exporter.');
        }

        if ($compressGzip) {
            $this->gzipCompress($tempSqlFile, $targetPath);
            @unlink($tempSqlFile);
        }

        return true;
    }

    /**
     * Restore database from an uncompressed or .gz SQL file.
     */
    public function restore(string $sourcePath): bool
    {
        if (!file_exists($sourcePath)) {
            throw new \InvalidArgumentException("Backup file does not exist at path: {$sourcePath}");
        }

        $isGzipped = str_ends_with(strtolower($sourcePath), '.gz');
        $sqlFilePath = $sourcePath;

        if ($isGzipped) {
            $sqlFilePath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cca_restore_' . uniqid() . '.sql';
            $this->gzipDecompress($sourcePath, $sqlFilePath);
        }

        $driver = DB::connection()->getDriverName();
        $restored = false;

        if ($driver === 'pgsql') {
            $pg = $this->resolvePgsqlConfig();
            $binary = self::getRestoreBinaryPath();

            try {
                $cmd = [
                    $binary,
                    '--host=' . $pg['host'],
                    '--port=' . $pg['port'],
                    '--username=' . $pg['username'],
                    '--dbname=' . $pg['database'],
                    '--set=ON_ERROR_STOP=off',
                ];

                $env = [];
                if ($pg['password'] !== '') {
                    $env['PGPASSWORD'] = $pg['password'];
                }
                if (!empty($pg['sslmode'])) {
                    $env['PGSSLMODE'] = $pg['sslmode'];
                }

                $process = new Process($cmd, null, $env);
                $process->setTimeout(600);

                $fileHandle = fopen($sqlFilePath, 'r');
                if ($fileHandle) {
                    $process->setInput($fileHandle);
                    $process->run();
                    fclose($fileHandle);

                    if ($process->isSuccessful()) {
                        $restored = true;
                    } else {
                        Log::warning('psql binary restore failed: ' . $process->getErrorOutput() . ' - Falling back to PDO restore.');
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('psql binary restore exception: ' . $e->getMessage() . ' - Falling back to PDO restore.');
            }
        }

        if (!$restored) {
            $restored = $this->restoreViaPdo($sqlFilePath);
        }

        if ($isGzipped && file_exists($sqlFilePath)) {
            @unlink($sqlFilePath);
        }

        if (!$restored) {
            throw new \RuntimeException('Database restore failed across all execution strategies.');
        }

        return true;
    }

    /**
     * Fallback PDO Exporter for PostgreSQL (Supabase) and SQLite.
     */
    protected function dumpViaPdo(string $destSqlFile): bool
    {
        $handle = fopen($destSqlFile, 'w');
        if (!$handle) {
            return false;
        }

        $driver = DB::connection()->getDriverName();
        $excludedData = config('backup.excluded_data_tables', []);

        fwrite($handle, "-- CCA High-Fidelity PDO Database Dump ({$driver})\n");
        fwrite($handle, "-- Generated: " . date('Y-m-d H:i:s') . "\n\n");

        if ($driver === 'pgsql') {
            $tables = DB::select("SELECT tablename FROM pg_tables WHERE schemaname = 'public' ORDER BY tablename");
            $tableNames = array_map(fn ($row) => $row->tablename, $tables);
        } else {
            $tables = DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name");
            $tableNames = array_map(fn ($row) => $row->name, $tables);
        }

        foreach ($tableNames as $tableName) {
            if (in_array($tableName, $excludedData, true)) {
                continue;
            }

            if ($driver === 'pgsql') {
                fwrite($handle, "TRUNCATE TABLE \"{$tableName}\" RESTART IDENTITY CASCADE;\n");
            } else {
                fwrite($handle, "DELETE FROM \"{$tableName}\";\n");
            }

            $rows = DB::table($tableName)->cursor();
            $columns = null;
            $batch = [];
            $batchCount = 0;

            foreach ($rows as $row) {
                $rowArr = (array) $row;
                if ($columns === null) {
                    $columns = array_map(fn ($col) => "\"{$col}\"", array_keys($rowArr));
                }

                $values = array_map(function ($val) {
                    if (is_null($val)) {
                        return 'NULL';
                    }
                    if (is_bool($val)) {
                        return $val ? 'TRUE' : 'FALSE';
                    }
                    return DB::getPdo()->quote((string) $val);
                }, array_values($rowArr));

                $batch[] = '(' . implode(', ', $values) . ')';
                $batchCount++;

                if ($batchCount >= 100) {
                    $colList = implode(', ', $columns);
                    fwrite($handle, "INSERT INTO \"{$tableName}\" ({$colList}) VALUES\n" . implode(",\n", $batch) . ";\n");
                    $batch = [];
                    $batchCount = 0;
                }
            }

            if (!empty($batch) && $columns !== null) {
                $colList = implode(', ', $columns);
                fwrite($handle, "INSERT INTO \"{$tableName}\" ({$colList}) VALUES\n" . implode(",\n", $batch) . ";\n\n");
            }

            if ($driver === 'pgsql' && $columns !== null && in_array('"id"', $columns, true)) {
                fwrite($handle, "SELECT setval(pg_get_serial_sequence('\"{$tableName}\"', 'id'), COALESCE((SELECT MAX(id) FROM \"{$tableName}\"), 1), (SELECT COUNT(*) > 0 FROM \"{$tableName}\"));\n\n");
            }
        }

        fclose($handle);
        return true;
    }

    /**
     * Fallback PDO Importer executing multi-line statements.
     */
    protected function restoreViaPdo(string $sqlFile): bool
    {
        $handle = fopen($sqlFile, 'r');
        if (!$handle) {
            return false;
        }

        $buffer = '';
        while (($line = fgets($handle)) !== false) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '--') || str_starts_with($trimmed, '/*')) {
                continue;
            }

            $buffer .= $line;
            if (str_ends_with($trimmed, ';')) {
                try {
                    DB::unprepared($buffer);
                } catch (\Throwable $e) {
                    Log::error('PDO SQL execution error during restore: ' . $e->getMessage());
                }
                $buffer = '';
            }
        }

        fclose($handle);
        return true;
    }

    /**
     * Compress file into GZIP stream.
     */
    protected function gzipCompress(string $source, string $destination): void
    {
        $srcHandle = fopen($source, 'rb');
        $destHandle = gzopen($destination, 'wb9');

        while (!feof($srcHandle)) {
            gzwrite($destHandle, fread($srcHandle, 1024 * 512));
        }

        fclose($srcHandle);
        gzclose($destHandle);
    }

    /**
     * Decompress GZIP stream into file.
     */
    protected function gzipDecompress(string $source, string $destination): void
    {
        $srcHandle = gzopen($source, 'rb');
        $destHandle = fopen($destination, 'wb');

        while (!gzeof($srcHandle)) {
            fwrite($destHandle, gzread($srcHandle, 1024 * 512));
        }

        gzclose($srcHandle);
        fclose($destHandle);
    }
}
