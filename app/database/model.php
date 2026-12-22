<?php

#[AllowDynamicProperties]
class Model
{
    /** @var string Defines the database table which the model inherits */
    protected static string $table;

    /** @var array Defines all columns in the database table */
    protected static array $columns = [];

    /** @var int Defines the ID of the record */
    public int $id;

    public function __construct(array $data = [])
    {
        foreach ($data as $key => $value)
            if ($key === 'id' || in_array($key, static::$columns, true))
                $this->$key = $value;
    }

    /**
     * @param string $column
     * @return void
     */
    protected static function assertValidColumn(string $column): void
    {
        if (!in_array($column, static::$columns, true))
            throw new InvalidArgumentException("Invalid column: $column");
    }

    /**
     * @param Database $db
     * @param int $id
     * @return static|null
     */
    public static function getByID(Database $db, int $id): ?static
    {
        $sql = "SELECT * FROM `" . static::$table . "` WHERE id = :id LIMIT 1";
        $row = $db->fetchOne($sql, ['id' => $id]);
        return $row ? new static($row) : null;
    }

    /**
     * @param Database $db
     * @param array $params
     * @return static|null
     */
    public static function getByParameters(Database $db, array $params): ?static
    {
        if (empty($params)) return null;

        $conditions = [];
        $bindings = [];

        foreach ($params as $column => $value) {
            static::assertValidColumn($column);
            $conditions[] = "`$column` = :$column";
            $bindings[$column] = $value;
        }

        $sql = "SELECT * FROM `" . static::$table . "` WHERE " . implode(' AND ', $conditions) . " LIMIT 1";
        $row = $db->fetchOne($sql, $bindings);

        return $row ? new static($row) : null;
    }

    /**
     * @param Database $db
     * @param array $params
     * @return array
     */
    public static function getAllByParameters(Database $db, array $params): array
    {
        if (empty($params)) return [];

        $conditions = [];
        $bindings = [];

        foreach ($params as $column => $value) {
            static::assertValidColumn($column);
            $conditions[] = "`$column` = :$column";
            $bindings[$column] = $value;
        }

        $rows = $db->fetchAllAssoc(
            "SELECT * FROM `" . static::$table . "` WHERE " . implode(' AND ', $conditions),
            $bindings
        );

        return array_map(fn($r) => new static($r), $rows ?: []);
    }

    /**
     * @param Database $db
     * @param array $conditions
     * @return array
     */
    public static function getAll(Database $db, array $conditions = []): array
    {
        $sql = "SELECT * FROM `" . static::$table . "`";
        $params = [];

        if (!empty($conditions)) {
            $clauses = [];

            foreach ($conditions as $col => $val) {
                static::assertValidColumn($col);
                $clauses[] = "`$col` = :$col";
                $params[$col] = $val;
            }

            $sql .= " WHERE " . implode(' AND ', $clauses);
        }

        $rows = $db->fetchAllAssoc($sql, $params);
        return array_map(fn($r) => new static($r), $rows ?: []);
    }

    /**
     * @param Database $db
     * @return bool
     */
    public function insert(Database $db): bool
    {
        $props = get_object_vars($this);
        unset($props['id']);

        $filtered = [];

        foreach ($props as $col => $val)
            if (in_array($col, static::$columns, true))
                $filtered[$col] = $val;

        $columns = array_map(fn($c) => "`$c`", array_keys($filtered));
        $placeholders = array_map(fn($c) => ":$c", array_keys($filtered));

        $sql = "INSERT INTO `" . static::$table . "` (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")";

        $stmt = $db->prepare($sql);
        $ok = $stmt->execute($filtered);

        if ($ok) $this->id = (int)$db->lastInsertId();
        return $ok;
    }

    /**
     * @param Database $db
     * @param array $fields
     * @return bool
     */
    public function update(Database $db, array $fields = []): bool
    {
        if (empty($this->id))
            throw new RuntimeException();

        if (empty($fields)) {
            $fields = get_object_vars($this);
            unset($fields['id']);
        }

        $set = [];
        $filtered = [];

        foreach ($fields as $col => $val) {
            static::assertValidColumn($col);
            $set[] = "`$col` = :$col";
            $filtered[$col] = $val;
        }

        $filtered['id'] = $this->id;

        $sql = "UPDATE `" . static::$table . "` SET " .
            implode(', ', $set) .
            " WHERE id = :id";

        $stmt = $db->prepare($sql);
        $ok = $stmt->execute($filtered);

        if ($ok)
            foreach ($fields as $col => $val)
                $this->$col = $val;

        return $ok;
    }

    /**
     * @param Database $db
     * @return bool
     */
    public function delete(Database $db): bool
    {
        if (empty($this->id))
            throw new RuntimeException();

        $stmt = $db->prepare("DELETE FROM `" . static::$table . "` WHERE id = :id");
        $ok = $stmt->execute(['id' => $this->id]);

        if ($ok)
            unset($this->id);

        return $ok;
    }

    /**
     * @param Database $db
     * @return bool
     */
    public function save(Database $db): bool
    {
        return !empty($this->id) ? $this->update($db) : $this->insert($db);
    }

    /**
     * @param string $name
     * @return null
     */
    public function __get(string $name)
    {
        return $this->$name ?? null;
    }

    /**
     * @param string $name
     * @param $value
     * @return void
     */
    public function __set(string $name, $value): void
    {
        if (in_array($name, static::$columns, true) || $name === 'id') {
            $this->$name = $value;
        }
    }
}

