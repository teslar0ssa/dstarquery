<?php
// The old 2009 "admin" lookup was a copy of the main page; send old bookmarks there.
$call = $_GET['callsign'] ?? $_POST['callsign'] ?? '';
$to   = '/index.php' . (is_string($call) && preg_match('/^\s*[A-Za-z0-9]{1,8}\s*$/', $call)
        ? '?callsign=' . rawurlencode(strtoupper(trim($call))) : '');
header('Location: ' . $to, true, 301);
