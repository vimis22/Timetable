<?php

namespace App\Core;

use PDO;
use PDOException;

/**
 * Lazily creates and shares a single PDO connection per request.
 */
final class Database
{
    /** @var PDO|null */
    private static $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection === null) {
            $config = require APP_ROOT . '/config/database.php';

            try {
                $pdo = new PDO(
                    sprintf('pgsql:host=%s;port=%s;dbname=%s', $config['host'], $config['port'], $config['dbname']),
                    $config['user'],
                    $config['password']
                );
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            } catch (PDOException $e) {
                die('Database connection failed.');
            }

            self::$connection = $pdo;
        }

        return self::$connection;
    }
}
