<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Writes a SQL backup of the whole database (structure and all rows) to a temporary file.
 * Works on MySQL (the live site) and SQLite (local). Cache, sessions and queue tables are skipped.
 */
class DatabaseBackup
{
    private const SKIP = ['cache', 'cache_locks', 'sessions', 'jobs', 'job_batches', 'failed_jobs'];

    public function write(): string
    {
        $dir = storage_path('app/backups');
        if (! is_dir($dir)) {
            mkdir($dir, 0700, true);
        }
        $file = $dir.'/magicframes-backup-'.now()->format('Y-m-d-His').'-'.Str::lower(Str::random(6)).'.sql';
        $fh = fopen($file, 'w');
        $driver = DB::connection()->getDriverName();

        fwrite($fh, "-- Magic Frames database backup\n-- Created: ".now()->toDateTimeString()."\n\nSET FOREIGN_KEY_CHECKS=0;\n\n");

        foreach (collect(Schema::getTables())->pluck('name') as $table) {
            if (in_array($table, self::SKIP, true)) {
                continue;
            }
            fwrite($fh, $this->createStatement($driver, $table).";\n\n");
            $columns = Schema::getColumnListing($table);
            $list = '`'.implode('`, `', $columns).'`';
            $batch = [];
            foreach (DB::table($table)->cursor() as $row) {
                $batch[] = '('.implode(', ', array_map(fn ($v) => $this->value($v), (array) $row)).')';
                if (count($batch) === 100) {
                    fwrite($fh, "INSERT INTO `{$table}` ({$list}) VALUES\n".implode(",\n", $batch).";\n");
                    $batch = [];
                }
            }
            if ($batch) {
                fwrite($fh, "INSERT INTO `{$table}` ({$list}) VALUES\n".implode(",\n", $batch).";\n");
            }
            fwrite($fh, "\n");
        }

        fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($fh);

        return $file;
    }

    private function createStatement(string $driver, string $table): string
    {
        if ($driver === 'sqlite') {
            return (string) DB::selectOne("select sql from sqlite_master where type = 'table' and name = ?", [$table])->sql;
        }

        return (string) collect(DB::select('SHOW CREATE TABLE `'.$table.'`'))->first()->{'Create Table'};
    }

    private function value(mixed $v): string
    {
        if ($v === null) {
            return 'NULL';
        }
        if (is_bool($v)) {
            return $v ? '1' : '0';
        }
        if (is_int($v) || is_float($v)) {
            return (string) $v;
        }

        return DB::connection()->getPdo()->quote((string) $v);
    }
}
