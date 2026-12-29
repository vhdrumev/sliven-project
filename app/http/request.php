<?php

class Request {

    protected array $get;
    protected array $post;
    protected array $files;
    protected array $cookies;
    protected array $server;
    protected array $headers;
    protected ?string $rawBody = null;
    protected ?array $jsonBody = null;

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
     * Everything that was sent: GET, then POST, then JSON (the later ones win)
     * @return array
     */
    public function all(): array
    {
        return array_replace($this->get, $this->post, $this->isJson() ? $this->json() : []);
    }

    /**
     * @param string $key
     * @param mixed|null $default
     * @return mixed
     */
    public function input(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $default;
    }

    /**
     * @param string $key
     * @return bool
     */
    public function has(string $key): bool
    {
        return array_key_exists($key, $this->all());
    }

    /**
     * @param array $keys
     * @return array
     */
    public function only(array $keys): array
    {
        return array_intersect_key($this->all(), array_flip($keys));
    }

    /**
     * @param string $key
     * @param string $default
     * @return string
     */
    public function string(string $key, string $default = ''): string
    {
        $value = $this->input($key);

        return is_scalar($value) ? trim((string) $value) : $default;
    }

    /**
     * @param string $key
     * @param int $default
     * @return int
     */
    public function integer(string $key, int $default = 0): int
    {
        $value = filter_var($this->input($key), FILTER_VALIDATE_INT);

        return $value === false ? $default : $value;
    }

    /**
     * @param string $key
     * @param bool $default
     * @return bool
     */
    public function boolean(string $key, bool $default = false): bool
    {
        $value = $this->input($key);

        if ($value === null) return $default;

        return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $default;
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
            $headers['content-type'] ??= $this->server['CONTENT_TYPE'];
        if (isset($this->server['CONTENT_LENGTH']))
            $headers['content-length'] ??= $this->server['CONTENT_LENGTH'];
        if (isset($this->server['CONTENT_MD5']))
            $headers['content-md5'] ??= $this->server['CONTENT_MD5'];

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
     * @return string|null
     */
    public function bearerToken(): ?string
    {
        // Apache sometimes hides the Authorization header, so the server values are checked too
        $header = $this->header('authorization')
            ?? $this->server['HTTP_AUTHORIZATION']
            ?? $this->server['REDIRECT_HTTP_AUTHORIZATION']
            ?? '';

        return preg_match('/^Bearer\s+(\S+)$/i', trim($header), $matches) ? $matches[1] : null;
    }

    /**
     * The body can be asked for many times, but it is read only once
     * @return string
     */
    public function rawBody(): string
    {
        return $this->rawBody ??= (string) file_get_contents('php://input');
    }

    /**
     * True when the body of the request is JSON (the editor's save / presence calls)
     * @return bool
     */
    public function isJson(): bool
    {
        $type = strtolower((string) $this->header('content-type', ''));

        return str_contains($type, 'application/json') || str_contains($type, '+json');
    }

    /**
     * Decoded JSON body, or [] when the body is empty / not valid JSON
     * @return array
     */
    public function json(): array
    {
        if ($this->jsonBody !== null) return $this->jsonBody;

        $decoded = json_decode($this->rawBody(), true);

        return $this->jsonBody = is_array($decoded) ? $decoded : [];
    }

    /**
     * @return bool
     */
    public function isAjax(): bool
    {
        return strtolower((string) $this->header('x-requested-with', '')) === 'xmlhttprequest';
    }

    /**
     * True when the answer should be JSON instead of a page
     * @return bool
     */
    public function wantsJson(): bool
    {
        return $this->isAjax()
            || $this->isJson()
            || str_contains(strtolower((string) $this->header('accept', '')), 'application/json');
    }

    /**
     * @param bool $preferForwarded
     * @return string
     *
     * Use false if you want to return Proxy IP, use true if you want original client IP from X-Forwarded-For
     * NOTE: X-Forwarded-For can be faked, so use true only behind a proxy you trust
     */
    public function ip(bool $preferForwarded = false): string
    {
        if ($preferForwarded && isset($this->server['HTTP_X_FORWARDED_FOR'])) {
            $forwarded = trim(explode(',', $this->server['HTTP_X_FORWARDED_FOR'])[0]);

            if (filter_var($forwarded, FILTER_VALIDATE_IP) !== false)
                return $forwarded;
        }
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
        return strtoupper($this->server['REQUEST_METHOD'] ?? 'GET');
    }

    /**
     * @param string $method
     * @return bool
     */
    public function isMethod(string $method): bool
    {
        return $this->method() === strtoupper($method);
    }

    /**
     * @return bool
     */
    public function isPost(): bool
    {
        return $this->isMethod('POST');
    }

    /**
     * The URL path without the query string, e.g. /community.php
     * @return string
     */
    public function path(): string
    {
        return explode('?', $this->server['REQUEST_URI'] ?? '/', 2)[0] ?: '/';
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
        return explode("\n", $this->server['HTTP_USER_AGENT'] ?? '')[0];
    }

    /**
     * @return array
     */
    public function parseUserAgent(): array
    {
        $userAgent = $this->userAgent();

        // Using custom methods just because installing donatj/phpuseragentparser is more of a waste of time and resources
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
        // Order matters: Edge and Opera also say Chrome, and Chrome also says Safari
        return match (true) {
            str_contains($userAgent, 'Edg/'), str_contains($userAgent, 'EdgA/'), str_contains($userAgent, 'EdgiOS/') => 'Edge',
            str_contains($userAgent, 'OPR/') => 'Opera',
            str_contains($userAgent, 'Chrome/'), str_contains($userAgent, 'CriOS/') => 'Chrome',
            str_contains($userAgent, 'Firefox/'), str_contains($userAgent, 'FxiOS/') => 'Firefox',
            str_contains($userAgent, 'Safari/') => 'Safari',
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
            str_contains($userAgent, 'iPhone'), str_contains($userAgent, 'iPad'), str_contains($userAgent, 'iOS') => 'iOS',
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
            str_contains($userAgent, 'iPad'), str_contains($userAgent, 'Tablet'),
                str_contains($userAgent, 'Android') && !str_contains($userAgent, 'Mobile') => 'tablet',
            str_contains($userAgent, 'Mobile'), str_contains($userAgent, 'iPhone') => 'mobile',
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
        return (!empty($this->server['HTTPS']) && $this->server['HTTPS'] !== 'off')
        || ($this->server['SERVER_PORT'] ?? null) == 443
        || ($this->server['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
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
     * @return string|null Path of the temporary .webp file, or null when something failed
     */
    public function imageToWebp(string $inputName, int $targetW, int $targetH, bool $center = true, int $quality = 85): ?string
    {
        if (!extension_loaded('gd'))
            return $this->imageError('GD extension is not enabled', 'critical');
        if ($targetW < 1 || $targetH < 1)
            return $this->imageError('Target size must be bigger than 0', 'warning');
        if (!isset($this->files[$inputName]))
            return $this->imageError(sprintf('No file found for request key: %s', $inputName), 'warning');

        $file = $this->files[$inputName];

        if ($file['error'] !== UPLOAD_ERR_OK)
            return $this->imageError(sprintf('Upload error code: %s', $file['error']), 'warning');

        $tmpPath = $file['tmp_name'];

        if (!is_uploaded_file($tmpPath))
            return $this->imageError('Invalid uploaded file.', 'critical');

        $info = getimagesize($tmpPath);

        if ($info === false)
            return $this->imageError('The file is not an image.', 'warning');

        [$srcW, $srcH, $type] = $info;

        // A small file can still be a huge image and use up all the memory
        if ($srcW * $srcH > 40_000_000)
            return $this->imageError('Image dimensions are too large.', 'warning');

        $src = match ($type) {
            IMAGETYPE_JPEG => imagecreatefromjpeg($tmpPath),
            IMAGETYPE_PNG => imagecreatefrompng($tmpPath),
            IMAGETYPE_WEBP => imagecreatefromwebp($tmpPath),
            default => false,
        };

        if ($src === false)
            return $this->imageError('Unsupported or broken image.', 'warning');

        if ($type === IMAGETYPE_JPEG) {
            $src = $this->fixOrientation($src, $tmpPath);
            $srcW = imagesx($src);
            $srcH = imagesy($src);
        }

        $targetRatio = $targetW / $targetH;
        $srcRatio = $srcW / $srcH;

        if ($srcRatio > $targetRatio) {
            $cropH = $srcH;
            $cropW = max(1, (int) round($srcH * $targetRatio));
        }
        else {
            $cropW = $srcW;
            $cropH = max(1, (int) round($srcW / $targetRatio));
        }

        $srcX = $center ? (int)(($srcW - $cropW) / 2) : 0;
        $srcY = $center ? (int)(($srcH - $cropH) / 2) : 0;

        $dst = imagecreatetruecolor($targetW, $targetH);

        // Blending must be off, otherwise transparent areas turn black
        imagealphablending($dst, false);
        imagesavealpha($dst, true);

        imagecopyresampled($dst, $src, 0, 0, $srcX, $srcY, $targetW, $targetH, $cropW, $cropH);

        $output = sys_get_temp_dir() . '/' . uniqid('img_', true) . '.webp';

        if (!imagewebp($dst, $output, $quality))
            return $this->imageError('Could not save the WebP image.', 'critical');

        return $output;
    }

    /**
     * Phone photos are often saved sideways, with the real rotation written in EXIF
     * @param GdImage $image
     * @param string $path
     * @return GdImage
     */
    protected function fixOrientation(GdImage $image, string $path): GdImage
    {
        if (!function_exists('exif_read_data')) return $image;

        $exif = @exif_read_data($path);

        $angle = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle === 0) return $image;

        return imagerotate($image, $angle, 0) ?: $image;
    }

    /**
     * @param string $message
     * @param string $level
     * @return null
     */
    private function imageError(string $message, string $level): mixed
    {
        Logger::logMessage('request', $message, $level);

        return null;
    }


}