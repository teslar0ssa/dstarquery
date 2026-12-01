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

/**
 * The licence details shown beside the callsign:
 *   kind     'Operator' or 'Club station'      class  licence class (operators only)
 *   facts    label => text, in display order   uls    FCC licence record URL, or null
 */
function callook_facts(array $d): array
{
    $club  = ($d['type'] ?? '') === 'CLUB';
    $facts = [
        'Name'     => (string) ($d['name'] ?? ''),
        'Location' => (string) ($d['address']['line2'] ?? ''),
        'Expires'  => (string) ($d['otherInfo']['expiryDate'] ?? ''),
    ];
    if ($club) {
        $facts['Trustee'] = trim(($d['trustee']['callsign'] ?? '') . ' ' . ($d['trustee']['name'] ?? ''));
    }
    return [
        'kind'  => $club ? 'Club station' : 'Operator',
        'class' => $club ? '' : ucfirst(strtolower((string) ($d['current']['operClass'] ?? ''))),
        'facts' => array_filter($facts, fn ($v) => $v !== ''),
        'uls'   => safe_url($d['otherInfo']['ulsUrl'] ?? null),
    ];
}
