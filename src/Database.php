<?php

declare(strict_types=1);

final class Database
{
    public static function connect(array $config): PDO
    {
        $path = (string) ($config['storage_path'] ?? __DIR__ . '/../storage/text-rotator.sqlite');
        $directory = dirname($path);

        if (!is_dir($directory)) {
            mkdir($directory, 0777, true);
        }

        $pdo = new PDO('sqlite:' . $path);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA busy_timeout = 5000');
        $pdo->exec('PRAGMA journal_mode = WAL');

        self::initializeSchema($pdo);

        return $pdo;
    }

    private static function initializeSchema(PDO $pdo): void
    {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS rotators (
                id TEXT PRIMARY KEY,
                edit_token TEXT NOT NULL UNIQUE,
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL,
                published_at TEXT NOT NULL,
                last_accessed_at TEXT DEFAULT NULL,
                access_count INTEGER NOT NULL DEFAULT 0
            )'
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS rotator_items (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                rotator_id TEXT NOT NULL,
                display_order INTEGER NOT NULL,
                content TEXT NOT NULL,
                FOREIGN KEY (rotator_id) REFERENCES rotators(id) ON DELETE CASCADE
            )'
        );

        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_rotator_items_rotator_id ON rotator_items(rotator_id, display_order)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_rotators_last_accessed_at ON rotators(last_accessed_at)');
    }
}
