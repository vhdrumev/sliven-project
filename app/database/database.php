<?php

class Database extends PDO
{
    /** @var string|mixed Defines the database host [DEFAULT: localhost] */
    private string $dbHost;

    /** @var int|mixed Defines the database port [DEFAULT: 3306] */
    private int $dbPort;

    /** @var string|mixed Defines the database name */
    private string $dbName;

    /** @var string|mixed Defines the database user */
    private string $dbUser;

    /** @var string|mixed Defines the database password */
    private string $dbPass;

    /** @var string|mixed Defines the database charset [DEFAULT: utf8mb4] */
    private string $dbCharset;

    /** @var string|mixed Defines the database collation [DEFAULT: utf8mb4_unicode_ci] */
    private string $dbCollation;

    /** @var int|mixed Defines the database timeout [DEFAULT: 10] */
    private int $dbTimeout;

    /** @var bool|mixed Defines whether the database is persistent [DEFAULT: false] */
    private bool $dbPersistent;

    public function __construct(array $config = [])
    {
        $this->dbHost = $config['host'] ?? 'localhost';
        $this->dbPort = $config['port'] ?? 3306;
        $this->dbName = $config['dbname'] ?? '';
        $this->dbUser = $config['user'] ?? '';
        $this->dbPass = $config['pass'] ?? '';
        $this->dbCharset = $config['charset'] ?? 'utf8mb4';
        $this->dbCollation = $config['collation'] ?? 'utf8mb4_unicode_ci';
        $this->dbTimeout = $config['timeout'] ?? 10;
        $this->dbPersistent = $config['persistent'] ?? false;

        $dsn = "mysql:host=$this->dbHost;port=$this->dbPort;dbname=$this->dbName;charset=$this->dbCharset";

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => $this->dbTimeout,
            PDO::ATTR_PERSISTENT => $this->dbPersistent,
            PDO::ATTR_CASE => PDO::CASE_NATURAL,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES $this->dbCharset COLLATE $this->dbCollation"
        ];

        try {
            parent::__construct($dsn, $this->dbUser, $this->dbPass, $options);
        } catch (PDOException $e) {
            // $this->logError($e->getMessage());
            exit;
        }
    }

    /**
     * @param string $message
     * @return void
     */
    private function logError(string $message): void
    {
        $timestamp = date('Y-m-d H:i:s');
        $logDir = __DIR__ . '/database-log';

        if (!is_dir($logDir) && !mkdir($logDir, 0755, true))
            die('Cannot create log folder!');

        $logFile = $logDir . '/database-' . date('Y-m-d') . '.log';
        $errorMessage = "[$timestamp] Database error: $message\n";

        if (file_put_contents($logFile, $errorMessage, FILE_APPEND) === false)
            die('Cannot write in log file!');
    }

    /**
     * @param string $sql
     * @param array $params
     * @return mixed
     */
    public function fetchOne(string $sql, array $params = []): mixed
    {
        $stmt = $this->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }

    /**
     * @param string $sql
     * @param array $params
     * @return false|array
     */
    public function fetchAllAssoc(string $sql, array $params = []): false|array
    {
        $stmt = $this->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param string $sql
     * @param array $params
     * @return array
     */
    public function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @param string $sql
     * @param array $params
     * @return mixed
     */
    public function fetchValue(string $sql, array $params = []): mixed
    {
        $stmt = $this->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }

    /**
     * @param callable $callback
     * @return mixed
     * @throws Exception
     */
    public function transactionSafe(callable $callback): mixed
    {
        try {
            $this->beginTransaction();
            $result = $callback($this);
            $this->commit();
            return $result;
        } catch (Exception $e) {
            $this->rollBack();
            $this->logError($e->getMessage());
            throw $e;
        }
    }

    /**
     * @return array
     */
    public function getTables(): array
    {
        $stmt = $this->query('SHOW TABLES');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param string $table
     * @return array
     */
    public function showColumnsInTable(string $table): array
    {
        $stmt = $this->query("SHOW COLUMNS FROM `$table`");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param string $table
     * @return bool
     */
    public function hasTable(string $table): bool
    {
        $stmt = $this->prepare(
            "SELECT COUNT(*) 
         FROM information_schema.tables 
         WHERE table_schema = DATABASE() 
         AND table_name = ?"
        );

        $stmt->execute([$table]);

        return (bool)$stmt->fetchColumn();
    }

    /**
     * @param string $table
     * @return int
     */
    public function countRows(string $table): int
    {
        return (int)$this->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
    }

    /**
     * @return string
     */
    public function getDatabaseName(): string
    {
        return $this->query('SELECT DATABASE()')->fetchColumn();
    }

    /**
     * @param string $filePath
     * @return self
     */
    public static function fromEnv(string $filePath): self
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
                    case 'DB_HOST':
                        $config['host'] = $value;
                        break;
                    case 'DB_PORT':
                        $config['port'] = (int)$value;
                        break;
                    case 'DB_NAME':
                        $config['dbname'] = $value;
                        break;
                    case 'DB_USER':
                        $config['user'] = $value;
                        break;
                    case 'DB_PASS':
                    case 'DB_PASSWORD':
                        $config['pass'] = $value;
                        break;
                    case 'DB_CHARSET':
                        $config['charset'] = $value;
                        break;
                    case 'DB_COLLATION':
                        $config['collation'] = $value;
                        break;
                    case 'DB_TIMEOUT':
                        $config['timeout'] = (int)$value;
                        break;
                    case 'DB_PERSISTENT':
                        $config['persistent'] = filter_var($value, FILTER_VALIDATE_BOOLEAN);
                        break;
                }
            }
        }
        return new self($config);
    }
}