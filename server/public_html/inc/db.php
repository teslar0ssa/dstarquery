<?php
// Database access: one connection per request, parameterized queries only.
declare(strict_types=1);
if (!defined('DSQ')) { http_response_code(404); exit; }

/** @return resource|\PgSql\Connection */
function db()
{
    static $conn = null;
    if ($conn === null) {
        $c = @pg_connect(DB_DSN);
        if ($c === false) {
            throw new RuntimeException('database connection failed');
        }
        $conn = $c;
    }
    return $conn;
}

/**
 * Run a query with $1, $2... placeholders and return all rows as associative arrays.
 * Values are always sent separately from the SQL, so input can never change the query.
 */
function db_rows(string $sql, array $params = []): array
{
    $res = @pg_query_params(db(), $sql, $params);
    if ($res === false) {
        throw new RuntimeException('query failed: ' . pg_last_error(db()));
    }
    $rows = pg_fetch_all($res) ?: [];
    pg_free_result($res);
    return $rows;
}
