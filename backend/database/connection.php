<?php

function goodlife_db()
{
    static $connection = null;
    if ($connection instanceof PDO) {
        return $connection;
    }

    $configPath = __DIR__ . '/config.local.php';
    $config = [];
    if (is_file($configPath)) {
        $loaded = require $configPath;
        if (!is_array($loaded)) {
            throw new RuntimeException('Database config must return an array.');
        }
        $config = $loaded;
    }

    $readSetting = static function ($key, $environmentVariable, $default = null) use ($config) {
        $environmentValue = getenv($environmentVariable);
        if (is_string($environmentValue) && $environmentValue !== '') {
            return $environmentValue;
        }
        return $config[$key] ?? $default;
    };

    $host = $readSetting('host', 'DB_HOST', '127.0.0.1');
    $port = $readSetting('port', 'DB_PORT', 3306);
    $database = $readSetting('database', 'DB_DATABASE');
    $username = $readSetting('username', 'DB_USERNAME');
    $password = $readSetting('password', 'DB_PASSWORD');

    if (!is_file($configPath) && (!is_string($database) || $database === '' || !is_string($username) || $username === '')) {
        throw new RuntimeException('Database config missing. Set DB_* environment variables or copy database/config.example.php to database/config.local.php.');
    }

    if (!is_string($host) || $host === '' ||
        !is_numeric($port) || (int)$port < 1 || (int)$port > 65535 ||
        !is_string($database) || $database === '' ||
        !is_string($username) || $username === '' ||
        !is_string($password) || $password === '' ||
        $password === 'REPLACE_WITH_YOUR_LOCAL_DATABASE_PASSWORD') {
        throw new RuntimeException('Database config has missing or placeholder connection settings.');
    }

    $dsn = 'mysql:host=' . $host . ';port=' . (int)$port .
        ';dbname=' . $database . ';charset=utf8mb4';
    $connection = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 5,
    ]);

    return $connection;
}
