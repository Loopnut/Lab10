<?php
$db_host = '127.0.0.1';
$db_name = 'LAB10';
$db_user = 'root';
$db_pass = '';
$redis_host = '127.0.0.1';
$redis_port = 6379;

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4'
];

function getDb(): PDO
{
    global $db_host, $db_name, $db_user, $db_pass, $options;

    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4";
        $pdo = new PDO($dsn, $db_user, $db_pass, $options);
    }

    return $pdo;
}

function getRedis(): ?Redis
{
    global $redis_host, $redis_port;

    static $redis = null;
    if ($redis !== null) {
        return $redis;
    }

    if (!class_exists('Redis')) {
        return null;
    }

    try {
        $redis = new Redis();
        $redis->connect($redis_host, $redis_port);
        return $redis;
    } catch (Throwable $exception) {
        return null;
    }
}

function redisAvailable(): bool
{
    return getRedis() !== null;
}

function cacheGet(string $key): ?string
{
    $redis = getRedis();
    if ($redis === null) {
        return null;
    }

    $value = $redis->get($key);
    return $value === false ? null : $value;
}

function cacheSet(string $key, string $value, int $ttl = 300): void
{
    $redis = getRedis();
    if ($redis === null) {
        return;
    }

    $redis->setex($key, $ttl, $value);
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
