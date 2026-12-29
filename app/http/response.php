<?php

class Response {

    /**
     * @param string $url
     * @param int $code
     * @return never
     */
    public static function redirect(string $url, int $code = 302): never
    {
        header(sprintf('Location: %s', $url), true, $code);
        exit;
    }

    /**
     * Redirects to the previous page, but only inside this site
     * @param string $fallback
     * @return never
     */
    public static function back(string $fallback = '/'): never
    {
        $referer = parse_url($_SERVER['HTTP_REFERER'] ?? '');
        $host = parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST);

        if (empty($referer['host']) || $referer['host'] !== $host)
            self::redirect($fallback);

        // Only one leading slash, because //something.com would leave the site
        $url = '/' . ltrim($referer['path'] ?? '', '/\\');

        if (isset($referer['query']))
            $url .= '?' . $referer['query'];

        self::redirect($url);
    }

    /**
     * @param int $code
     * @return never
     */
    public static function status(int $code = 200): never
    {
        http_response_code($code);
        exit;
    }

    /**
     * @return never
     */
    public static function noContent(): never
    {
        self::status(204);
    }

    /**
     * @param string $name
     * @param string $value
     * @return void
     */
    public static function header(string $name, string $value): void
    {
        header(sprintf('%s: %s', $name, $value));
    }

    /**
     * @return void
     */
    public static function noCache(): void
    {
        self::header('Cache-Control', 'no-store, max-age=0');
    }

    /**
     * @param string $name
     * @param string $value
     * @param int $seconds 0 means until the browser is closed
     * @param bool $httpOnly Use false only if JavaScript must read the cookie
     * @return bool
     */
    public static function cookie(string $name, string $value, int $seconds = 0, bool $httpOnly = true): bool
    {
        return setcookie($name, $value, [
            'expires'  => $seconds === 0 ? 0 : time() + $seconds,
            'path'     => '/',
            'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => $httpOnly,
            'samesite' => 'Lax'
        ]);
    }

    /**
     * @param string $name
     * @return bool
     */
    public static function forgetCookie(string $name): bool
    {
        return self::cookie($name, '', -3600);
    }

    /**
     * @param mixed $data
     * @param int $code
     * @return never
     */
    public static function json(mixed $data, int $code = 200): never
    {
        $body = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);

        if ($body === false) {
            $code = 500;
            $body = '{"success":false,"messages":["Could not encode the response."]}';
        }

        self::send($body, 'application/json', $code);
    }

    /**
     * @param array $messages
     * @param int $code
     * @return never
     */
    public static function message(array $messages, int $code = 200): never
    {
        self::json(['success' => $code < 400, 'messages' => $messages], $code);
    }

    /**
     * Old name, kept so the existing calls still work
     * @param array $messages
     * @param int $code
     * @return never
     */
    public static function __message(array $messages, int $code = 200): never
    {
        self::message($messages, $code);
    }

    /**
     * @param string $message
     * @param int $code
     * @return never
     */
    public static function error(string $message, int $code = 400): never
    {
        self::message([$message], $code);
    }

    /**
     * @param string $html
     * @param int $code
     * @return never
     */
    public static function html(string $html, int $code = 200): never
    {
        self::send($html, 'text/html', $code);
    }

    /**
     * @param string $text
     * @param int $code
     * @return never
     */
    public static function text(string $text, int $code = 200): never
    {
        self::send($text, 'text/plain', $code);
    }

    /**
     * NOTE: never pass a path that comes straight from the user
     * @param string $path
     * @param string|null $name
     * @return never
     */
    public static function download(string $path, ?string $name = null): never
    {
        if (!is_file($path) || !is_readable($path))
            self::status(404);

        $name = str_replace(["\r", "\n", '"', '\\', '/'], '_', $name ?? basename($path));

        while (ob_get_level() > 0)
            ob_end_clean();

        self::header('Content-Type', 'application/octet-stream');
        self::header('Content-Disposition', sprintf('attachment; filename="%s"; filename*=UTF-8\'\'%s', $name, rawurlencode($name)));
        self::header('Content-Length', (string) filesize($path));
        self::header('X-Content-Type-Options', 'nosniff');

        readfile($path);
        exit;
    }

    /**
     * @param string $body
     * @param string $type
     * @param int $code
     * @return never
     */
    private static function send(string $body, string $type, int $code): never
    {
        http_response_code($code);
        self::header('Content-Type', $type . '; charset=utf-8');
        self::header('X-Content-Type-Options', 'nosniff');

        echo $body;
        exit;
    }

}