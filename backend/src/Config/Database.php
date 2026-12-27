<?php
declare(strict_types=1);
namespace Riad\Config;

use PDO;
use RuntimeException;

final class Database {
    public static function connect(array $config): PDO {
        foreach (['db_host','db_database','db_username','db_password'] as $key) {
            if ($config[$key] === null || $config[$key] === '') throw new RuntimeException('Database configuration is incomplete. Set backend/.env.');
        }
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $config['db_host'], $config['db_port'], $config['db_database']);
        return new PDO($dsn, $config['db_username'], $config['db_password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
    }
}
