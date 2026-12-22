<?php

require_once __DIR__ . '/../autoloader.php';

class App {

    # <editor-fold desc="Configuration">

    public static array $config = [

        /*
         *  Database configuration
         * - The App will use the other properties if env path is not available or empty
         * - If the App still cannot resolve the problem, the Initializing method will throw an exception
         *   (I'm saying you have to handle it)
         */

        'database.env-path'   => __DIR__ . '/../env/database.env', // You can comment this to test out the database connection
        'database.host'       => 'localhost',
        'database.name'       => '',
        'database.port'       => 3306,
        'database.user'       => 'root',
        'database.password'   => '',
        'database.charset'    => 'utf8mb4',
        'database.collation'  => 'utf8mb4_unicode_ci',
        'database.timeout'    => 10, // seconds
        'database.persistent' => false,

        /*
         * NTFY Service configuration
         * - The App will use the other properties if env path is not available or empty (once again)
         * - Initializing might throw an exception if incorrect details are given
         */

        'ntfy.use-service' => true,
        'ntfy.env-path'    => __DIR__ . '/../env/ntfy.env',
        'ntfy.username'    => '',
        'ntfy.password'    => '',
        'ntfy.token'       => '',
        'ntfy.domain'      => '',

        /*
         * App configuration (Head)
         * - The following code contains all the information needed to store inside the <head> tag in the final result code
         * - Please, if using this framework for production, take your time to set up each thing carefully.
         */

        // This option basically enables/disables SEO, AEO, AGO, and GEO all together.
        // It is recommended to have it off for any administration panels.
        'app.use-custom-head-settings' => true,

        'app.name'         => 'VertexPHP',
        'app.title'        => 'A site made with the VertexPHP Framework',
        'app.description'  => 'A website made with the VertexPHP Framework',
        'app.url'          => 'http://localhost/sliven-project', // NOTE: DO NOT FINISH WITH '/'
        'app.language'     => 'en',
        'app.locale'       => 'en_US',
        'app.charset'      => 'UTF-8',
        'app.timezone'     => 'UTC',
        'app.version'      => '1.0.0',

        'app.environment'  => 'development', // development, production, maintenance etc.
        'app.developer-ips' => [],
        'app.debug'        => true,

        'app.author'       => 'Victor Drumev',
        'app.generator'    => 'VertexPHP',

        'app.favicon'      => '/favicon.ico',
        'app.manifest'     => '/site.webmanifest',

        'app.theme-color'  => '#121212',
        'app.color-scheme' => 'dark',

        'app.robots'       => 'index, follow',
        'app.keywords'     => ['php', 'framework', 'vertexphp', 'web'],

        'app.canonical'    => true,

        'app.open-graph'  => [
            'title'       => 'Example',
            'description' => 'A website made with the VertexPHP Framework',
            'type'        => 'website',
            'image'       => '/assets/og-image.png',
            'site-name'   => 'VertexPHP',
            'locale'      => 'en_US',
        ],

        'app.twitter'     => [
            'card'        => 'summary_large_image',
            'site'        => '',
            'creator'     => '',
            'image'       => '/assets/og-image.png',
        ],

        'app.meta-tags'   => [
            ['name'       => 'google-site-verification', 'content' => 'verification-code'],
            ['http-equiv' => 'refresh', 'content'                  => '30'],
        ],

        'app.use-json-ld' => true,
        'app.json-ld'     => [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',

            'name' => 'VertexPHP',
            'url' => 'https://vertexphp.com',

            'logo' => [
                '@type' => 'ImageObject',
                'url' => 'https://vertexphp.com/logo.png'
            ],

            'sameAs' => [
                'https://github.com/vertexphp'
            ]
        ],

        /*
         * Cookie configuration
         * - This handles cookies and their security.
         */

        'cookie.path' => '/',
        'cookie.secure' => true,
        'cookie.http-only' => true,
        'cookie.same-site' => true,
        'cookie.encryption-env' => __DIR__ . '/../env/encryption.env',

        /*
         * App messaging
         * - This options decides whether to use messages in the application
         */

        'app.use-messages' => true,

        /*
         * Style configuration
         * - These options decide whether to include different CSS files
         * - Use only the name without the extension, the framework will include {name}.css
         * - If you need to disable all styles, set 'styles.use-css' to false
         */

        'styles.use-css' => true,
        'styles.css' => [
            'default', 'form', 'grid', 'message'
        ],

        /*
         *
         */

        'encryption.env-path' => __DIR__ . '/../env/encryption.env',

        /*
         *
         */

        'app.security.challenge-difficulty' => 3
    ];

    public static array $configPerPage = [

        'app/admin/' => [
            'app.use-custom-head-settings' => false,
        ],

        'content/page/bg/' => ['app.language' => 'bg'],
        'content/page/de/' => ['app.language' => 'de'],
        'content/page/fr/' => ['app.language' => 'fr'],
        'content/page/es/' => ['app.language' => 'es'],

        'authentication/' => [
            'app.title' => 'Sign In'
        ]

        // Also for languages change the descriptions and stuff...

    ];

    public array $variables;

    # </editor-fold>

    # <editor-fold desc="Getters & Setters">

    /**
     * @param string $key
     * @param mixed|null $default
     * @param array $config
     * @return mixed
     */
    public static function configGet(string $key, mixed $default = null, array $config = []): mixed
    {
        return array_key_exists($key, $config) ? $config[$key] : (self::$config[$key] ?? $default);
    }

    /**
     * @param string $key
     * @param mixed $value
     * @return bool
     */
    public static function configSet(string $key, mixed $value): bool
    {
        self::$config[$key] = $value;
        return true;
    }

    /**
     * @param string $key
     * @param mixed $value
     * @return bool
     */
    public static function configHas(string $key, mixed $value): bool
    {
        return isset(self::$config[$key]);
    }

    # </editor-fold>

    # <editor-fold desc="URL Handlers">

    /**
     * @return string
     */
    public static function getPath(): string
    {
        $prefix = '/' . substr(self::configGet('app.url'), strrpos(self::configGet('app.url'), '/') + 1) . '/';
        $string = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? 'unknown';
        return str_starts_with($string, $prefix) ? substr($string, strlen($prefix)) : $string;
    }

    /**
     * @return array
     */
    public static function getQueryParams(): array
    {
        parse_str(parse_url($_SERVER['REQUEST_URI'], PHP_URL_QUERY) ?? '', $params);
        return $params ?: [];
    }

    /**
     * @return string
     */
    public static function getFullPath(): string
    {
        return $_SERVER['REQUEST_URI'] ?? 'unknown';
    }

    /**
     * @return string
     */
    public static function getRemoteAddr(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }

    /**
     * @param string $directory
     * @return string
     */
    public static function getStoragePath(string $directory = ''): string
    {
        $path = __DIR__ . '/storage';
        if ($directory !== '')
            $path .= '/' . trim($directory, '/');
        if (!is_dir($path))
            mkdir($path, 0777, true);
        return $path;
    }

    # </editor-fold>

    # <editor-fold desc="Better methods">

    public static function varDump(mixed $value, mixed ...$values): void
    {
        echo '<pre>';
        var_dump($value, ...$values);
        echo '</pre>';
    }

    # </editor-fold>

    # <editor-fold desc="Code Minification">

    public static function minifyCode(string $code, string $type): string
    {
        return match (strtolower($type)) {
            'html' => self::minifyHTML($code),
            'css'  => self::minifyCSS($code),
            'js',  => self::minifyJS($code),
            'php'  => self::minifyPHP($code),

            default => throw new InvalidArgumentException("Unsupported minification type: $type"),
        };
    }

    public static function minifyHTML(string $code): string
    {
        $code = preg_replace('/<!--(?!\[if).*?-->/s', '', $code);
        $code = preg_replace('/>\s+</', '><', $code);
        $code = preg_replace('/\s{2,}/', ' ', $code);

        return trim($code);
    }

    public static function minifyCSS(string $code): string
    {
        $code = preg_replace('!/\*[^*]*\*+([^/][^*]*\*+)*/!', '', $code);
        $search = ['/\s+/', '/\s*([{}|:;,])\s*/', '/;}/'];
        $replace = [' ', '$1', '}'];
        return trim(preg_replace($search, $replace, $code));
    }

    public static function minifyJS(string $code): string
    {
        $code = preg_replace('!/\*.*?\*/!s', '', $code);
        $code = preg_replace('/\/\/[^\n\r]*/', '', $code);
        $code = preg_replace('/\s+/', ' ', $code);
        $code = preg_replace('/\s*([{}();,:+\-*\/=<>&|])\s*/', '$1', $code);
        return trim($code);
    }

    public static function minifyPHP(string $code): string
    {
        $tokens = token_get_all($code);

        $result = '';

        foreach ($tokens as $token)
        {
            if (is_array($token))
            {
                [$id, $text] = $token;

                if ($id === T_COMMENT || $id === T_DOC_COMMENT) continue;

                if ($id === T_WHITESPACE) {
                    $result .= ' ';
                    continue;
                }

                $result .= $text;
            }
            else
                $result .= $token;
        }

        return trim($result);
    }

    # </editor-fold>

    # <editor-fold desc="Security & Middleware">

    /**
     * @return bool
     */
    public static function performSecurityOperations(): bool
    {
        return SecurityChallenge::performSecurityChallenge(3);
    }

    # </editor-fold>

    # <editor-fold desc="Code Builder">

    /**
     * @param array $config
     * @return array
     */
    public static function getEffectiveConfig(array $config = []): array
    {
        $path = self::getPath();

        $effectiveConfig = self::$config;
        $matchedConfigs = [];

        foreach (self::$configPerPage as $prefix => $pageConfig) {
            $prefix = trim($prefix, '/') . '/';

            if (str_starts_with(trim($path, '/') . '/', $prefix)) {
                $matchedConfigs[$prefix] = $pageConfig;
            }
        }

        uksort(
            $matchedConfigs,
            static fn(string $a, string $b): int => strlen($a) <=> strlen($b)
        );

        foreach ($matchedConfigs as $pageConfig) {
            $effectiveConfig = array_replace_recursive(
                $effectiveConfig,
                $pageConfig
            );
        }

        return array_replace_recursive(
            $effectiveConfig,
            $config
        );
    }

    /**
     * @param array $config
     * @return string
     */
    public static function buildHtml(array $config = []): string
    {
        $effectiveConfig = self::getEffectiveConfig($config);

        $language = self::configGet('app.language', 'en', $effectiveConfig);

        $code = '<!DOCTYPE html><html lang="' . htmlspecialchars($language, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '>';
        $code .= self::buildHead($config);
        $code .= '<body>' . self::buildBody() . '</body>';
        $code .= '</html>';
        return self::minifyHTML($code);

    }

    /**
     * @param array $config
     * @return string
     */
    public static function buildHead(array $config = []): string
    {
        $path = self::getPath();
        $effectiveConfig = self::getEffectiveConfig($config);

        if (!self::configGet('app.use-custom-head-settings', false, $effectiveConfig)) {
            return '<head><meta charset="' . htmlspecialchars(
                        self::configGet('app.charset', 'UTF-8', $effectiveConfig),
                        ENT_QUOTES | ENT_SUBSTITUTE,
                        'UTF-8'
                    ) . '">
                    <meta name="viewport" content="width=device-width, initial-scale=1.0">
                    <title>' . htmlspecialchars(
                        self::configGet('app.title', self::configGet('app.name', 'Website', $effectiveConfig), $effectiveConfig),
                        ENT_QUOTES | ENT_SUBSTITUTE,
                        'UTF-8'
                    ) . '"></head>';
        }

        $get = static function (string $key, mixed $default = null) use ($effectiveConfig): mixed {
            return $effectiveConfig[$key] ?? $default;
        };

        $escape = static fn(mixed $value): string => htmlspecialchars(
            (string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'
        );

        $url         = rtrim((string) $get('app.url', ''), '/');
        $charset     = $get('app.charset', 'UTF-8');
        $language    = $get('app.language', 'en');
        $title       = $get('app.title', $get('app.name', 'Website'));
        $description = $get('app.description', '');
        $author      = $get('app.author', '');
        $generator   = $get('app.generator', '');
        $favicon     = $get('app.favicon', '');
        $manifest    = $get('app.manifest', '');
        $themeColor  = $get('app.theme-color', '');
        $colorScheme = $get('app.color-scheme', '');
        $robots      = $get('app.robots', '');
        $keywords    = $get('app.keywords', []);
        $canonical   = (bool) $get('app.canonical', false);
        $openGraph   = $get('app.open-graph', []);
        $twitter     = $get('app.twitter', []);
        $metaTags    = $get('app.meta-tags', []);
        $useJsonLd   = (bool) $get('app.use-json-ld', false);
        $jsonLd      = $get('app.json-ld', []);

        $head = /** @lang text */ "<head>\n";

        $head .= '    <meta charset="' . $escape($charset) . '">' . "\n";
        $head .= '    <meta name="viewport" content="width=device-width, initial-scale=1.0">' . "\n";
        $head .= '    <meta http-equiv="content-language" content="' . $escape($language) . '">' . "\n";
        $head .= '    <title>' . $escape($title) . '</title>' . "\n";

        if ($description !== '')
            $head .= '    <meta name="description" content="' . $escape($description) . '">' . "\n";
        if ($author !== '')
            $head .= '    <meta name="author" content="' . $escape($author) . '">' . "\n";
        if ($generator !== '')
            $head .= '    <meta name="generator" content="' . $escape($generator) . '">' . "\n";
        if ($robots !== '')
            $head .= '    <meta name="robots" content="' . $escape($robots) . '">' . "\n";

        if (is_array($keywords) && $keywords !== [])
            $head .= '    <meta name="keywords" content="' . $escape(implode(', ', $keywords)) . '">' . "\n";

        if ($themeColor !== '')
            $head .= '    <meta name="theme-color" content="' . $escape($themeColor) . '">' . "\n";

        if ($colorScheme !== '')
            $head .= '    <meta name="color-scheme" content="' . $escape($colorScheme) . '">' . "\n";

        if ($favicon !== '')
            $head .= '    <link rel="icon" href="' . $escape($favicon) . '">' . "\n";

        if ($manifest !== '')
            $head .= '    <link rel="manifest" href="' . $escape($manifest) . '">' . "\n";

        if ($canonical) {
            $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';

            $basePath = parse_url($url, PHP_URL_PATH) ?: '';
            $basePath = '/' . trim($basePath, '/');

            $relativePath = $requestPath;

            if ($basePath !== '/' && str_starts_with($requestPath, $basePath))
                $relativePath = substr($requestPath, strlen($basePath));

            $canonicalUrl = $url . '/' . ltrim($relativePath, '/');

            $head .= '    <link rel="canonical" href="' . $escape($canonicalUrl) . '">' . "\n";
        }

        if (is_array($openGraph)) {
            $ogMap = [
                'title'       => 'og:title',
                'description' => 'og:description',
                'type'        => 'og:type',
                'image'       => 'og:image',
                'site-name'   => 'og:site_name',
                'locale'      => 'og:locale',
                'url'         => 'og:url',
            ];

            foreach ($ogMap as $key => $property) {
                if (!array_key_exists($key, $openGraph))
                    continue;

                $value = $openGraph[$key];

                if ($value === '' || $value === null)
                    continue;

                if ($key === 'image' && is_string($value) && str_starts_with($value, '/'))
                    $value = $url . $value;

                if ($key === 'url' && $value === '')
                    $value = $url . '/' . ltrim($path, '/');

                $head .= '    <meta property="' . $escape($property) . '" content="' . $escape($value) . '">' . "\n";
            }
        }

        if (is_array($twitter)) {
            $twitterMap = [
                'card'    => 'twitter:card',
                'site'    => 'twitter:site',
                'creator' => 'twitter:creator',
                'image'   => 'twitter:image',
            ];

            foreach ($twitterMap as $key => $name) {
                if (!array_key_exists($key, $twitter))
                    continue;

                $value = $twitter[$key];

                if ($value === '' || $value === null)
                    continue;

                if ($key === 'image' && is_string($value) && str_starts_with($value, '/'))
                    $value = $url . $value;

                $head .= '    <meta name="' . $escape($name) . '" content="' . $escape($value) . '">' . "\n";
            }
        }

        if (is_array($metaTags)) {
            foreach ($metaTags as $metaTag) {
                if (!is_array($metaTag) || !isset($metaTag['content']))
                    continue;

                if (isset($metaTag['name'])) {
                    $head .= '    <meta name="' . $escape($metaTag['name']) . '" content="' . $escape($metaTag['content']) . '">' . "\n";
                    continue;
                }

                if (isset($metaTag['http-equiv']))
                    $head .= '    <meta http-equiv="' . $escape($metaTag['http-equiv']) . '" content="' . $escape($metaTag['content']) . '">' . "\n";
            }
        }

        if ($useJsonLd && is_array($jsonLd) && $jsonLd !== []) {
            $json = json_encode(
                $jsonLd,
                JSON_UNESCAPED_SLASHES |
                JSON_UNESCAPED_UNICODE |
                JSON_HEX_TAG |
                JSON_HEX_AMP |
                JSON_HEX_APOS |
                JSON_HEX_QUOT
            );

            if ($json !== false)
                $head .= '    <script type="application/ld+json">' . $json . '</script>' . "\n";
        }

        return $head . '</head>';
    }

    /**
     * @param array $config
     * @return string
     */
    public static function buildBody(array $config = []): string
    {
        $effectiveConfig = self::getEffectiveConfig($config);

        $pageRoot = realpath(__DIR__ . '/../content/page');
        $viewRoot = realpath(__DIR__ . '/../content/view');

        if ($pageRoot === false)
            throw new RuntimeException("Page directory does not exist: " . __DIR__ . '/../content/page');

        if ($viewRoot === false)
            throw new RuntimeException("View directory does not exist: " . __DIR__ . '/../content/view');

        $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 3);
        $path = $trace[2]['file'] ?? $trace[1]['file'] ?? null;

        if ($path === null)
            throw new RuntimeException('Unable to determine calling page.');

        $path = realpath($path);

        if ($path === false)
            throw new RuntimeException('Unable to resolve calling page.');

        if (!str_starts_with($path, $pageRoot . DIRECTORY_SEPARATOR))
            throw new RuntimeException("Calling page is outside content/page: $path");

        $relativePath = substr($path, strlen($pageRoot) + 1);
        $viewPath = $viewRoot . DIRECTORY_SEPARATOR . $relativePath;

        if (!is_file($viewPath))
            throw new RuntimeException("View does not exist: $viewPath");

        ob_start();
        require $viewPath;
        return ob_get_clean();
    }

    # </editor-fold>

    # <editor-fold desc="Services">

    /**
     * @param array $config
     * @return bool
     */
    public function initializeService(array $config = []): bool
    {
        $config = array_replace_recursive(self::$config, $config);

        try {
            $dbConfig = [
                'host'       => $config['database.host'] ?? 'localhost',
                'port'       => $config['database.port'] ?? 3306,
                'dbname'     => $config['database.name'] ?? '',
                'user'       => $config['database.user'] ?? '',
                'pass'       => $config['database.password'] ?? '',
                'charset'    => $config['database.charset'] ?? 'utf8mb4',
                'collation'  => $config['database.collation'] ?? 'utf8mb4_unicode_ci',
                'timeout'    => $config['database.timeout'] ?? 10,
                'persistent' => $config['database.persistent'] ?? false
            ];

            if (!empty($config['database.env-path'])) {
                try {
                    $envConfig = Database::fromEnv($config['database.env-path']);
                    $dbConfig = array_replace($dbConfig, $envConfig);
                } catch (\Throwable $e) { /* Fall back to the regular configuration. */ }
            }
            $this->variables['database'] = new Database($dbConfig);
            return true;
        } catch (Throwable $e) { return false; }

    }

    # </editor-fold>

}
