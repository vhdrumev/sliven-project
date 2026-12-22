<?php

class Queue {

    protected bool $useAdvancedQueue = false;
    protected string $directory;
    protected string $extension = '.queue';

    protected QueueDriverInterface $driver;

    public function __construct(?string $directory = null) {
        $this->directory = $directory === null  ? App::storagePath('queue') : rtrim($directory, DIRECTORY_SEPARATOR);

        if (!is_dir($this->directory))
            mkdir($this->directory, 0755, true);

        // If using AdvancedQueue, only then create the other directories
        if ($this->useAdvancedQueue) {
            $directories = [
                $directory . DIRECTORY_SEPARATOR . 'pending',
                $directory . DIRECTORY_SEPARATOR . 'processed',
                $directory . DIRECTORY_SEPARATOR . 'failed'
            ];
            foreach ($directories as $d)
                if (!is_dir($d))
                    mkdir($d, 0755, true);
        }
    }

    /**
     * @param string $key
     * @param array $data
     * @return bool
     * @deprecated Use createQueues() instead.
     */
    public function __createQueues(string $key, array $data): bool
    {
        if (empty($data) || empty($key)) return false;

        $status = true;
        $index = 0;

        $hash = sha1($key);
        foreach ($data as $datum) {
            $file = $this->directory . ( $this->useAdvancedQueue ? ( DIRECTORY_SEPARATOR . 'pending' ) : '' ) .
                DIRECTORY_SEPARATOR . $hash . '_' . $index++ . $this->extension;
            if (file_exists($file)) return false;

            $status &= file_put_contents($file, serialize($datum), LOCK_EX) !== false;
        }
        return $status;
    }

    /**
     * @param string $key
     * @param array $data
     * @return bool
     */
    public function createQueues(string $key, array $data): bool
    {
        if (empty($data) || empty($key)) return false;

        $directory = $this->directory;

        if ($this->useAdvancedQueue) {
            $directory .= DIRECTORY_SEPARATOR . 'pending';
            if (!is_dir($directory)) mkdir($directory, 0755, true);
        }

        $hash = sha1($key);
        $createdFiles = [];

        foreach ($data as $index => $datum) {
            $file = $directory . DIRECTORY_SEPARATOR . $hash . '_' . $index . $this->extension;

            if (file_exists($file)) {
                foreach ($createdFiles as $createdFile)
                    unlink($createdFile);
                return false;
            }

            if (file_put_contents($file, serialize($datum), LOCK_EX) === false) {
                foreach ($createdFiles as $createdFile)
                    unlink($createdFile);
                return false;
            }
            $createdFiles[] = $file;
        }
        return true;
    }

}
