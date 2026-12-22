<?php

interface QueueDriverInterface {

    public function iterateOperation(string $queueKey): string|false;
    public function iterateOperations(string $queueKey, int $operationCount): string|false;
    public function getIterationNumber(string $queueKey): ?int;
    public function getTotalOperationNumber(string $queueKey): ?int;

    public function isQueueTaskFinished(string $queueKey): bool;
    public function removeQueueTasks(string $queueKey, array|string $tasks = 'all'): bool;

}
