<?php

class Event
{
    protected static array $listeners = [];
    protected static array $aliases = [];
    protected static bool $enabled = true;
    protected static bool $fake = false;
    protected static array $dispatched = [];

    public static function listen(string $event, callable|string|array $listener, int $priority = 0): void
    {
        $event = static::normalizeEventName($event);

        static::$listeners[$event] ??= [];
        static::$listeners[$event][] = [
            'listener'   => $listener,
            'priority'   => $priority,
            'once'       => false,
            'condition'  => null,
        ];
    }

    public static function once(string $event, callable|string|array $listener, int $priority = 0): void
    {
        $event = static::normalizeEventName($event);

        static::$listeners[$event] ??= [];
        static::$listeners[$event][] = [
            'listener'   => $listener,
            'priority'   => $priority,
            'once'       => true,
            'condition'  => null,
        ];
    }

    public static function when(string $event, callable|string|array $listener, callable $condition, int $priority = 0): void
    {
        $event = static::normalizeEventName($event);

        static::$listeners[$event] ??= [];
        static::$listeners[$event][] = [
            'listener'   => $listener,
            'priority'   => $priority,
            'once'       => false,
            'condition'  => $condition,
        ];
    }

    public static function dispatch(object|string $event, mixed ...$arguments): mixed
    {
        if (!static::$enabled)
            return $event;

        if (static::$fake) {
            static::$dispatched[] = $event;
            return $event;
        }

        [$eventName, $eventObject, $payload] = static::normalizeDispatch($event, $arguments);

        static::$dispatched[] = $eventObject ?? $eventName;

        $matched = static::collectListeners($eventName, $eventObject);

        foreach ($matched as $index => $entry) {
            if ($entry['condition'] !== null && !($entry['condition'])($eventObject ?? $payload, $eventName))
                continue;

            static::invokeListener($entry['listener'], $eventObject, $payload, $eventName);

            if (!empty($entry['once']))
                static::removeListenerEntry($entry['event'], $index);

            if (static::isPropagationStopped($eventObject))
                break;
        }

        return $eventObject ?? $eventName;
    }

    public static function subscribe(string|object $subscriber): void
    {
        if (is_string($subscriber)) {
            if (!class_exists($subscriber))
                return;

            $subscriber = new $subscriber();
        }

        if (method_exists($subscriber, 'subscribe')) {
            $subscriber->subscribe();
            return;
        }

        if (method_exists($subscriber, 'events')) {
            $events = $subscriber::events();

            if (!is_array($events))
                return;

            foreach ($events as $event => $listener) {
                if (is_array($listener) && isset($listener[0]) && is_callable($listener[0]))
                    static::listen((string) $event, $listener);
                elseif (is_array($listener) && isset($listener['listener']))
                    static::listen((string) $event, $listener['listener'], (int) ($listener['priority'] ?? 0));
                else
                    static::listen((string) $event, [$subscriber, (string) $listener]);
            }
        }
    }

    public static function alias(string $event, string $alias): void
    {
        static::$aliases[$alias] = static::normalizeEventName($event);
    }

    public static function forget(string $event, callable|string|array|null $listener = null): void
    {
        $event = static::normalizeEventName($event);

        if (!isset(static::$listeners[$event]))
            return;

        if ($listener === null) {
            unset(static::$listeners[$event]);
            return;
        }

        static::$listeners[$event] = array_values(array_filter(
            static::$listeners[$event],
            fn (array $entry): bool => !static::listenerMatches($entry['listener'], $listener)
        ));

        if (count(static::$listeners[$event]) === 0)
            unset(static::$listeners[$event]);
    }

    public static function clear(): void
    {
        static::$listeners = [];
        static::$aliases = [];
        static::$dispatched = [];
    }

    public static function hasListeners(string $event): bool
    {
        $event = static::normalizeEventName($event);
        return !empty(static::listeners($event));
    }

    public static function listeners(string $event): array
    {
        $event = static::normalizeEventName($event);

        $listeners = static::$listeners[$event] ?? [];
        usort($listeners, fn (array $a, array $b): int => $b['priority'] <=> $a['priority']);

        return array_map(fn (array $entry) => $entry['listener'], $listeners);
    }

    public static function enable(): void
    {
        static::$enabled = true;
    }

    public static function disable(): void
    {
        static::$enabled = false;
    }

    public static function fake(): void
    {
        static::$fake = true;
        static::$dispatched = [];
    }

    public static function restore(): void
    {
        static::$fake = false;
    }

    public static function dispatched(): array
    {
        return static::$dispatched;
    }

    public static function count(): int
    {
        return count(static::$dispatched);
    }

    public static function until(object|string $event, mixed ...$arguments): mixed
    {
        [$eventName, $eventObject, $payload] = static::normalizeDispatch($event, $arguments);
        $matched = static::collectListeners($eventName, $eventObject);

        foreach ($matched as $index => $entry) {
            if ($entry['condition'] !== null && !($entry['condition'])($eventObject ?? $payload, $eventName))
                continue;

            $result = static::invokeListener($entry['listener'], $eventObject, $payload, $eventName);

            if (!empty($entry['once']))
                static::removeListenerEntry($entry['event'], $index);

            if ($result !== null)
                return $result;

            if (static::isPropagationStopped($eventObject))
                break;
        }

        return null;
    }

    protected static function normalizeDispatch(object|string $event, array $arguments): array
    {
        if (is_object($event))
            return [static::normalizeEventName(get_class($event)), $event, [$event]];

        $eventName = static::normalizeEventName($event);

        if (isset(static::$aliases[$eventName]))
            $eventName = static::$aliases[$eventName];

        $eventObject = null;
        $payload = $arguments;

        if (count($arguments) === 1 && is_object($arguments[0])) {
            $eventObject = $arguments[0];
            $payload = [$arguments[0]];
        }

        return [$eventName, $eventObject, $payload];
    }

    protected static function collectListeners(string $eventName, ?object $eventObject): array
    {
        $matched = [];

        foreach (static::$listeners as $registeredEvent => $listeners) {
            if (!static::matchesEvent($registeredEvent, $eventName, $eventObject))
                continue;

            foreach ($listeners as $listener) {
                $listener['event'] = $registeredEvent;
                $matched[] = $listener;
            }
        }

        usort($matched, fn (array $a, array $b): int => $b['priority'] <=> $a['priority']);

        return $matched;
    }

    protected static function matchesEvent(string $registeredEvent, string $eventName, ?object $eventObject): bool
    {
        if ($registeredEvent === $eventName)
            return true;
        if (str_contains($registeredEvent, '*'))
            return fnmatch($registeredEvent, $eventName);
        if ($eventObject !== null && $registeredEvent === get_class($eventObject))
            return true;

        return false;
    }

    protected static function invokeListener(callable|string|array $listener, ?object $eventObject, array $payload, string $eventName): mixed
    {
        if (is_string($listener)) {
            if (class_exists($listener)) {
                $instance = new $listener();

                if (is_callable($instance))
                    return $instance($eventObject ?? $payload, $eventName);

                if (method_exists($instance, 'handle'))
                    return $instance->handle($eventObject ?? $payload, $eventName);

                return null;
            }

            if (is_callable($listener))
                return $listener($eventObject ?? $payload, $eventName);

            return null;
        }

        if (is_array($listener))
            return $listener($eventObject ?? $payload, $eventName);

        return $listener($eventObject ?? $payload, $eventName);
    }

    protected static function removeListenerEntry(string $event, int $index): void
    {
        if (!isset(static::$listeners[$event][$index]))
            return;

        unset(static::$listeners[$event][$index]);
        static::$listeners[$event] = array_values(static::$listeners[$event]);

        if (count(static::$listeners[$event]) === 0)
            unset(static::$listeners[$event]);
    }

    protected static function listenerMatches(callable|string|array $a, callable|string|array $b): bool
    {
        if ($a === $b)
            return true;
        if (is_string($a) && is_string($b))
            return $a == $b;
        if (is_array($a) && is_array($b))
            return $a == $b;
        return false;
    }

    protected static function normalizeEventName(string $event): string
    {
        return trim($event);
    }

    protected static function isPropagationStopped(?object $event): bool
    {
        if ($event === null)
            return false;
        if (property_exists($event, 'stopPropagation') && $event->stopPropagation === true)
            return true;
        if (method_exists($event, 'isPropagationStopped') && $event->isPropagationStopped() === true)
            return true;
        return false;
    }
}