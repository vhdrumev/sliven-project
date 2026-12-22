<?php

class RateLimiter
{

    /**
     * @param string $key
     * @param int $maxAttempts
     * @param int $decay
     * @return bool
     */
    public static function attempt(string $key, int $maxAttempts, int $decay): bool
    {
        $timestamps = self::load($key);
        $timestamps = self::prune($timestamps, $decay);

        if (count($timestamps) >= $maxAttempts) {
            self::save($key, $timestamps);
            return false;
        }

        $timestamps[] = time();

        self::save($key, $timestamps);

        return true;
    }

    /**
     * @param string $key
     * @return void
     */
    public static function clear(string $key): void
    {
        $path = self::path($key);
        if (file_exists($path)) unlink($path);
    }

    /**
     * @param string $key
     * @param int $maxAttempts
     * @param int $decay
     * @return int
     */
    public static function remaining(string $key, int $maxAttempts, int $decay): int
    {
        $timestamps = self::prune(self::load($key), $decay);
        return max(0, $maxAttempts - count($timestamps));
    }

    /**
     * @param string $key
     * @param int $decay
     * @return int
     */
    public static function retryAfter(string $key, int $decay): int
    {
        $timestamps = self::prune(self::load($key), $decay);

        if (empty($timestamps))
            return 0;
        return max(0, ($timestamps[0] + $decay) - time());
    }

    /**
     * @param string $key
     * @param int $decay
     * @return int
     */
    public static function hits(string $key, int $decay): int
    {
        return count(self::prune(self::load($key), $decay));
    }

    /**
     * @param string $key
     * @return string
     */
    private static function path(string $key): string
    {
        return App::storagePath('rate-limiter') . '/' . sha1($key) . '.json';
    }

    /**
     * @param string $key
     * @return array
     */
    private static function load(string $key): array
    {
        $path = self::path($key);

        if (!file_exists($path))
            return [];

        $handle = fopen($path, 'r');

        if (!$handle)
            return [];

        flock($handle, LOCK_SH);

        $contents = stream_get_contents($handle);

        flock($handle, LOCK_UN);
        fclose($handle);

        $data = json_decode($contents, true);

        return $data['timestamps'] ?? [];
    }

    /**
     * @param string $key
     * @param array $timestamps
     * @return void
     */
    private static function save(string $key, array $timestamps): void
    {
        $path = self::path($key);

        $handle = fopen($path, 'c+');

        if (!$handle)
            return;

        flock($handle, LOCK_EX);

        ftruncate($handle, 0);
        rewind($handle);

        fwrite($handle, json_encode([
            'timestamps' => array_values($timestamps)
        ], JSON_PRETTY_PRINT));

        fflush($handle);

        flock($handle, LOCK_UN);

        fclose($handle);
    }

    /**
     * @param array $timestamps
     * @param int $decay
     * @return array
     */
    private static function prune(array $timestamps, int $decay): array
    {
        $now = time();

        return array_values(array_filter(
            $timestamps,
            fn ($timestamp) => ($timestamp + $decay) > $now
        ));
    }
}