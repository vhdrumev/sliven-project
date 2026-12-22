<?php

class Encryption {

    private string $encryptionKey;
    private string $encryptionAlgorithm;

    /**
     * @param array $config
     * @throws Exception
     */
    public function __construct(array $config = []) {
        $this->encryptionKey = $config['encryption_key']
            ?? throw new InvalidArgumentException('Cannot generate Encryption. Missing encryption key.');
        $this->encryptionAlgorithm = $config['encryption_algorithm']
            ?? throw new InvalidArgumentException('Cannot generate Encryption. Missing encryption algorithm');

        if (!in_array($this->encryptionAlgorithm, openssl_get_cipher_methods()))
            throw new InvalidArgumentException('Cannot generate Encryption. Encryption algorithm not recognized.');
    }

    /**
     * @param string $data
     * @return string
     * @throws Exception
     */
    public function encrypt(string $data): string
    {
        $key = hash('sha256', $this->encryptionKey, true);
        $ivLength = openssl_cipher_iv_length($this->encryptionAlgorithm);
        $iv = random_bytes($ivLength);
        $encrypted = openssl_encrypt($data, $this->encryptionAlgorithm, $key, OPENSSL_RAW_DATA, $iv);
        return base64_encode($iv . $encrypted);
    }

    /**
     * @param string $data
     * @return string|false
     */
    public function decrypt(string $data): string|false
    {
        $key = hash('sha256', $this->encryptionKey, true);
        $data = base64_decode($data);
        $ivLength = openssl_cipher_iv_length($this->encryptionAlgorithm);
        $iv = substr($data, 0, $ivLength);
        $encrypted = substr($data, $ivLength);
        return openssl_decrypt($encrypted, $this->encryptionAlgorithm, $key, OPENSSL_RAW_DATA, $iv);
    }

    /**
     * @param int $length
     * @return string
     * @throws Exception
     */
    public static function generateKey(int $length = 32): string
    {
        return bin2hex(random_bytes($length));
    }

    /**
     * @param string $filePath
     * @param bool $isCookie
     * @return self
     * @throws Exception
     */
    public static function fromEnv(string $filePath, bool $isCookie = false): self
    {
        if (!file_exists($filePath))
            throw new InvalidArgumentException("Env file not found.");

        $env = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $config = [];

        foreach ($env as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#')) continue;

            if (str_contains($line, '=')) {
                [$key, $value] = explode('=', $line, 2);

                $key = trim($key);
                $value = trim($value);

                $value = trim($value, "\"'");

                switch ($key) {
                    case 'APP_ENCRYPTION_KEY':
                        if (!$isCookie) $config['encryption_key'] = $value;
                        break;
                    case 'APP_COOKIE_ENCRYPTION_KEY':
                        if ($isCookie) $config['encryption_key'] = $value;
                        break;
                    case 'APP_ENCRYPTION_ALGORITHM':
                        $config['encryption_algorithm'] = $value;
                }
            }
        }
        return new self($config);
    }

}
