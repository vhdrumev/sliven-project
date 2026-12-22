<?php

class HTTPErrorException extends Exception {

    private const STATUS = [
        100 => 'Continue',
        101 => 'Switching Protocols',
        102 => 'Processing',
        103 => 'Early Hints',

        200 => 'OK',
        201 => 'Created',
        202 => 'Accepted',
        203 => 'Non-Authoritative Information',
        204 => 'No Content',
        205 => 'Reset Content',
        206 => 'Partial Content',
        207 => 'Multi-Status',
        208 => 'Already Reported',
        226 => 'IM Used',

        300 => 'Multiple Choices',
        301 => 'Moved Permanently',
        302 => 'Found',
        303 => 'See Other',
        304 => 'Not Modified',
        305 => 'Use Proxy',
        307 => 'Temporary Redirect',
        308 => 'Permanent Redirect',

        400 => 'Bad Request',
        401 => 'Unauthorized',
        402 => 'Payment Required',
        403 => 'Forbidden',
        404 => 'Not Found',
        405 => 'Method Not Allowed',
        406 => 'Not Acceptable',
        407 => 'Proxy Authentication Required',
        408 => 'Request Timeout',
        409 => 'Conflict',
        410 => 'Gone',
        411 => 'Length Required',
        412 => 'Precondition Failed',
        413 => 'Request Entity Too Large',
        414 => 'Request-URI Too Long',
        415 => 'Unsupported Media Type',
        416 => 'Requested Range Not Satisfiable',
        417 => 'Expectation Failed',
        418 => 'I\'m a teapot',
        421 => 'Misdirected Request',
        422 => 'Unprocessable Entity',
        423 => 'Locked',
        424 => 'Failed Dependency',
        425 => 'Too Early',
        426 => 'Upgrade Required',
        428 => 'Precondition Required',
        429 => 'Too Many Requests',
        431 => 'Request Header Fields Too Large',
        451 => 'Unavailable For Legal Reasons',

        500 => 'Internal Server Error',
        501 => 'Not Implemented',
        502 => 'Bad Gateway',
        503 => 'Service Unavailable',
        504 => 'Gateway Timeout',
        505 => 'HTTP Version Not Supported',
        506 => 'Variant Also Negotiates',
        507 => 'Insufficient Storage',
        508 => 'Loop Detected',
        510 => 'Not Extended',
        511 => 'Network Authentication Required'
    ];

    protected int $statusCode;

    public function __construct(int $statusCode, string $message = '') {
        $this->statusCode = $statusCode;
        parent::__construct($message ?: (self::getStatusText($statusCode) ?? 'Error'), $statusCode);
    }

    /**
     * @return int
     */
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * @param int $code
     * @return string|null
     */
    public static function getStatusText(int $code): ?string
    {
        return self::STATUS[$code] ?? null;
    }

    /**
     * @param int $statusCode
     * @param string $message
     * @return void
     * @throws HTTPErrorException
     */
    public static function abort(int $statusCode, string $message = ''): void
    {
        throw new HTTPErrorException($statusCode, $message);
    }

    /**
     * @param int $statusCode
     * @param string $message
     * @return void
     */
    public static function quickAbort(int $statusCode, string $message = ''): void
    {
        try { self::abort($statusCode, $message); }
        catch (HTTPErrorException $e) { HttpErrorException::handleHttpException($e); }
    }

    /**
     * @param int $code
     * @return string
     */
    public static function getHttpSeverity(int $code): string
    {
        return match (true) {
            $code >= 100 && $code < 200 => 'info',
            $code >= 200 && $code < 300 => 'success',
            $code >= 300 && $code < 400 => 'redirect',
            $code >= 400 && $code < 500 => 'warning',
            $code >= 500 => 'critical',
            default => 'unknown',
        };
    }

    /**
     * @param HTTPErrorException $e
     * @return never
     */
    public static function handleHttpException(HTTPErrorException $e): never
    {
        $code = $e->getStatusCode();
        http_response_code($code);

        $message = $e->getMessage();
        $text = self::STATUS[$code] ?? 'Unknown Status';

        $severity = self::getHttpSeverity($code);

        require __DIR__ . "/error-view.php";
        exit;
    }

}
