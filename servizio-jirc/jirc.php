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
    if (($person['role'] ?? '') === 'admin') return '@' . jircOperatorNick($person['client'] ?? []);
    return (in_array($person['role'] ?? '', ['admin','operator'],true) ? '@' : '+') . ltrim($person['name'], '@+');
}

function jircOperatorNick(array $client): string {
    $agent = $client['agent'] ?? '';
    if (($client['mobile'] ?? '') === '?1' || preg_match('~Android|iPhone|iPad|iPod|Opera Mini|Opera Mobi~i',$agent)) {
        return 'jircOp-out';
    }
    return $agent !== '' || ($client['mobile'] ?? '') === '?0' ? 'jircOp-in' : 'jircOp';
}

function jircReservedOperatorNick(string $nick): bool {
    return preg_match('/^jircOp(?:-in|-out)?$/iD', $nick) === 1;
}

function jircNotice(array &$room, string $kind, string $actor, string $target, int $now, string $reason = '', ?string $address = null): void {
    $id = $room['next'] = max($now*1000,$room['next']+1);
    $room['service'][] = ['id'=>$id,'kind'=>'service','to'=>'all','action'=>$kind,'actor'=>$actor,
        'target'=>$target,'room'=>$room['title'] ?? 'Stanza AppArecchio','time'=>$now];
    if ($reason !== '') $room['service'][array_key_last($room['service'])]['reason'] = $reason;
    if ($address !== null && filter_var($address,FILTER_VALIDATE_IP)) {
        $room['service'][array_key_last($room['service'])]['address'] = $address;
    }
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
        jircEndPresence($room,$id,$now,true);
    }
}

function jircEndPresence(array &$room, string $id, int $now, bool $timeout = false): void {
    $person = $room['members'][$id];
    unset($room['members'][$id]);
    if (($room['operator'] ?? null) === $id) $room['operator'] = null;
    $action = $timeout ? 'ping-timeout' : 'leave';
    if (($person['role'] ?? '') === 'admin') {
        foreach ($room['members'] as $other) {
            if (($other['role'] ?? '') === 'admin' && jircPresent($other,$now)) {
                $action = $timeout ? 'session-timeout' : 'session-leave';
                break;
            }
        }
    }
    jircNotice($room,$action,jircDisplayName($person),'',$now,$timeout ? 'Server Ping timeout' : '',$person['address'] ?? null);
}

function jircEndBrowserOperatorPresence(array &$rooms, string $browser, int $now): void {
    if ($browser === '') return;
    foreach ($rooms as &$room) {
        foreach ($room['members'] as $id=>$person) {
            if (($person['role'] ?? '') === 'admin' && ($person['browser'] ?? '') === $browser) {
                jircEndPresence($room,$id,$now);
            }
        }
    }
    unset($room);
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

function jircRoomActive(array $room, int $now): bool {
    if (isset($room['closed'])) return false;
    if (!empty($room['persistent']) || ($room['expires'] ?? 0) > $now) return true;
    foreach ($room['members'] ?? [] as $person) {
        if (($person['role'] ?? '') === 'admin') return true;
    }
    return false;
}

function jircChannelTitle(string $title): string {
    return '#' . ltrim($title, '#');
}

function jircLabel(mixed $value): string {
    $value = is_string($value) ? trim($value) : '';
    if (!preg_match('/^[^\p{C}@]{1,50}$/uD',$value)) fail(400);
    return $value;
}

function jircNew(array &$rooms, array $body, int $now, bool $operator = false): array {
    $chan = trim(ltrim(jircLabel($body['title'] ?? null),'#'));
    if ($chan === '' || str_contains($chan,'#')) fail(400);
    $matches = array_filter($rooms,static fn($room)=>isset($room['title'])
        && preg_match('~^'.preg_quote($chan,'~').'$~iuD',trim(ltrim($room['title'],'#'))));
    if ($matches) {
        $matches = array_filter($matches,static fn($room)=>jircRoomActive($room,$now));
        if (!$matches) fail(410);
        if ($operator) {
            $preferred = array_filter($matches,static fn($room)=>!empty($room['persistent']));
            $id = array_key_first($preferred ?: $matches);
            return ['state'=>'operator','id'=>$id,'chan'=>ltrim($matches[$id]['title'],'#')];
        }
        $room = reset($matches);
        $existing = ['state'=>'invite','chan'=>ltrim($room['title'],'#')];
        if (count($matches) === 1 && !empty($room['public']) && validToken($room['invite'] ?? null)) {
            return ['state'=>'public','invite'=>$room['invite'],'chan'=>$existing['chan']];
        }
        return $existing;
    }
    if (count(array_filter($rooms,static fn($room)=>!isset($room['closed']))) >= 80) fail(429);
    $invite = token();
    $owner = jircBrowser(true);
    $rooms[digest($invite)] = [
        'title'=>'#'.$chan, 'invite'=>$invite, 'creator'=>$owner,
        'operator'=>null, 'bannedIp'=>[], 'bannedBrowser'=>[],
        'expires'=>$now+30*DAY_MS,'members'=>[],'events'=>[],'live'=>[],'requests'=>[],'grants'=>[],'next'=>0
    ];
    return ['state'=>'created','invite'=>$invite,'chan'=>$chan];
}

function jircJoin(array &$room, array $body, int $now, bool $admin = false, ?array $account = null): array {
    $browser = jircBrowser(true);
    $address = jircIp();
    $ip = digest($address);
    if (!$admin && (isset($room['bannedBrowser'][$browser]) ||
        isset($room['bannedIp'][$ip]))) fail(451);
    $role = $admin ? 'admin' : 'member';
    $name = $admin ? 'jircOp' : ($account['nick'] ?? jircLabel($body['name'] ?? null));
    if (!$admin && jircReservedOperatorNick($name)) fail(400);
    $accountId = $account === null ? null : (int)$account['id'];
    if ($accountId !== null && isset($room['bannedAccounts'][$accountId])) fail(451);
    foreach ($room['members'] as $id => $person) {
        $sameBrowser = ($person['browser'] ?? null) === $browser;
        $sameAccount = $admin ? ($person['role'] ?? '') === 'admin'
            : ($accountId !== null && ($person['account'] ?? null) === $accountId);
        $sameNick = strcasecmp($person['name'],$name) === 0;
        if ($sameAccount && ($person['role'] ?? '') === 'operator') $role = 'operator';
        if ($sameBrowser && ($sameAccount || (!$admin && $sameNick && !isset($person['account'])))) {
            if ($accountId !== null) {
                $room['members'][$id]['account'] = $accountId;
                $room['members'][$id]['name'] = $name;
                if (isset($room['muted']['browser:'.$browser])) $room['muted']['account:'.$accountId] = true;
            }
            $key = token();
            $room['members'][$id]['secret'] = digest($key);
            $room['members'][$id]['lastSeen'] = $now;
            return ['id'=>$id,'key'=>$key];
        }
        if (!$sameAccount && $sameNick && jircPresent($person,$now)) fail(409);
    }
    if (!$admin && ($room['creator'] ?? null) === $browser && ($room['operator'] ?? null) === null) $role = 'operator';
    $result = member($room,$name,$now,$admin);
    $room['members'][$result['id']] += ['role'=>$role,'browser'=>$browser,'ip'=>$ip,'address'=>$address];
    if ($accountId !== null) $room['members'][$result['id']]['account'] = $accountId;
    if ($role === 'operator' && ($room['operator'] ?? null) === null) $room['operator'] = $result['id'];
    return $result;
}

function jircMuteKey(array $person, string $id): string {
    if (isset($person['account'])) return 'account:' . $person['account'];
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
    if (!is_string($id) || !isset($room['members'][$id]) || !in_array($kind,['mute','unmute','kick','ban','op','pull-op'],true)) fail(400);
    $person = $room['members'][$id];
    $targetRole = $person['role'] ?? 'member';
    if (($id === $self || $targetRole === 'admin') && !($role === 'admin' && $kind === 'kick')) fail(403);
    if ($kind === 'op' || $kind === 'pull-op') {
        if ($kind === 'pull-op' && $role !== 'admin') fail(403);
        if ($targetRole !== 'member') fail(400);
        foreach ($room['members'] as $memberId => &$candidate) {
            if ($memberId === $id || (isset($person['account']) && ($candidate['account'] ?? null) === $person['account'])) {
                $candidate['role'] = 'operator';
            }
        }
        unset($candidate);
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
        if (isset($person['account'])) $room['bannedAccounts'][$person['account']] = true;
        if (($room['operator'] ?? null) === $id) unset($room['creator']);
    }
    foreach ($room['members'] as $memberId => $candidate) {
        $blocked = $kind === 'ban'
            && ($candidate['role'] ?? '') !== 'admin'
            && (($candidate['ip'] ?? null) === $person['ip'] || ($candidate['browser'] ?? null) === $person['browser']);
        $sameAccount = isset($person['account']) && ($candidate['account'] ?? null) === $person['account'];
        if ($memberId === $id || $blocked || $sameAccount) {
            jircRemoveMember($room,$memberId);
        }
    }
    return ['ok'=>true,'changed'=>true];
}

function jircUniqueMembers(array $members): array {
    $people = [];
    foreach ($members as $id=>$person) {
        $key = ($person['role'] ?? '') === 'admin' ? 'admin:'.jircOperatorNick($person['client'] ?? []) :
            (isset($person['account']) ? 'account:'.$person['account'] : 'session:'.$id);
        $people[$key] = $person;
    }
    return array_values($people);
}

function jircList(array $rooms,int $now): array {
    $result = [];
    foreach ($rooms as $id => $room) {
        if (!jircRoomActive($room,$now)) continue;
        $people = jircUniqueMembers(array_filter($room['members'],static fn($p)=>jircPresent($p,$now)));
        if (!$people && !isset($room['title'])) continue;
        $result[] = [
            'id'=>$id,'title'=>$room['title'] ?? 'Stanza AppArecchio',
            'people'=>array_map(static fn($p)=>['name'=>($p['role'] ?? '') === 'admin'
                ? jircOperatorNick($p['client'] ?? []) : $p['name'], 'role'=>$p['role'] ?? 'member'],$people)
        ];
    }
    return $result;
}

function jircFindChannel(array $rooms, string $title, int $now): string {
    $pattern = '~^'.preg_quote(ltrim(trim($title),'#'),'~').'$~iuD';
    $matches = array_filter($rooms,static fn($room)=>isset($room['title'])
        && preg_match($pattern,ltrim($room['title'],'#')));
    $active = array_filter($matches,static fn($room)=>jircRoomActive($room,$now));
    if (!$active) fail($matches ? 410 : 404);
    $persistent = array_filter($active,static fn($room)=>!empty($room['persistent']));
    $selected = $persistent ?: $active;
    if (count($selected) !== 1) fail(409);
    return array_key_first($selected);
}

function jircKillChannel(PDO $db,array &$rooms,array $body,int $now): array {
    if (!jircSignedIn()) fail(403);
    if (($body['confirm'] ?? false) !== true) fail(400);
    $id = $body['id'] ?? null;
    if ($id === null) {
        $chan = $body['chan'] ?? null;
        if (!is_string($chan) || !str_starts_with($chan,'#')) fail(400);
        $id = jircFindChannel($rooms,$chan,$now);
    }
    if (!is_string($id) || !isset($rooms[$id])) fail(404);
    $room = &$rooms[$id];
    if (!jircRoomActive($room,$now)) fail(410);
    foreach ($room['events'] as $event) historyMessage($db,$id,$event,$room['members']);
    $room['closed'] = $now;
    $room['members'] = $room['live'] = $room['requests'] = $room['grants'] = [];
    $room['operator'] = null;
    jircNotice($room,'killchan','@'.jircOperatorNick(jircClient()),'',$now);
    return ['closed'=>$room['title'] ?? 'Stanza AppArecchio'];
}

function jircRouteText(PDO $db,array &$rooms,array $body,int $now,bool $official,?string $sourceRoom=null,?string $self=null): array {
    if ($official && !jircSignedIn()) fail(403);
    $args = $body['args'] ?? null;
    $nonce = $body['nonce'] ?? null;
    if (!is_string($args) || !is_string($nonce) || !preg_match('/^[a-f0-9-]{36}$/D',$nonce)) fail(400);
    if (preg_match('/^"([#@+][^"]+)"[\t ]+([\s\S]+)$/uD',$args,$parts)) {
        [, $target, $text] = $parts;
    } else {
        if (!preg_match('/^([#@+]\S+)[\t ]+([\s\S]+)$/uD',$args,$parts)) fail(400);
        [, $target, $text] = $parts;
        $labels = [];
        foreach ($rooms as $room) {
            if (!jircRoomActive($room,$now)) continue;
            if ($target[0] === '#') {
                if (isset($room['title'])) $labels[] = jircChannelTitle($room['title']);
            } else {
                foreach ($room['members'] as $person) {
                    $labels[] = $target[0].ltrim(jircDisplayName($person),'@+');
                }
            }
        }
        foreach ($labels as $label) {
            if (strlen($label) <= strlen($target)) continue;
            if (preg_match('~^'.preg_quote($label,'~').'[\t ]+([\s\S]+)$~iuD',$args,$match)) {
                $target = $label;
                $text = $match[1];
            }
        }
    }
    $text = valueOf('text',$text);
    if (!$official && str_contains($text,'☼')) fail(422);
    $routes = [];
    $origin = $sourceRoom === null ? [] : $rooms[$sourceRoom]['members'][$self];
    $candidates = $target[0] === '#' ? [jircFindChannel($rooms,$target,$now)]
        : array_keys(($sourceRoom === null ? [] : [$sourceRoom=>$rooms[$sourceRoom]]) + $rooms);
    foreach ($candidates as $id) {
        if (!jircRoomActive($rooms[$id],$now)) continue;
        $people = $rooms[$id]['members'];
        $sender = $official ? 'server' : ($id === $sourceRoom ? $self : null);
        if (!$official && $sender === null) {
            foreach ($people as $memberId=>$person) {
                if (!empty($origin['browser']) && ($person['browser'] ?? null) === $origin['browser']
                    && (($origin['role'] ?? '') === 'admin' ? ($person['role'] ?? '') === 'admin'
                        : (isset($origin['account']) && ($person['account'] ?? null) === $origin['account']))) {
                    $sender = $memberId;
                    break;
                }
            }
        }
        if ($sender === null) continue;
        if (!$official && jircMuted($rooms[$id],$sender)) {
            if ($target[0] === '#') fail(423);
            continue;
        }
        if ($target[0] === '#') {
            $routes[] = [$id,$sender,'all'];
            break;
        }
        foreach ($people as $memberId=>$person) {
            if ($memberId === $sender || !jircPresent($person,$now)) continue;
            if (strcasecmp(ltrim(jircDisplayName($person),'@+'),ltrim($target,'@+')) === 0) {
                $device = !empty($person['browser']) ? 'browser:'.$person['browser'] : 'member:'.$memberId;
                $routes[$device] ??= [$id,$sender,$memberId];
            }
        }
    }
    if (!$routes) fail($target[0] === '#' ? 403 : 404);
    foreach ($routes as [$id,$sender,$recipient]) {
        $room = &$rooms[$id];
        foreach ($room['events'] as $event) {
            if ($event['from'] === $sender && $event['nonce'] === $nonce) continue 2;
        }
        $eventId = $room['next'] = max($now*1000,$room['next']+1);
        $audience = $recipient === 'all' ? array_values(array_diff(array_keys($room['members']),[$sender])) : [$recipient];
        $room['events'][] = ['id'=>$eventId,'kind'=>'text','nonce'=>$nonce,'time'=>$now,
            'from'=>$sender,'to'=>$recipient,'people'=>$audience,'seen'=>[],'played'=>[],
            'senderName'=>$official ? 'Server' : jircDisplayName($room['members'][$sender]),
            'value'=>$official ? '☼ Server says: "'.$text.'" ☼' : $text];
        if ($official) $room['events'][array_key_last($room['events'])]['format'] = 'server';
        historyMessage($db,$id,$room['events'][array_key_last($room['events'])],$room['members']);
        unset($room);
    }
    return ['sent'=>true];
}
