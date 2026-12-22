<?php

class LogRemover {

    public static function deleteAll(): bool
    {
        throw new Exception('Not implemented');
    }

    public static function removeLogsByCategory(string $category): bool
    {
        throw new Exception('Not implemented');
    }

    public static function removeLogsBefore(string $category, ?DateTime $before = null): bool
    {
        throw new Exception('Not implemented');
    }

    public static function removeLogsAfter(string $category, ?DateTime $after = null): bool
    {
        throw new Exception('Not implemented');
    }

    public static function removeLogsRange(string $category, ?DateTime $start = null, ?DateTime $end = null): bool
    {
        throw new Exception('Not implemented');
    }
}
