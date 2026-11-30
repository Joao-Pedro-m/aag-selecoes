<?php

declare(strict_types=1);

namespace App\Database;

use PDO;

final class Connection
{
    private static ?PDO $pdo = null;

    public static function dbPath(): string
    {
        $envPath = getenv('SQLITE_DB_PATH');
        if (is_string($envPath) && trim($envPath) !== '') {
            return $envPath;
        }
        return dirname(__DIR__, 2) . '/storage/database.sqlite';
    }

    public static function get(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $path = self::dbPath();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $isNew = !is_file($path) || filesize($path) === 0;

        $pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        $pdo->exec('PRAGMA foreign_keys = ON;');
        $pdo->exec('PRAGMA busy_timeout = 5000;');
        try {
            $pdo->exec('PRAGMA journal_mode = WAL;');
        } catch (\Throwable) {
            $pdo->exec('PRAGMA journal_mode = DELETE;');
        }

        self::$pdo = $pdo;

        if ($isNew || !Migrator::isInitialized($pdo)) {
            Migrator::migrateAndSeed($pdo);
        }

        return self::$pdo;
    }

    public static function reset(): void
    {
        self::$pdo = null;
        $path = self::dbPath();
        foreach ([$path, $path . '-wal', $path . '-shm', $path . '-journal'] as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        self::get();
    }
}
