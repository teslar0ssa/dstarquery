<?php
// Health check for the deploy tool: answers "OK" only if the website can read the database.
declare(strict_types=1);
define('DSQ', true);
require __DIR__ . '/inc/bootstrap.php';

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
try {
    echo db_rows('SELECT 1 AS ok FROM sync_mng LIMIT 1') ? 'OK' : 'EMPTY';
} catch (RuntimeException $e) {
    error_log('dstarquery health.php: ' . $e->getMessage());
    http_response_code(503);
    echo 'DB ERROR';
}
