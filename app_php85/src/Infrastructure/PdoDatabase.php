<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Config;
use App\Support\AppLog;
use PDO;
use PDOException;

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

    public function connect(): bool
    {
        $dsn = 'mysql:host=' . Config::dbHost() . ';dbname=' . Config::dbName() . ';charset=utf8mb4';

        $options = [
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_czech_ci, SESSION sql_mode = ''",
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ];

        try {
            $this->pdo = new PDO($dsn, Config::dbUser(), Config::dbPass(), $options);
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

    /** @return list<array<string, mixed>> */
    public function queryResult(string $sql): array
    {
        $res = $this->query($sql);
        if ($res === false) {
            return [];
        }

        $result = [];
        while ($r = $res->fetchAssoc()) {
            $result[] = $r;
        }

        return $result;
    }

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

    public function escapeForLegacyFilter(string $val): string
    {
        return addslashes($val);
    }

    public function getById(int|string $id, string $table, string $idName = 'id'): ?array
    {
        $bind = $this->bindParam($idName, (int) $id);
        return $this->queryOneResult('SELECT * FROM ' . $table . ' WHERE ' . $idName . ' = :' . $bind . ' LIMIT 1');
    }

    /** @param list<string> $where */
  public function getWhere(array $where, bool $showWhere = true, string $operator = 'and'): string
    {
        if ($where === []) {
            return '';
        }

        $exit = $showWhere ? ' WHERE' : ' AND';
        $operators = ['<>', '!=', '>=', '<=', '=', '<', '>'];

        $i = 1;
        foreach ($where as $val) {
            $valOperator = '';
            foreach ($operators as $op) {
                if (str_contains($val, $op)) {
                    $valOperator = $op;
                    break;
                }
            }

            if ($valOperator !== '' && !str_contains($val, '(') && stripos($val, ' like ') === false) {
                $valarr = explode($valOperator, $val, 2);
                $valId = trim($valarr[0]);
                $valVal = trim($valarr[1]);

                if (str_starts_with($valVal, "'")) {
                    $valVal = str_replace("'", '', $valVal);
                }

                $bind = $this->bindParam(str_replace('.', '_', $valId), $valVal);
                $val = $valId . ' ' . $valOperator . ' :' . $bind;
            }

            if ($i !== 1) {
                $exit .= ' ' . $operator;
            }
            $exit .= ' ' . $val;
            $i++;
        }

        return $exit;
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
            'INSERT INTO ' . $table . ' (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $values) . ')'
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
            'UPDATE ' . $table . ' SET ' . implode(', ', $set) . ' WHERE `' . $idName . '` = :' . $bind
        );
    }

    /**
     * @param array<string, mixed> $params
     */
    private function recordQuery(string $sql, float $seconds, array $params): void
    {
        if (!Config::devConsoleEnabled()) {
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

        if (Config::DEBUG) {
            echo '<pre class="sql_error">' . htmlspecialchars((string) ($info[2] ?? ''), ENT_QUOTES, 'UTF-8')
                . "\n" . htmlspecialchars($sql, ENT_QUOTES, 'UTF-8') . '</pre>';
        }
    }
}