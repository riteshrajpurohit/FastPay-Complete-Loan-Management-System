<?php
declare(strict_types=1);

/**
 * Simple PDO wrapper using a single shared connection.
 */
class DB
{
    private static ?\PDO $pdo = null;

    /**
     * Get the shared PDO instance.
     */
    public static function getConnection(): \PDO
    {
        if (self::$pdo instanceof \PDO) {
            return self::$pdo;
        }

        // Expect $config from config/config.php
        global $config;
        $db = $config['db'];

        $dsn = sprintf(
            '%s:host=%s;port=%d;dbname=%s;charset=%s',
            $db['driver'],
            $db['host'],
            $db['port'],
            $db['name'],
            $db['charset']
        );

        $options = [
            \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
            \PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        self::$pdo = new \PDO($dsn, $db['user'], $db['pass'], $options);

        return self::$pdo;
    }

    /**
     * Helper to run a prepared statement.
     *
     * @param string $sql
     * @param array<string, mixed>|array<int, mixed> $params
     */
    public static function query(string $sql, array $params = []): \PDOStatement
    {
        $pdo = self::getConnection();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt;
    }
}


