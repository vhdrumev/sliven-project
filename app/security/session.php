<?php

class Session {

    /**
     * @return void
     */
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) return;

        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => isset($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Strict'
        ]);

        session_start();

        if (!isset($_SESSION['_init'])) {
            session_regenerate_id(true);
            $_SESSION['_init'] = true;
        }

        self::bindFingerprint();
    }

    /**
     * @return void
     */
    private static function bindFingerprint(): void
    {
        $fingerprint = hash('sha256',
            ($_SERVER['HTTP_USER_AGENT'] ?? '') .
            ($_SERVER['REMOTE_ADDR'] ?? '')
        );

        if (!isset($_SESSION['_fp'])) {
            $_SESSION['_fp'] = $fingerprint;
            return;
        }

        if (!hash_equals($_SESSION['_fp'], $fingerprint)) {
            session_destroy();
            http_response_code(403);
        }
    }

    /**
     * @return bool
     */
    public static function checkFingerprint(): bool
    {
        if (!isset($_SESSION['_fp'])) return false;

        $fingerprint = hash('sha256',
            ($_SERVER['HTTP_USER_AGENT'] ?? '') .
            ($_SERVER['REMOTE_ADDR'] ?? '')
        );

        return hash_equals($_SESSION['_fp'], $fingerprint);
    }

    /**
     * @return void
     */
    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    /**
     * @param string $key
     * @param mixed $value
     * @return void
     */
    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    /**
     * @param string $key
     * @param mixed|null $default
     * @return mixed
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    /**
     * @param string $key
     * @return bool
     */
    public static function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    /**
     * @param string $key
     * @return void
     */
    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /**
     * @return void
     */
    public static function clear(): void
    {
        session_unset();
    }

    /**
     * @return void
     */
    public static function destroy(): void
    {
        $_SESSION = [];
        session_destroy();
    }
}
