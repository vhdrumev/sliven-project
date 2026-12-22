<?php

class Cookie {

    protected static string $path = '/';
    protected static bool $secure = true;
    protected static bool $httpOnly = true;
    protected static string $sameSite = 'Strict';

    protected static ?Encryption $encryption = null;

    /**
     * @param string $key
     * @param string $value
     * @param int $lifetime
     * @return bool
     */
    public static function set(string $key, string $value, int $lifetime = 86400): bool
    {
        $path = App::configGet('cookie.path', self::$path);
        $secure = App::configGet('cookie.secure', self::$secure);
        $httpOnly = App::configGet('cookie.http-only', self::$httpOnly);
        $sameSite = App::configGet('cookie.same-site', self::$sameSite);

        $_COOKIE[$key] = $value;

        return setcookie($key, $value, [
            'expires'  => time() + $lifetime,
            'path'     => $path,
            'secure'   => $secure,
            'httponly' => $httpOnly,
            'samesite' => $sameSite
        ]);
    }

    /**
     * @param string $key
     * @param mixed|null $default
     * @return mixed
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        return $_COOKIE[$key] ?? $default;
    }

    /**
     * @param string $key
     * @return bool
     */
    public static function has(string $key): bool
    {
        return isset($_COOKIE[$key]);
    }

    /**
     * @param string $key
     * @return bool
     */
    public static function remove(string $key): bool
    {
        unset($_COOKIE[$key]);

        return setcookie($key, '', [
            'expires'  => time() - 3600,
            'path'     => App::configGet('cookie.path', self::$path),
            'secure'   => App::configGet('cookie.secure', self::$secure) && isset($_SERVER['HTTPS']),
            'httponly' => App::configGet('cookie.http-only', self::$httpOnly),
            'samesite' => App::configGet('cookie.same-site', self::$sameSite)
        ]);
    }

    /**
     * @param string $key
     * @return bool
     */
    public static function forget(string $key): bool
    {
        // This method is basically the previous one, but we have both for consistency.
        return self::remove($key);
    }

    /**
     * @return void
     */
    public static function clear(): void
    {
        foreach ($_COOKIE as $key => $value)
            self::remove($key);
    }

    /**
     * @return Encryption
     * @throws Exception
     */
    protected static function encryption(): Encryption
    {
        return self::$encryption ??= Encryption::fromEnv(App::configGet('cookie.encryption-env'), true);
    }

    /**
     * @param string $key
     * @param mixed $value
     * @param int $lifetime
     * @return bool
     * @throws Exception
     */
    public static function setEncrypted(string $key, mixed $value, int $lifetime = 86400): bool
    {
        return self::set($key, base64_encode(self::encryption()->encrypt(serialize($value))), $lifetime);
    }

    /**
     * @param string $key
     * @param mixed|null $default
     * @return mixed
     */
    public static function getEncrypted(string $key, mixed $default = null): mixed
    {
        if (!self::has($key)) return $default;

        try {
            return unserialize(
                self::encryption()->decrypt(
                    base64_decode(self::get($key), true)
                ), ['allowed_classes' => false]
            );
        } catch (Throwable $exception) { return $default; }
    }

    /**
     * @param string $key
     * @param mixed $value
     * @param int $lifetime
     * @return bool
     * @throws JsonException
     */
    public static function setJson(string $key, mixed $value, int $lifetime = 86400): bool
    {
        return self::set($key, json_encode($value, JSON_THROW_ON_ERROR), $lifetime);
    }

    /**
     * @param string $key
     * @param mixed|null $default
     * @return mixed
     */
    public static function getJson(string $key, mixed $default = null): mixed
    {
        if (!self::has($key)) return $default;

        // NOTE: Do not use this because the json_last_error() will happen before decoding, so it checks the previous JSON operation and not this one.
        /*
        return json_last_error() === JSON_ERROR_NONE
            ? json_decode(self::get($key), true)
            : $default;
        */

        // Instead this approach is must cleaner and better.
        $value = json_decode(self::get($key), true);
        return json_last_error() === JSON_ERROR_NONE ? $value : $default;
    }

}
