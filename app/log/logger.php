<?php

class Logger {

    /**
     * @param string $from
     * @param string $content
     * @param string $severity
     * @return bool
     */
    public static function logMessage(string $from, string $content, string $severity = 'normal'): bool
    {
        $dirPath = !empty($from)
            ? __DIR__ . DIRECTORY_SEPARATOR . str_replace('.', DIRECTORY_SEPARATOR, $from)
            : __DIR__;
        $filePath = !empty($from)
            ? $dirPath . DIRECTORY_SEPARATOR . date('Y-m-d') . '.log'
            : __DIR__ . '/default-' . date('Y-m-d') . '.log';

        if (!is_dir($dirPath))
            mkdir($dirPath, 0777, true);

        $timestamp = date('Y-m-d H:i:s');
        $errorMessage = sprintf('[%s] [%s]: %s', $timestamp, $severity, $content);

        return file_put_contents($filePath, $errorMessage . PHP_EOL, FILE_APPEND | LOCK_EX);
    }

    /**
     * @param string|true $from - if string then follow which service the errors are from, if bool then follow all
     * @return array ['normal' => count, 'warning' => count, ...]
     */
    public static function getCountOfSeverities(string|true $from): array
    {
        $counts = [];

        $files = $from === true
            ? glob(__DIR__ . '/*-' . date('Y-m-d') . '.log')
            : [__DIR__ . '/' . $from . '-' . date('Y-m-d') . '.log'];

        foreach ($files as $file) {
            if (!is_file($file))
                continue;
            foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                if (preg_match('/^\[[^]]+] \[([^]]+)]:/', $line, $matches)) {
                    $severity = $matches[1];
                    $counts[$severity] = ($counts[$severity] ?? 0) + 1;
                }
            }
        }
        ksort($counts);
        return $counts;
    }
}
