<?php

class Cache {

    protected string $directory;
    protected string $extension = '.cache';

    public function __construct(?string $directory = null) {
        $this->directory = $directory === null  ? App::storagePath('cache') : rtrim($directory, DIRECTORY_SEPARATOR);

        if (!is_dir($this->directory))
            mkdir($this->directory, 0755, true);
    }

    /**
     * @param string $key
     * @param mixed $value
     * @param int $ttl
     * @return bool
     */
    public function set(string $key, mixed $value, int $ttl = 3600): bool
    {
        $hash = sha1($key);

        $folder = $this->directory . DIRECTORY_SEPARATOR . substr($hash, 0, 2);
        if (!is_dir($folder)) mkdir($folder, 0755, true);

        $file = $folder . DIRECTORY_SEPARATOR . substr($hash, 2) . $this->extension;
        $data = [
            'key'     => $key,
            'expires' => $ttl > 0 ? time() + $ttl : 0,
            'value'   => $value
        ];

        return file_put_contents($file, serialize($data), LOCK_EX) !== false;
    }

    /**
     * @param string $key
     * @param mixed|null $default
     * @return mixed
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $hash = sha1($key);

        $file = $this->directory . DIRECTORY_SEPARATOR . substr($hash, 0, 2) . DIRECTORY_SEPARATOR . substr($hash, 2) . $this->extension;
        if (!file_exists($file)) return $default;

        $data = unserialize(file_get_contents($file));
        if (!is_array($data)) return $default;

        if ($data['expires'] !== 0 && $data['expires'] < time()) {
            unlink($file);
            return $default;
        }

        return $data['value'];
    }


}
