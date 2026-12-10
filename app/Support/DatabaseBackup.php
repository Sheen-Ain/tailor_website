<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PDO;
use Throwable;

class DatabaseBackup
{
    private const TABLES = ['customers', 'measurements', 'orders', 'order_items'];

    public function path(): string
    {
        abort_unless(DB::connection()->getDriverName() === 'sqlite', 503);
        $path = realpath(DB::connection()->getDatabaseName());
        abort_unless($path !== false, 503);

        return $path;
    }

    public function snapshot(string $prefix = 'backup'): string
    {
        $directory = dirname($this->path()).DIRECTORY_SEPARATOR.'backups';
        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new \RuntimeException('Cannot create backup directory.');
        }
        $path = $directory.DIRECTORY_SEPARATOR.$prefix.'-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(6)).'.sqlite';
        $connection = $this->connect();
        $connection->exec('VACUUM INTO '.$connection->quote($path));

        return $path;
    }

    private function connect(): PDO
    {
        $pdo = new PDO('sqlite:'.$this->path(), null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $pdo->exec('PRAGMA busy_timeout = 5000');

        return $pdo;
    }

    public function restore(string $upload): string
    {
        $connection = $this->connect();
        $connection->exec('PRAGMA trusted_schema = OFF');
        $connection->exec('ATTACH DATABASE '.$connection->quote($upload).' AS saved');
        try {
            if ($connection->query('PRAGMA saved.integrity_check')->fetchColumn() !== 'ok') {
                throw new \RuntimeException('Invalid backup.');
            }
            foreach (self::TABLES as $table) {
                $live = $connection->query("SELECT sql FROM main.sqlite_master WHERE type = 'table' AND name = '$table'")->fetchColumn();
                $saved = $connection->query("SELECT sql FROM saved.sqlite_master WHERE type = 'table' AND name = '$table'")->fetchColumn();
                if (! $live || $live !== $saved) {
                    throw new \RuntimeException('Incompatible backup schema.');
                }
            }
            if ($connection->query('PRAGMA saved.foreign_key_check')->fetch() !== false) {
                throw new \RuntimeException('Invalid relationships.');
            }
        } catch (Throwable $error) {
            throw ValidationException::withMessages(['backup' => __('settings.invalid')]);
        }

        // Reserve the writer before taking the recovery snapshot. Other readers can continue.
        $connection->exec('PRAGMA foreign_keys = OFF');
        $connection->exec('BEGIN IMMEDIATE');
        try {
            $recovery = $this->snapshot('before-restore');
            foreach (array_reverse(self::TABLES) as $table) {
                $connection->exec("DELETE FROM main.\"$table\"");
            }
            foreach (self::TABLES as $table) {
                $connection->exec("INSERT INTO main.\"$table\" SELECT * FROM saved.\"$table\"");
            }
            if ($connection->query('PRAGMA main.foreign_key_check')->fetch() !== false) {
                throw new \RuntimeException('Restore failed integrity validation.');
            }
            $connection->exec('COMMIT');
        } catch (Throwable $error) {
            $connection->exec('ROLLBACK');
            throw $error;
        }

        return basename($recovery);
    }
}
