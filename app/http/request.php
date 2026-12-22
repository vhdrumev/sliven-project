<?php

class Request {

    protected array $get;
    protected array $post;
    protected array $files;
    protected array $cookies;
    protected array $server;
    protected array $headers;

    public function __construct()
    {
        $this->get = $_GET;
        $this->post = $_POST;
        $this->files = $_FILES;
        $this->cookies = $_COOKIE;
        $this->server = $_SERVER;
        $this->headers = $this->extractHeaders();
    }

    /**
     * @param string $key
     * @param mixed|null $default
     * @return mixed
     */
    public function get(string $key, mixed $default = null): mixed
    {
        return $this->get[$key] ?? $default;
    }

    /**
     * @return array
     */
    public function allGet(): array
    {
        return $this->get;
    }

    /**
     * @param string $key
     * @param mixed|null $default
     * @return mixed
     */
    public function post(string $key, mixed $default = null): mixed
    {
        return $this->post[$key] ?? $default;
    }

    /**
     * @return array
     */
    public function allPost(): array
    {
        return $this->post;
    }

    /**
     * @param string $key
     * @return array|null
     */
    public function file(string $key): ?array
    {
        return $this->files[$key] ?? null;
    }

    /**
     * @param string $key
     * @return bool
     */
    public function hasFile(string $key): bool
    {
        return isset($this->files[$key]) && $this->files[$key]['error'] === UPLOAD_ERR_OK;
    }

    /**
     * @param string $key
     * @param mixed|null $default
     * @return mixed
     */
    public function cookie(string $key, mixed $default = null): mixed
    {
        return $this->cookies[$key] ?? $default;
    }

    /**
     * @param string $key
     * @return bool
     */
    public function hasCookie(string $key): bool
    {
        return isset($this->cookies[$key]);
    }

    /**
     * @return array
     */
    protected function extractHeaders(): array
    {
        $headers = [];

        if (function_exists('getallheaders')) {
            foreach (getallheaders() as $name => $value)
                $headers[strtolower($name)] = $value;
            return $headers;
        }

        foreach ($this->server as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $name = strtolower(str_replace('_', '-', substr($key, 5)));
                $headers[$name] = $value;
            }
        }

        // This makes it so some of the server values get into the headers if not already present
        if (isset($this->server['CONTENT_TYPE']))
            $headers['content-type'] = $this->server['CONTENT_TYPE'];
        if (isset($this->server['CONTENT_LENGTH']))
            $headers['content-length'] = $this->server['CONTENT_LENGTH'];
        if (isset($this->server['CONTENT_MD5']))
            $headers['content-md5'] = $this->server['CONTENT_MD5'];

        return $headers;
    }

    /**
     * @param string $name
     * @param mixed|null $default
     * @return mixed
     */
    public function header(string $name, mixed $default = null): mixed
    {
        return $this->headers[strtolower($name)] ?? $default;
    }

    /**
     * @param bool $preferForwarded
     * @return string
     *
     * Use false if you want to return Proxy IP, use true if you want original client IP from X-Forwarded-For
     */
    public function ip(bool $preferForwarded = false): string
    {
        if ($preferForwarded && isset($this->server['HTTP_X_FORWARDED_FOR']))
            return trim(explode(',', $this->server['HTTP_X_FORWARDED_FOR'])[0]);
        return $this->server['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    /**
     * @param string $ip
     * @return bool
     */
    public static function isPublicIp(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }

    /**
     * @param string $ip
     * @return bool
     */
    public static function isPrivateIp(string $ip): bool
    {
        // return !self::isPublicIp($ip); // NOTE: If using an incorrect IP then it will return true
        // So then, technically this is a much safer version of the same method (notice that the code from earlier is still implemented here)
        return filter_var($ip, FILTER_VALIDATE_IP) !== false && !self::isPublicIp($ip);
    }

    /**
     * @return string
     */
    public function method(): string
    {
        return $this->server['REQUEST_METHOD'] ?? 'GET';
    }

    /**
     * @return bool
     */
    public function isPost(): bool
    {
        return $this->method() === 'POST';
    }

    /**
     * @return string
     */
    public function userAgent(): string
    {
        /*
         * Using the method just in case there are multiple user agents which can happen due to:
         * - Malformed requests
         * - Single header with comma-separated values
         * - Reverse proxies / gateways
         *
         * NOTE: HTTP/2 technically allows stricter rules (not recommended for now)
         */
        return explode("\n", $this->server['HTTP_USER_AGENT'])[0] ?? '';
    }

    /**
     * @return array
     */
    public function parseUserAgent(): array
    {
        $userAgent = $this->server['HTTP_USER_AGENT'] ?? '';

        // Using custom methods just because installing donatj/phpuseragentparser is more of a waste of time and recourses
        // Also if later is decided to use composer, just remember this comment.
        return [
            'browser' => $this->detectBrowser($userAgent),
            'os'      => $this->detectOS($userAgent),
            'device'  => $this->detectDevice($userAgent),
            'bot'     => $this->isBot($userAgent) ? 'bot' : 'user'
        ];
    }

    /**
     * @param string $userAgent
     * @return string
     */
    public function detectBrowser(string $userAgent): string
    {
        return match (true) {
            str_contains($userAgent, 'Edg/') => 'Edge',
            str_contains($userAgent, 'OPR/') => 'Opera',
            str_contains($userAgent, 'Chrome/') && !str_contains($userAgent, 'Edg/') => 'Chrome',
            str_contains($userAgent, 'Firefox/') => 'Firefox',
            str_contains($userAgent, 'Safari/') && !str_contains($userAgent, 'Chrome/') => 'Safari',
            default => 'Unknown',
        };
    }

    /**
     * @param string $userAgent
     * @return string
     */
    private function detectOS(string $userAgent): string
    {
        return match (true) {
            str_contains($userAgent, 'Windows NT 10') => 'Windows 10/11',
            str_contains($userAgent, 'Windows NT') => 'Windows',
            str_contains($userAgent, 'Android') => 'Android',
            str_contains($userAgent, 'iPhone') || str_contains($userAgent, 'iOS') => 'iOS',
            str_contains($userAgent, 'Mac OS X') => 'macOS',
            str_contains($userAgent, 'Linux') => 'Linux',
            default => 'Unknown',
        };
    }

    /**
     * @param string $userAgent
     * @return string
     */
    private function detectDevice(string $userAgent): string
    {
        return match (true) {
            str_contains($userAgent, 'iPad'), str_contains($userAgent, 'Tablet') => 'tablet',
            str_contains($userAgent, 'Mobile') || str_contains($userAgent, 'Android') || str_contains($userAgent, 'iPhone') => 'mobile',
            default => 'desktop',
        };
    }

    /**
     * @param string $userAgent
     * @return bool
     */
    private function isBot(string $userAgent): bool
    {
        $bots = [
            'Googlebot',
            'Bingbot',
            'DuckDuckBot',
            'Baiduspider',
            'YandexBot',
            'curl',
            'wget',
            'python',
            'bot',
            'crawler',
            'spider'
        ];

        $uaLower = strtolower($userAgent);

        foreach ($bots as $bot)
            if (str_contains($uaLower, strtolower($bot)))
                return true;
        return false;
    }

    /**
     * @return bool
     */
    public function isSecure(): bool
    {
        if (!empty($this->server['HTTPS']) && $this->server['HTTPS'] !== 'off')
            return true;

        // Just because 443 is the standard HTTPS port
        if (($this->server['SERVER_PORT'] ?? null) == 443)
            return true;

        if (!empty($this->server['HTTP_X_FORWARDED_PROTO']) && $this->server['HTTP_X_FORWARDED_PROTO'] === 'https')
            return true;
        return false;

        /* Basically the one-liner
        return !empty($this->server['HTTPS']) && $this->server['HTTPS'] !== 'off'
        || $this->server['SERVER_PORT'] ?? null) == 443
        || !empty($this->server['HTTP_X_FORWARDED_PROTO']) && $this->server['HTTP_X_FORWARDED_PROTO'] === 'https';
        */
    }

    /**
     * @return string
     */
    public function buildURLQueryString(): string
    {
        return http_build_query($this->get);
    }

    /**
     * @param array $changes
     * @return string
     */
    public function changeURLQueryString(array $changes = []): string
    {
        $query = $this->get;

        foreach ($changes as $key => $value) {
            if ($value === null) unset($query[$key]);
            else $query[$key] = $value;
        }
        return http_build_query($query);
    }

    /**
     * @param string $inputName
     * @param int $targetW
     * @param int $targetH
     * @param bool $center
     * @param int $quality
     * @return string
     */
    public function imageToWebp(string $inputName, int $targetW, int $targetH, bool $center = true, int $quality = 85): string
    {
        if (!extension_loaded('gd'))
            Logger::logMessage('request', 'GD extension is not enabled', 'critical');
        if (!isset($this->files[$inputName]))
            Logger::logMessage('request', sprintf('No file found for request key: %s', $inputName), 'warning');

        $file = $this->files[$inputName];

        if ($file['error'] !== UPLOAD_ERR_OK)
            Logger::logMessage('request', sprintf('Upload error code: %s', $file['error']), 'critical');

        $tmpPath = $file['tmp_name'];

        if (!is_uploaded_file($tmpPath))
            Logger::logMessage('request', 'Invalid uploaded file.', 'critical');

        [$srcW, $srcH, $type] = getimagesize($tmpPath);

        switch ($type) {
            case IMAGETYPE_JPEG:
                $src = imagecreatefromjpeg($tmpPath);
                break;
            case IMAGETYPE_PNG:
                $src = imagecreatefrompng($tmpPath);
                imagealphablending($src, true);
                imagesavealpha($src, true);
                break;
            case IMAGETYPE_WEBP:
                $src = imagecreatefromwebp($tmpPath);
                break;
            default:
                Logger::logMessage('request', 'Unsupported image type.');
        }

        $targetRatio = $targetW / $targetH;
        $srcRatio = $srcW / $srcH;

        if ($srcRatio > $targetRatio) {
            $cropH = $srcW;
            $cropW = (int)($srcH * $targetRatio);
        }
        else {
            $cropW = $srcW;
            $cropH = (int)($srcW * $targetRatio);
        }

        $srcX = $center ? (int)(($srcW - $cropW) / 2) : 0;
        $srcY = $center ? (int)(($srcH - $cropH) / 2) : 0;

        $dst = imagecreatetruecolor($targetW, $targetH);

        imagealphablending($dst, true);
        imagesavealpha($dst, true);

        $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefill($dst, 0, 0, $transparent);

        imagecopyresampled($dst, $src, 0, 0, $srcX, $srcY, $targetW, $targetH, $cropW, $cropH);

        $output = sys_get_temp_dir() . '/' . uniqid('img_', true) . '.webp';
        imagewebp($dst, $output, $quality);

        imagedestroy($src);
        imagedestroy($dst);

        return $output;
    }


}
