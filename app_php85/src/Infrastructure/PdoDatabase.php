<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Config\AppSettings;
use App\Support\AppLog;
use PDO;
use PDOException;
use Pdo\Mysql;

final class PdoDatabase
{
    private ?PDO $pdo = null;
    private bool $connected = false;

    /** @var array<string, mixed> */
    private array $bindParams = [];

    public int $queryCount = 0;

    /** @var list<array{sql: string, time_ms: float, params: array<string, mixed>}> */
    private array $queryLogEntries = [];

    public ?string $lastError = null;

    public function __construct(
        private readonly AppSettings $settings,
    ) {
    }

    public function connect(): bool
    {
        $dsn = 'mysql:host=' . $this->settings->dbHost . ';dbname=' . $this->settings->dbName . ';charset=utf8mb4';

        $options = [
            Mysql::ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_czech_ci, SESSION sql_mode = ''",
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ];

        try {
            $this->pdo = new PDO($dsn, $this->settings->dbUser, $this->settings->dbPassword, $options);
        } catch (PDOException $e) {
            AppLog::write('db_error.log', 'Connect: ' . $e->getMessage());
            $this->connected = false;
            return false;
        }

        $this->connected = true;
        return true;
    }

    public function isConnected(): bool
    {
        return $this->connected;
    }

    public function bindParam(string $id, mixed $val): string
    {
        $origId = $id;
        $i = 2;

        while (isset($this->bindParams[':' . $id])) {
            $id = $origId . '_' . $i;
            $i++;
        }

        $this->bindParams[':' . $id] = $val;

        return $id;
    }

    /** @param array<string, mixed> $arr */
    public function bindParams(array $arr): bool
    {
        foreach ($arr as $key => $val) {
            $this->bindParam((string) $key, $val);
        }

        return true;
    }

    /** @return list<array{sql: string, time_ms: float, params: array<string, mixed>}> */
    public function queryLog(): array
    {
        return $this->queryLogEntries;
    }

    /**
     * @param list<int> $ids
     * @return array{sql: string, params: array<string, int>}
     */
    public static function whereIn(string $column, array $ids, string $prefix = 'id'): array
    {
        if ($ids === []) {
            return ['sql' => '0=1', 'params' => []];
        }

        $params = [];
        $placeholders = [];
        foreach (array_values($ids) as $i => $id) {
            $key = $prefix . '_' . $i;
            $placeholders[] = ':' . $key;
            $params[$key] = $id;
        }

        return [
            'sql' => $column . ' IN (' . implode(', ', $placeholders) . ')',
            'params' => $params,
        ];
    }

    #[\NoDiscard]
    public function query(string $sql): QueryResult|false
    {
        if ($this->pdo === null) {
            return false;
        }

        $this->queryCount++;
        $start = microtime(true);

        $stmt = $this->pdo->prepare($sql);
        if ($stmt === false) {
            $this->error($sql, $this->pdo->errorInfo());
            $this->bindParams = [];
            return false;
        }

        $params = $this->bindParams;
        $this->bindParams = [];

        if (!$stmt->execute($params)) {
            $this->error($sql, $stmt->errorInfo());
            return false;
        }

        $time = microtime(true) - $start;
        if ($time > 2) {
            AppLog::write('slow_query.log', round($time, 3) . 's ' . preg_replace('/\s+/', ' ', $sql));
        }

        $this->recordQuery($sql, $time, $params);

        return new QueryResult($stmt, $stmt->rowCount());
    }

    /**
     * @param array<string, mixed> $params
     */
    #[\NoDiscard]
    public function execute(string $sql, array $params = []): QueryResult|false
    {
        if ($this->pdo === null) {
            return false;
        }

        $this->queryCount++;
        $start = microtime(true);

        $stmt = $this->pdo->prepare($sql);
        if ($stmt === false) {
            $this->error($sql, $this->pdo->errorInfo());
            return false;
        }

        if (!$stmt->execute($params)) {
            $this->error($sql, $stmt->errorInfo());
            return false;
        }

        $time = microtime(true) - $start;
        if ($time > 2) {
            AppLog::write('slow_query.log', round($time, 3) . 's ' . preg_replace('/\s+/', ' ', $sql));
        }

        $this->recordQuery($sql, $time, $params);

        return new QueryResult($stmt, $stmt->rowCount());
    }

    /**
     * @param array<string, mixed> $params
     * @return list<array<string, mixed>>
     */
    public function fetchAll(string $sql, array $params = []): array
    {
        $res = $this->execute($sql, $params);
        if ($res === false) {
            return [];
        }

        return $res->fetchAll();
    }

    /**
     * @param array<string, mixed> $params
     */
    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>|null
     */
    public function fetchOne(string $sql, array $params = []): ?array
    {
        $res = $this->execute($sql, $params);
        if ($res === false) {
            return null;
        }

        $r = $res->fetchAssoc();

        return $r !== false ? $r : null;
    }

    /**
     * @param array<string, mixed> $params
     */
    public function fetchValue(string $sql, array $params = []): mixed
    {
        $r = $this->fetchOne($sql, $params);
        if ($r === null) {
            return null;
        }

        return reset($r);
    }

    /** @return list<array<string, mixed>> */
    public function queryResult(string $sql): array
    {
        $res = $this->query($sql);
        if ($res === false) {
            return [];
        }

        return $res->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function queryOneResult(string $sql): ?array
    {
        $res = $this->query($sql);
        if ($res === false) {
            return null;
        }

        $r = $res->fetchAssoc();

        return $r !== false ? $r : null;
    }

    public function queryValue(string $sql): mixed
    {
        $r = $this->queryOneResult($sql);
        if ($r === null) {
            return null;
        }

        return reset($r);
    }

    /** @return array<string, mixed>|null */
    public function getById(int|string $id, string $table, string $idName = 'id'): ?array
    {
        return $this->fetchOne(
            'SELECT * FROM `' . $table . '` WHERE `' . $idName . '` = :id LIMIT 1',
            ['id' => (int) $id],
        );
    }

    /** @param array<string, mixed> $data */
    public function insert(array $data, string $table): int|false
    {
        $cols = [];
        $values = [];

        foreach ($data as $key => $val) {
            $cols[] = '`' . $key . '`';
            $values[] = ':' . $this->bindParam((string) $key, $val);
        }

        $res = $this->query(
            'INSERT INTO `' . $table . '` (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $values) . ')'
        );
        if ($res === false || $this->pdo === null) {
            return false;
        }

        return (int) $this->pdo->lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public function update(array $data, string $table, string $idName): QueryResult|false
    {
        $set = [];
        foreach ($data as $key => $val) {
            if ($key === $idName) {
                continue;
            }
            $set[] = '`' . $key . '` = :' . $this->bindParam((string) $key, $val);
        }

        $bind = $this->bindParam($idName, $data[$idName]);

        return $this->query(
            'UPDATE `' . $table . '` SET ' . implode(', ', $set) . ' WHERE `' . $idName . '` = :' . $bind
        );
    }

    /**
     * @param array<string, mixed> $params
     */
    private function recordQuery(string $sql, float $seconds, array $params): void
    {
        if (!$this->settings->devConsoleEnabled()) {
            return;
        }

        $this->queryLogEntries[] = [
            'sql' => $sql,
            'time_ms' => $seconds * 1000,
            'params' => $params,
        ];
    }

    /** @param array<int|string, mixed> $info */
    private function error(string $sql, array $info): void
    {
        $this->lastError = $info[2] ?? 'Unknown error';
        AppLog::write('sql_error.log', ($info[2] ?? '') . ' | ' . preg_replace('/\s+/', ' ', $sql));

        if ($this->settings->debug) {
            echo '<pre class="sql_error">' . htmlspecialchars((string) ($info[2] ?? ''), ENT_QUOTES, 'UTF-8')
                . "\n" . htmlspecialchars($sql, ENT_QUOTES, 'UTF-8') . '</pre>';
        }
    }
}