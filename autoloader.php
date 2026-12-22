<?php

class Autoloader
{
    private static array $directories = [];

    /** @var array - Consists of all vendor namespaces, NOTE: Update every time you add a new library */
    private static array $vendorNamespaces = [

    ];

    /**
     * @return void
     */
    public static function init(): void
    {
        self::addDirectory(__DIR__ . '/app');
        // self::addDirectory(__DIR__ . '/sliven');
        self::register();
    }

    /**
     * @param string $baseDir
     * @return void
     */
    public static function addDirectory(string $baseDir): void
    {
        self::$directories[] = rtrim($baseDir, '/\\');
    }

    /**
     * @return void
     */
    public static function register(): void
    {
        spl_autoload_register([self::class, 'loadClass']);
    }

    /**
     * @param string $class
     * @return void
     */
    private static function loadClass(string $class): void
    {
        foreach (self::$vendorNamespaces as $namespace)
            if (str_starts_with($class, $namespace))
                return;

        $filename = strtolower(preg_replace('/([a-z])([A-Z])|([A-Z]+)([A-Z][a-z])/', '$1$3-$2$4', $class)) . '.php';
        foreach (self::$directories as $baseDir) {
            $file = $baseDir . DIRECTORY_SEPARATOR . $filename;
            if (is_file($file)) {
                require_once $file;
                return;
            }
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($baseDir, FilesystemIterator::SKIP_DOTS)
            );
            foreach ($iterator as $f) {
                if ($f->isFile() && strtolower($f->getFilename()) === $filename) {
                    require_once $f->getPathname();
                    return;
                }
            }
        }
    }
}

Autoloader::init();