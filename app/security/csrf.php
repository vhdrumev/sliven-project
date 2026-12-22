<?php

class CSRF {

    /**
     * @param string $formId
     * @return string
     */
    public static function generate(string $formId): string
    {
        Session::start();

        try { $token = bin2hex(random_bytes(32)); }
        catch (Throwable $exception) { throw new RuntimeException('Cryptographically secure randomness unavailable.', 0, $exception); }

        $_SESSION['_csrf'][$formId] = [
            'token' => $token,
            'time'  => hrtime(true)
        ];

        return $token;
    }

    /**
     * @param string $formId
     * @param string|null $token
     * @return bool
     */
    public static function validate(string $formId, ?string $token): bool
    {
        Session::start();

        if (!$token || !isset($_SESSION['_csrf'][$formId])) return false;

        $stored = $_SESSION['_csrf'][$formId];
        $ttl = 600e9;                          // 10 Minutes - 600 * 1,000,000,000 nanoseconds

        if (hrtime(true) - $stored['time'] > $ttl) {
            unset($_SESSION['_csrf'][$formId]);
            return false;
        }

        if (!hash_equals($stored['token'], $token))
            return false;

        unset($_SESSION['_csrf'][$formId]);

        return true;
    }
}
