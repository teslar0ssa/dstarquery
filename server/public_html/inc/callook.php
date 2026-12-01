<?php
// US license data from callook.info (one request per lookup, short timeout, optional).
declare(strict_types=1);
if (!defined('DSQ')) { http_response_code(404); exit; }

/** callook.info record for a callsign, or null if not found / not US / service unavailable. */
function callook_lookup(string $call): ?array
{
    $ctx = stream_context_create([
        'http' => [
            'timeout'       => CALLOOK_TIMEOUT,
            'ignore_errors' => true,
            'header'        => "User-Agent: dstarquery (" . SITE_URL . ")\r\n",
        ],
    ]);
    $json = @file_get_contents('https://callook.info/' . rawurlencode($call) . '/json', false, $ctx);
    if ($json === false || $json === '') {
        return null;
    }
    $d = json_decode($json, true);
    if (!is_array($d) || ($d['status'] ?? '') !== 'VALID') {
        return null;
    }
    return $d;
}

/** Only link to http(s) addresses. */
function safe_url(?string $url): ?string
{
    return ($url !== null && preg_match('~^https?://~i', $url)) ? $url : null;
}

function render_callook(array $d): string
{
    $type    = ($d['type'] ?? '') === 'CLUB' ? 'Club station' : 'Operator';
    $rows    = [
        'Name'     => $d['name'] ?? '',
        'Class'    => $d['current']['operClass'] ?? '',
        'Location' => $d['address']['line2'] ?? '',
        'Expires'  => $d['otherInfo']['expiryDate'] ?? '',
    ];
    if (($d['type'] ?? '') === 'CLUB') {
        unset($rows['Class']);
        $t = trim(($d['trustee']['callsign'] ?? '') . ' ' . ($d['trustee']['name'] ?? ''));
        $rows['Trustee'] = $t;
    }
    $html = "<section class=\"card\">\n<h3>$type <small>via <a href=\"https://callook.info/\">callook.info</a></small></h3>\n<dl class=\"facts\">\n";
    foreach ($rows as $label => $value) {
        if ($value !== '') {
            $html .= '<dt>' . h($label) . '</dt><dd>' . h($value) . "</dd>\n";
        }
    }
    if ($uls = safe_url($d['otherInfo']['ulsUrl'] ?? null)) {
        $html .= '<dt>FCC ULS</dt><dd><a href="' . h($uls) . "\">License record</a></dd>\n";
    }
    return $html . "</dl>\n</section>\n";
}
