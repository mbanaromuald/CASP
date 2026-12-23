<?php
class DB
{
    private static $pdo = null;

    public static function connect($c = null)
    {
        if ($c === null) { $c = cfg('db'); }
        if (!$c) { throw new RuntimeException('Base de données non configurée'); }
        if ($c['driver'] === 'sqlite') {
            $pdo = new PDO('sqlite:' . $c['sqlite']);
            $pdo->exec('PRAGMA foreign_keys = OFF');
            $pdo->exec('PRAGMA journal_mode = WAL');
            $pdo->exec('PRAGMA busy_timeout = 5000');
        } else {
            $dsn = 'mysql:host=' . $c['host'] . ';port=' . (int)($c['port'] ?? 3306) . ';dbname=' . $c['name'] . ';charset=utf8mb4';
            $pdo = new PDO($dsn, $c['user'], $c['pass']);
            $pdo->exec("SET NAMES utf8mb4");
            $pdo->exec("SET time_zone = '+00:00'");
        }
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        return $pdo;
    }

    public static function pdo()
    {
        if (self::$pdo === null) { self::$pdo = self::connect(); }
        return self::$pdo;
    }

    public static function use_pdo($pdo) { self::$pdo = $pdo; }

    public static function driver()
    {
        return self::pdo()->getAttribute(PDO::ATTR_DRIVER_NAME);
    }

    public static function q($sql, $params = [])
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        return $st;
    }

    public static function all($sql, $params = []) { return self::q($sql, $params)->fetchAll(); }

    public static function one($sql, $params = [])
    {
        $r = self::q($sql, $params)->fetch();
        return $r === false ? null : $r;
    }

    public static function val($sql, $params = [])
    {
        $r = self::q($sql, $params)->fetch(PDO::FETCH_NUM);
        return $r === false ? null : $r[0];
    }

    public static function exec($sql, $params = []) { return self::q($sql, $params)->rowCount(); }

    public static function insert($table, $data)
    {
        $cols = array_keys($data);
        $sql = 'INSERT INTO ' . $table . ' (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')';
        self::q($sql, array_values($data));
        return (int)self::pdo()->lastInsertId();
    }

    public static function update($table, $data, $id, $idcol = 'id')
    {
        $set = [];
        foreach (array_keys($data) as $c) { $set[] = $c . '=?'; }
        $vals = array_values($data);
        $vals[] = $id;
        return self::q('UPDATE ' . $table . ' SET ' . implode(',', $set) . ' WHERE ' . $idcol . '=?', $vals)->rowCount();
    }

    public static function tx($fn)
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try { $r = $fn(); $pdo->commit(); return $r; }
        catch (Throwable $e) { if ($pdo->inTransaction()) { $pdo->rollBack(); } throw $e; }
    }

    /** Exécute un script SQL du schéma en remplaçant {PK} et {ENGINE}. */
    public static function run_schema($file, $driver)
    {
        $sql = file_get_contents($file);
        if ($driver === 'sqlite') {
            $sql = str_replace(['{PK}', '{ENGINE}'], ['INTEGER PRIMARY KEY AUTOINCREMENT', ''], $sql);
        } else {
            $sql = str_replace(['{PK}', '{ENGINE}'], ['INTEGER AUTO_INCREMENT PRIMARY KEY', ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'], $sql);
        }
        foreach (preg_split('/;\s*\n/', $sql) as $stmt) {
            $stmt = trim($stmt);
            if ($stmt !== '') { self::pdo()->exec($stmt); }
        }
    }
}
