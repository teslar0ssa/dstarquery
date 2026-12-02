<?php
// Health check for the deploy tool: answers "OK" only if the website can connect to the database and
// read the lookup table. A brand-new server has no table until its first gateway upload; that's OK too.
declare(strict_types=1);
define('DSQ', true);
require __DIR__ . '/inc/bootstrap.php';

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
try {
    $r = db_rows("SELECT to_regclass('public.sync_mng') IS NULL
                         OR has_table_privilege('public.sync_mng', 'SELECT') AS ok")[0] ?? [];
    if (($r['ok'] ?? 'f') !== 't') {
        throw new RuntimeException('the web role cannot read sync_mng');
    }
    echo 'OK';
} catch (RuntimeException $e) {
    error_log('dstarquery health.php: ' . $e->getMessage());
    http_response_code(503);
    echo 'DB ERROR';
}
