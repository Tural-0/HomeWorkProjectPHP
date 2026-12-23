<?php

/**
 * PDO Database connection manager (Singleton pattern).
 * Uses prepared statements and emulated-prepare disabled for SQL injection protection.
 */
class Database
{
    private static ?PDO $instance = null;

    private function __construct()
    {
    }

    /**
     * Returns the shared PDO connection instance.
     *
     * @throws RuntimeException If the database connection fails.
     */
    public static function getConnection(): PDO
    {
        if (self::$instance !== null) {
            return self::$instance;
        }

        $config = require __DIR__ . '/../config/database.php';

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $config['dbname'],
            $config['charset']
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            self::$instance = new PDO($dsn, $config['user'], $config['pass'], $options);
        } catch (PDOException $e) {
            error_log('Database connection error: ' . $e->getMessage());
            throw new RuntimeException(
                'Unable to connect to the database. Please check your Alwaysdata credentials in config/database.php.'
            );
        }

        return self::$instance;
    }
}
