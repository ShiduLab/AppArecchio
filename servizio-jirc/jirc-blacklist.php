<?php
declare(strict_types=1);

const JIRC_BAN_BEGIN = '# BEGIN JIRCNET SITE BLACKLIST';
const JIRC_BAN_END = '# END JIRCNET SITE BLACKLIST';

function jircSiteRules(): string {
    $root = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    if ($root === false || $root === '') fail(503);
    return $root . '/.htaccess';
}

function jircReadSiteRules(string $path): array {
    $source = @file_get_contents($path);
    if ($source === false) fail(503);
    $pattern = '~^' . preg_quote(JIRC_BAN_BEGIN,'~') . '\R(.*?)^' . preg_quote(JIRC_BAN_END,'~') . '(?:\R|$)~ms';
    $blocks = preg_match_all($pattern,$source,$matches);
    if ($blocks > 1 || substr_count($source,JIRC_BAN_BEGIN) !== $blocks || substr_count($source,JIRC_BAN_END) !== $blocks) fail(503);
    preg_match_all('~^Deny from ([0-9a-f:.]+)\R~mi',$matches[1][0] ?? '',$rules);
    return [$source,$matches[0][0] ?? '',$rules[1]];
}

function jircEditSiteBan(string $ip, bool $blocked): array {
    $packed = filter_var($ip,FILTER_VALIDATE_IP) ? inet_pton($ip) : false;
    if ($packed === false) fail(400);
    $ip = inet_ntop($packed);
    $path = jircSiteRules();
    [$source,$previous,$ips] = jircReadSiteRules($path);
    $next = $blocked ? array_values(array_unique([...$ips,$ip])) : array_values(array_diff($ips,[$ip]));
    if ($ips === $next) return $ips;
    sort($next,SORT_STRING);
    $rules = '';
    if ($next) {
        $rules = JIRC_BAN_BEGIN . "\n";
        foreach ($next as $address) $rules .= "Deny from $address\n";
        $rules .= JIRC_BAN_END . "\n";
    }
    $updated = $previous === '' ? $rules . $source : str_replace($previous,$rules,$source);
    $temporary = tempnam(dirname($path),'.htaccess-jirc-');
    if ($temporary === false) fail(503);
    try {
        $permissions = fileperms($path);
        if ($permissions === false || file_put_contents($temporary,$updated) !== strlen($updated)
            || !chmod($temporary,$permissions & 0777) || file_get_contents($path) !== $source
            || !rename($temporary,$path)) fail(503);
    } finally { if (is_file($temporary)) @unlink($temporary); }
    return $next;
}

function jircLoginWithBlacklist(PDO $db, array $data, int $now): array {
    $ip = jircIp();
    $key = digest($ip);
    if (in_array($ip,jircReadSiteRules(jircSiteRules())[2],true)) return [403,[]];
    try {
        $result = jircLogin($data);
    } catch (RuntimeException $error) {
        if ($error->getCode() !== 403) throw $error;
        historyQuery($db,'INSERT INTO jirc_login_failures (ip,attempts,updated) VALUES (?,1,?)
            ON CONFLICT(ip) DO UPDATE SET attempts=min(attempts+1,3),updated=excluded.updated',[$key,$now]);
        $count = (int) historyQuery($db,'SELECT attempts FROM jirc_login_failures WHERE ip=?',[$key])->fetchColumn();
        if ($count >= 3) {
            jircEditSiteBan($ip,true);
            historyQuery($db,'DELETE FROM jirc_login_failures WHERE ip=?',[$key]);
        }
        return [403,[]];
    }
    historyQuery($db,'DELETE FROM jirc_login_failures WHERE ip=?',[$key]);
    return [200,$result];
}
