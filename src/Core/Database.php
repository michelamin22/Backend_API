<?php
namespace App\Core;

use PDO;
use PDOException;

/**
 * Conexión PDO única (singleton). Soporta SQLite (demo) y MySQL / MariaDB
 * (producción) sin cambios en el resto del código.
 */
class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $config = require __DIR__ . '/../../config/config.php';
        $db = $config['db'];

        if ($db['driver'] === 'sqlite') {
            $pdo = new PDO('sqlite:' . $db['sqlite']);
            $pdo->exec('PRAGMA foreign_keys = ON');
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            self::$pdo = $pdo;
            self::ensureSchema();
        } else {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                $db['host'], $db['port'], $db['database'], $db['charset']
            );
            $pdo = new PDO($dsn, $db['username'], $db['password']);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            self::$pdo = $pdo;
        }

        return self::$pdo;
    }

    /**
     * Crea el esquema automáticamente la primera vez (sólo SQLite / demo).
     */
    private static function ensureSchema(): void
    {
        $exists = self::$pdo
            ->query("SELECT name FROM sqlite_master WHERE type='table' AND name='clients'")
            ->fetch();

        if (!$exists) {
            $sql = file_get_contents(__DIR__ . '/../../database/schema.sqlite.sql');
            self::$pdo->exec($sql);
        }
    }
}
