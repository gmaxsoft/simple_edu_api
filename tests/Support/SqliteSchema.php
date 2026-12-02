<?php

declare(strict_types=1);

namespace App\Tests\Support;

use PDO;

final class SqliteSchema
{
    public static function migrate(PDO $pdo): void
    {
        $pdo->exec(
            'CREATE TABLE products (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                description TEXT NULL,
                price REAL NOT NULL CHECK (price >= 0),
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );
    }
}
