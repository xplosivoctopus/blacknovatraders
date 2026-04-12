<?php
// File: includes/cache.php

function bnt_cache_enabled(): bool
{
    return class_exists('Redis');
}

function bnt_cache_client(): ?Redis
{
    static $client = false;

    if ($client !== false) {
        return $client;
    }

    if (!bnt_cache_enabled()) {
        $client = null;
        return $client;
    }

    try {
        $redis = new Redis();
        if (!$redis->connect('127.0.0.1', 6379, 0.25)) {
            $client = null;
            return $client;
        }

        $redis->setOption(Redis::OPT_READ_TIMEOUT, 0.25);
        $client = $redis;
        return $client;
    } catch (Throwable $exception) {
        $client = null;
        return $client;
    }
}

function bnt_cache_namespace(): string
{
    static $namespace = null;

    if ($namespace !== null) {
        return $namespace;
    }

    global $db;

    $prefix = '';
    if (isset($db) && is_object($db) && isset($db->prefix)) {
        $prefix = (string) $db->prefix;
    }

    $namespace = 'bnt:' . sha1(__DIR__ . '|' . $prefix);
    return $namespace;
}

function bnt_cache_key(string $scope, array $parts = array()): string
{
    return bnt_cache_namespace() . ':' . trim($scope) . ':' . sha1(json_encode($parts));
}

function &bnt_cache_request_store(): array
{
    static $requestCache = array();
    return $requestCache;
}

function bnt_cache_get(string $key)
{
    $requestCache = &bnt_cache_request_store();

    if (array_key_exists($key, $requestCache)) {
        return $requestCache[$key];
    }

    $redis = bnt_cache_client();
    if ($redis === null) {
        return null;
    }

    try {
        $payload = $redis->get($key);
        if ($payload === false) {
            return null;
        }

        $value = unserialize($payload);
        $requestCache[$key] = $value;
        return $value;
    } catch (Throwable $exception) {
        return null;
    }
}

function bnt_cache_set(string $key, $value, int $ttl): bool
{
    $requestCache = &bnt_cache_request_store();
    $requestCache[$key] = $value;

    $redis = bnt_cache_client();
    if ($redis === null) {
        return false;
    }

    try {
        return (bool) $redis->setex($key, max(1, $ttl), serialize($value));
    } catch (Throwable $exception) {
        return false;
    }
}

function bnt_cache_remember(string $key, int $ttl, callable $resolver)
{
    $cached = bnt_cache_get($key);
    if ($cached !== null) {
        return $cached;
    }

    $value = $resolver();
    bnt_cache_set($key, $value, $ttl);
    return $value;
}
?>
