<?php
declare(strict_types=1);

function jircIp(): string {
    $packed = inet_pton($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
    if ($packed === false) fail(503);
    if (strlen($packed) === 16 && substr($packed,0,12) === hex2bin('00000000000000000000ffff')) {
        $packed = substr($packed,12);
    }
    return inet_ntop($packed);
}

function jircBrowser(bool $create = false): string {
    $value = $_COOKIE['jirc_browser'] ?? '';
    if (!validToken($value)) {
        if (!$create) return '';
        $value = token();
        setcookie('jirc_browser', $value, [
            'expires'=>time()+31536000, 'secure'=>true, 'httponly'=>true, 'samesite'=>'Strict'
        ]);
    }
    return digest($value);
}

function jircAdmin(): bool {
    $file = __DIR__ . '/.apparecchio/operator.php';
    if (!is_file($file)) return false;
    $config = require $file;
    $user = $_SERVER['PHP_AUTH_USER'] ?? '';
    $password = $_SERVER['PHP_AUTH_PW'] ?? '';
    return is_array($config) && is_string($config['hash'] ?? null) && is_string($config['user'] ?? null)
        && strlen($password) <= 1024 && password_verify($password,$config['hash'])
        && hash_equals($config['user'],$user);
}

function jircClient(): array {
    $headers = ['agent'=>'HTTP_USER_AGENT','brands'=>'HTTP_SEC_CH_UA',
        'platform'=>'HTTP_SEC_CH_UA_PLATFORM','mobile'=>'HTTP_SEC_CH_UA_MOBILE','language'=>'HTTP_ACCEPT_LANGUAGE'];
    $client = [];
    foreach ($headers as $name=>$header) {
        $value = trim($_SERVER[$header] ?? '');
        if ($value !== '') $client[$name] = substr($value,0,512);
    }
    return $client;
}

function jircDisplayName(array $person): string {
    return (in_array($person['role'] ?? '', ['admin','operator'],true) ? '@' : '+') . ltrim($person['name'], '@+');
}

function jircNotice(array &$room, string $kind, string $actor, string $target, int $now, string $reason = ''): void {
    $id = $room['next'] = max($now*1000,$room['next']+1);
    $room['service'][] = ['id'=>$id,'kind'=>'service','to'=>'all','action'=>$kind,'actor'=>$actor,
        'target'=>$target,'room'=>$room['title'] ?? 'Stanza AppArecchio','time'=>$now];
    if ($reason !== '') $room['service'][array_key_last($room['service'])]['reason'] = $reason;
    if (count($room['service']) > 256) array_shift($room['service']);
}

function jircWho(array $person, int $now): array {
    $data = $person['client'] ?? [];
    $agent = $data['agent'] ?? '';
    $browser = 'Non rilevato';
    foreach (['Opera'=>'~OPR/|Opera Mini|Opera Mobi~i','Edge'=>'~Edg(?:A|iOS)?/~i',
              'Samsung Internet'=>'~SamsungBrowser/~i','Firefox'=>'~Firefox/|FxiOS/~i',
              'Chrome'=>'~Chrome/|CriOS/~i','Safari'=>'~Safari/~i'] as $name=>$pattern) {
        if (preg_match($pattern,$agent)) {$browser=$name;break;}
    }
    $device = match (true) {
        preg_match('~iPad|Tablet|Android(?!.*Mobile)~i',$agent) === 1 => 'Tablet',
        ($data['mobile'] ?? '') === '?1' || preg_match('~Mobile|iPhone|Android~i',$agent) === 1 => 'Cellulare',
        $agent !== '' => 'Computer o altro dispositivo',
        default => 'Non rilevato'
    };
    return ['name'=>$person['name'],'ip'=>$person['address'],'browser'=>$browser,'device'=>$device,
        'client'=>$data,'role'=>$person['role'] ?? 'member','joined'=>$person['joined'] ?? null,
        'lastSeen'=>$person['lastSeen'],'present'=>jircPresent($person,$now)];
}

function jircPresent(array $person, int $now): bool {
    $timeout = !empty($person['web']) || ($person['role'] ?? '') === 'admin' ? 180000 : PRESENCE_MS;
    return ($person['lastSeen'] ?? 0) > $now - $timeout;
}

function jircExpireMembers(array &$room, int $now): void {
    foreach ($room['members'] as $id=>$person) {
        if (jircPresent($person,$now)) continue;
        jircNotice($room,'ping-timeout',jircDisplayName($person),'',$now,'Server Ping timeout');
        unset($room['members'][$id]);
        if (($room['operator'] ?? null) === $id) $room['operator'] = null;
    }
}

function jircResume(array &$room, int $now): array {
    $browser = jircBrowser();
    if ($browser === '' || isset($room['resumeBlocked'][$browser])) fail(404);
    $address = jircIp();
    $ip = digest($address);
    if (isset($room['bannedBrowser'][$browser]) ||
        isset($room['bannedIp'][$ip])) fail(451);
    foreach (array_reverse($room['members'],true) as $id=>$person) {
        if (($person['browser'] ?? null) !== $browser || ($person['role'] ?? '') === 'admin') continue;
        $key = substr(hash_hmac('sha256','jirc-web:' . $id,$_COOKIE['jirc_browser']),0,48);
        $room['members'][$id] = array_replace($person,[
            'web'=>true,'webSecret'=>digest($key),'lastSeen'=>$now,'ip'=>$ip,'address'=>$address
        ]);
        return ['key'=>$key];
    }
    fail(404);
}

function jircLabel(mixed $value): string {
    $value = is_string($value) ? trim($value) : '';
    if (!preg_match('/^[^\p{C}@]{1,50}$/uD',$value)) fail(400);
    return $value;
}

function jircNew(array &$rooms, array $body, int $now): array {
    if (count($rooms) >= 80) fail(429);
    $invite = token();
    $owner = jircBrowser(true);
    $rooms[digest($invite)] = [
        'title'=>jircLabel($body['title'] ?? null), 'invite'=>$invite, 'creator'=>$owner,
        'operator'=>null, 'bannedIp'=>[], 'bannedBrowser'=>[],
        'expires'=>$now+30*DAY_MS,'members'=>[],'events'=>[],'live'=>[],'requests'=>[],'grants'=>[],'next'=>0
    ];
    return ['invite'=>$invite, 'chan'=>ltrim($rooms[digest($invite)]['title'], '#')];
}

function jircJoin(array &$room, array $body, int $now, bool $admin = false): array {
    $browser = jircBrowser(true);
    $address = jircIp();
    $ip = digest($address);
    if (!$admin && (isset($room['bannedBrowser'][$browser]) ||
        isset($room['bannedIp'][$ip]))) fail(451);
    $role = $admin ? 'admin' : 'member';
    $name = $admin ? 'jircOp' : jircLabel($body['name'] ?? null);
    if (!$admin && strcasecmp($name,'jircOp') === 0) fail(400);
    foreach ($room['members'] as $id => $person) {
        if (($person['browser'] ?? null) === $browser && ($admin ? ($person['role'] ?? '') === 'admin' : ($room['operator'] ?? null) === $id)) {
            $key = token();
            $room['members'][$id]['secret'] = digest($key);
            $room['members'][$id]['lastSeen'] = $now;
            return ['id'=>$id,'key'=>$key];
        }
        if (jircPresent($person,$now) && strcasecmp($person['name'],$name) === 0) fail(409);
    }
    if (!$admin && ($room['creator'] ?? null) === $browser && ($room['operator'] ?? null) === null) $role = 'operator';
    $result = member($room,$name,$now);
    $room['members'][$result['id']] += ['role'=>$role,'browser'=>$browser,'ip'=>$ip,'address'=>$address];
    if ($role === 'operator') $room['operator'] = $result['id'];
    return $result;
}

function jircMuteKey(array $person, string $id): string {
    return !empty($person['browser']) ? 'browser:' . $person['browser'] : 'member:' . $id;
}

function jircMuted(array $room, string $id): bool {
    $person = $room['members'][$id];
    return ($person['role'] ?? '') !== 'admin' && isset($room['muted'][jircMuteKey($person,$id)]);
}

function jircRemoveMember(array &$room, string $id): void {
    $browser = $room['members'][$id]['browser'] ?? '';
    if ($browser !== '') $room['resumeBlocked'][$browser] = true;
    unset($room['members'][$id]);
    if (($room['operator'] ?? null) === $id) $room['operator'] = null;
}

function jircModerate(array &$room, string $self, array $body): array {
    $role = $room['members'][$self]['role'] ?? '';
    $id = $body['target'] ?? null;
    $kind = $body['kind'] ?? null;
    if (!in_array($role,['operator','admin'],true)) fail(403);
    if (!is_string($id) || $id === $self || !isset($room['members'][$id]) || !in_array($kind,['mute','unmute','kick','ban','op','pull-op'],true)) fail(400);
    $person = $room['members'][$id];
    $targetRole = $person['role'] ?? 'member';
    if ($targetRole === 'admin') fail(403);
    if ($kind === 'op' || $kind === 'pull-op') {
        if ($kind === 'pull-op' && $role !== 'admin') fail(403);
        if ($targetRole !== 'member') fail(400);
        $room['members'][$id]['role'] = 'operator';
        return ['ok'=>true,'changed'=>true];
    }
    if ($kind === 'mute' || $kind === 'unmute') {
        $key = jircMuteKey($person,$id);
        $wasMuted = isset($room['muted'][$key]);
        if ($kind === 'mute') $room['muted'][$key] = true;
        else unset($room['muted'][$key]);
        return ['ok'=>true,'changed'=>$wasMuted !== ($kind === 'mute')];
    }
    if ($kind === 'ban') {
        if (!isset($person['ip'],$person['browser'])) fail(409);
        $room['bannedIp'][$person['ip']] = true;
        $room['bannedBrowser'][$person['browser']] = true;
        if (($room['operator'] ?? null) === $id) unset($room['creator']);
    }
    foreach ($room['members'] as $memberId => $candidate) {
        $blocked = $kind === 'ban'
            && ($candidate['role'] ?? '') !== 'admin'
            && (($candidate['ip'] ?? null) === $person['ip'] || ($candidate['browser'] ?? null) === $person['browser']);
        if ($memberId === $id || $blocked) {
            jircRemoveMember($room,$memberId);
        }
    }
    return ['ok'=>true,'changed'=>true];
}

function jircList(array $rooms,int $now): array {
    $result = [];
    foreach ($rooms as $id => $room) {
        $people = array_values(array_filter($room['members'],static fn($p)=>jircPresent($p,$now)));
        if (!$people && !isset($room['title'])) continue;
        $result[] = [
            'id'=>$id,'title'=>$room['title'] ?? 'Stanza AppArecchio',
            'people'=>array_map(static fn($p)=>['name'=>$p['name'],'role'=>$p['role'] ?? 'member'],$people)
        ];
    }
    return $result;
}
