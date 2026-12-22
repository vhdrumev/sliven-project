<?php

class NTFY {

    private string $username;
    private string $password;
    private string $token;
    private string $domain;

    public function __construct(array $config = []) {
        $this->username = $config['username'] ?? '';
        $this->password = $config['password'] ?? '';
        $this->token = $config['token'] ?? '';
        $this->domain = $config['domain'] ?? '';
    }

    /**
     * @param string $filePath
     * @return self
     */
    public static function fromEnv(string $filePath): self
    {
        if (!file_exists($filePath))
            throw new InvalidArgumentException('Environment file not found.');

        $env = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $config = [];

        foreach ($env as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#'))
                continue;

            if (str_contains($line, '=')) {
                [$key, $value] = explode('=', $line, 2);

                $key = trim($key);
                $value = trim($value);
                $value = trim($value, "\"'");

                switch ($key) {
                    case 'NTFY_USERNAME':
                        $config['username'] = $value;
                        break;
                    case 'NTFY_PASSWORD':
                        $config['password'] = $value;
                        break;
                    case 'NTFY_TOKEN':
                        $config['token'] = $value;
                        break;
                    case 'NTFY_DOMAIN':
                        $config['domain'] = $value;
                        break;
                }
            }
        }
        return new self($config);
    }

    /**
     * @param string $text
     * @param string $contentType
     * @param array $headers
     * @param int $timeout
     * @return string|false
     */
    public function sendMessage(string $text, string $contentType = 'text/plain', array $headers = [], int $timeout = 10): string|false
    {
        $defaultHeaders = [
            'Content-Type' => $contentType
        ];

        if ($this->token !== '') $defaultHeaders[] = 'Authorization: Bearer ' . $this->token;
        else $defaultHeaders[] = 'Authorization: Basic ' . base64_encode($this->username . ':' . $this->password);

        $headers = array_merge($defaultHeaders, $headers);

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => implode("\r\n", $headers),
                'content' => $text,
                'timeout' => $timeout,
            ]
        ]);
        return file_get_contents( 'https://' . $this->domain, false, $context );
    }

}
