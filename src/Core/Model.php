<?php
namespace App\Core;

use PDO;

/**
 * Modelo base muy liviano sobre PDO. Cada modelo concreto sólo declara su
 * tabla. Evita repetir SQL en los controladores y mantiene una única forma de
 * acceder a los datos.
 */
abstract class Model
{
    /** Nombre de la tabla; lo define cada modelo concreto. */
    protected static string $table = '';

    protected static function db(): PDO
    {
        return Database::connection();
    }

    /** Lista registros con filtro y orden opcionales. */
    public static function all(string $where = '', array $params = [], string $order = 'id DESC', int $limit = 200): array
    {
        $sql = 'SELECT * FROM ' . static::$table;
        if ($where !== '') {
            $sql .= ' WHERE ' . $where;
        }
        $sql .= ' ORDER BY ' . $order . ' LIMIT ' . (int) $limit;

        $stmt = static::db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Busca un registro por su id. */
    public static function find($id): ?array
    {
        $stmt = static::db()->prepare('SELECT * FROM ' . static::$table . ' WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** Busca el primer registro que coincida con una columna. */
    public static function findBy(string $column, $value): ?array
    {
        $stmt = static::db()->prepare('SELECT * FROM ' . static::$table . " WHERE {$column} = ? LIMIT 1");
        $stmt->execute([$value]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** Inserta un registro y devuelve el id generado. */
    public static function create(array $data): int
    {
        $columns      = array_keys($data);
        $placeholders = array_map(fn($c) => ':' . $c, $columns);

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            static::$table,
            implode(', ', $columns),
            implode(', ', $placeholders)
        );

        $stmt = static::db()->prepare($sql);
        $stmt->execute($data);
        return (int) static::db()->lastInsertId();
    }

    /** Actualiza un registro por id. */
    public static function update($id, array $data): void
    {
        $set = implode(', ', array_map(fn($c) => "{$c} = :{$c}", array_keys($data)));
        $data['id'] = $id;

        $stmt = static::db()->prepare('UPDATE ' . static::$table . " SET {$set} WHERE id = :id");
        $stmt->execute($data);
    }

    /** Cuenta registros (con filtro opcional). */
    public static function count(string $where = '', array $params = []): int
    {
        $sql = 'SELECT COUNT(*) AS c FROM ' . static::$table;
        if ($where !== '') {
            $sql .= ' WHERE ' . $where;
        }
        $stmt = static::db()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetch()['c'];
    }

    /** Ejecuta una consulta arbitraria. */
    public static function query(string $sql, array $params = []): array
    {
        $stmt = static::db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
