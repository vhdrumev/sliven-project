<?php

class Response {

    /**
     * @param string $url
     * @param int $code
     * @return never
     */
    public static function redirect(string $url, int $code = 302): never
    {
        header(sprintf('Location: %s', $url), 1, $code);
        exit;
    }

    /**
     * @param int $code
     * @return never
     */
    public static function status(int $code = 302): never
    {
        http_response_code($code);
        exit;
    }

    /**
     * @param array $messages
     * @param int $code
     * @return never
     */
    public static function __message(array $messages, int $code = 200): never
    {
        http_response_code($code);
        exit;
    }

}
