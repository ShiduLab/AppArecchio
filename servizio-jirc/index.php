<?php
declare(strict_types=1);

require __DIR__ . '/jirc.php';
require __DIR__ . '/jirc-auth.php';
require __DIR__ . '/jirc-history.php';
require __DIR__ . '/jirc-command.php';
require __DIR__ . '/jirc-blacklist.php';

const GUARD = "<?php http_response_code(404); exit; ?>\n";
const MAX_BYTES = 2600000;
const LIVE_MS = 12000;
const PRESENCE_MS = 30000;
const DAY_MS = 86400000;

function respond(int $status, array $data): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function fail(int $status): never {
    throw new RuntimeException('Richiesta non disponibile', $status);
}

function token(): string { return bin2hex(random_bytes(24)); }
function digest(string $value): string { return hash('sha256', $value); }
function validToken(mixed $value): bool {
    return is_string($value) && preg_match('/^[a-f0-9]{48}$/D', $value) === 1;
}

function authToken(): string {
    $value = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    return preg_match('/^Bearer ([a-f0-9]{48})$/D', $value, $found) === 1 ? $found[1] : '';
}

function member(array &$room, mixed $raw, int $now, bool $admin = false): array {
    $name = is_string($raw) ? trim($raw) : '';
    if (!$admin && jircReservedOperatorNick(ltrim($name, '@+'))) fail(400);
    $online = array_filter($room['members'], static fn($person)=>jircPresent($person,$now));
    if ($name === '' || strlen($name) > 200 || count($online) >= 12 || count($room['members']) >= 120) fail(400);
    $key = token();
    $id = token();
    $room['members'][$id] = ['name' => $name, 'secret' => digest($key), 'lastSeen' => $now, 'joined'=>$now, 'client'=>jircClient()];
    return ['key' => $key, 'id' => $id];
}

function identity(array $rooms): array {
    $key = authToken();
    if (!validToken($key)) fail(403);
    $hash = digest($key);
    foreach ($rooms as $roomId => $room) {
        foreach ($room['members'] as $id => $person) {
            if (!hash_equals($person['secret'],$hash) && !hash_equals($person['webSecret'] ?? '',$hash)) continue;
            if (($person['role'] ?? '') === 'admin' && !jircSignedIn()) fail(403);
            return [$roomId,$id];
        }
    }
    fail(403);
}

function valueOf(string $kind, mixed $value): mixed {
    if (in_array($kind, ['voice-request', 'voice-accept', 'voice-stop'], true) && $value === true) return true;
    if ($kind === 'text' && is_string($value) && trim($value) !== '' && strlen($value) <= 8000) return $value;
    if ($kind === 'position' && is_array($value)) {
        $lat = $value['lat'] ?? null;
        $lon = $value['lon'] ?? null;
        if (is_numeric($lat) && is_numeric($lon) && is_finite((float)$lat) && is_finite((float)$lon)
                && abs((float)$lat) <= 90 && abs((float)$lon) <= 180) return ['lat'=>(float)$lat, 'lon'=>(float)$lon];
    }
    $limit = match($kind) { 'audio' => 1920000, 'voice' => 64000, default => 0 };
    if ($limit && is_string($value) && strlen($value) <= $limit && strlen($value) % 4 === 0) {
        $decoded = base64_decode($value, true);
        if ($decoded !== false && strlen($decoded) > 0 && strlen($decoded) % 2 === 0) return $value;
    }
    fail(400);
}

function apply(PDO $db, array &$rooms, string $action, array $body, int $now): array {
    if ($action === 'jirc-blacklist') return ['ips'=>jircReadSiteRules(jircSiteRules())[2]];
    if ($action === 'jirc-blacklist-edit') {
        $ip = $body['ip'] ?? null;
        $blocked = $body['blocked'] ?? null;
        if (!is_string($ip) || !is_bool($blocked)) fail(400);
        $ips = jircEditSiteBan($ip,$blocked);
        if (!$blocked) {
            historyQuery($db,'DELETE FROM jirc_login_failures WHERE ip=?',[digest(inet_ntop(inet_pton($ip)))]);
        }
        return ['ips'=>$ips];
    }
    if ($action === 'jirc-support-inbox') {
        return ['requests'=>$db->query('SELECT id,channel,nick,reason,created,claimed FROM jirc_support
            WHERE closed IS NULL ORDER BY claimed IS NOT NULL, id DESC')->fetchAll(PDO::FETCH_ASSOC)];
    }
    if ($action === 'jirc-support-close') {
        $id = $body['id'] ?? null;
        if (!is_int($id) || $id < 1) fail(400);
        return historyCloseSupport($db,$id,$now);
    }
    if ($action === 'jirc-support-claim') {
        $id = $body['id'] ?? null;
        if (!is_int($id) || $id < 1) fail(400);
        $row = historyQuery($db,'SELECT claimed FROM jirc_support WHERE id=? AND closed IS NULL',[$id])->fetch(PDO::FETCH_ASSOC);
        if ($row === false) fail(404);
        historyQuery($db,'UPDATE jirc_support SET claimed=? WHERE id=? AND claimed IS NULL',[$now,$id]);
        return ['claimed'=>$row['claimed'] ?? $now];
    }
    if ($action === 'jirc-join-channel') {
        $operator = jircSignedIn();
        if (!$operator && jircGloballyBanned($db,jircIp())) fail(451);
        $name = $body['chan'] ?? null;
        if (!is_string($name) || !preg_match('/^#?[^#\p{C}@]{1,49}$/uD',trim($name))) fail(400);
        $result = jircNew($rooms,['title'=>$name],$now,$operator);
        if ($result['state'] === 'created' && ($body['public'] ?? false) === true) {
            $rooms[digest($result['invite'])]['public'] = true;
        }
        return $result;
    }
    if ($action === 'jirc-chans') {
        $channels = [];
        foreach ($rooms as $room) {
            if (!isset($room['title']) || !$room['members']) continue;
            $channels[] = ['name'=>'#' . ltrim($room['title'],'#'),
                'topic'=>$room['topic'] ?? '', 'users'=>count(jircUniqueMembers($room['members']))];
        }
        usort($channels,static fn($a,$b)=>strnatcasecmp($a['name'],$b['name']));
        return ['chans'=>array_values(array_unique(array_column($channels,'name'))),'details'=>$channels];
    }
    if (in_array($action,['jirc-create','room','join','jirc-resume'],true) && jircGloballyBanned($db,jircIp())) fail(451);
    if ($action === 'jirc-create') return jircNew($rooms,$body,$now);
    if ($action === 'jirc-list') return ['rooms'=>jircList($rooms,$now)];
    if ($action === 'jirc-killchan') return jircKillChannel($db,$rooms,$body,$now);
    if ($action === 'jirc-srv') return jircRouteText($db,$rooms,$body,$now,true);
    if ($action === 'jirc-admin-join') {
        $id = $body['id'] ?? '';
        if (!is_string($id) || !isset($rooms[$id])) fail(404);
        if (!jircRoomActive($rooms[$id],$now)) fail(410);
        $room = &$rooms[$id];
        $before = $room['members'];
        $result = jircJoin($room,$body,$now,true);
        $room['persistent'] = true;
        $member = $result['id'];
        $room['members'][$member]['client'] = jircClient();
        if (!isset($before[$member]) || !jircPresent($before[$member],$now)) {
            jircNotice($room,'join',jircDisplayName($room['members'][$member]),'',$now,'',jircIp());
        }
        return $result;
    }
    if ($action === 'room') {
        if (count(array_filter($rooms,static fn($room)=>!isset($room['closed']))) >= 80) fail(429);
        $invite = token();
        $room = ['expires'=>$now + 30*DAY_MS, 'members'=>[], 'events'=>[], 'live'=>[], 'requests'=>[], 'grants'=>[], 'next'=>0];
        $person = member($room, $body['name'] ?? null, $now);
        $address = jircIp();
        $room['members'][$person['id']] += ['browser'=>jircBrowser(true),'ip'=>digest($address),'address'=>$address];
        jircNotice($room,'join',jircDisplayName($room['members'][$person['id']]),'',$now,'',$address);
        $rooms[digest($invite)] = $room;
        return $person + ['invite'=>$invite];
    }
    if ($action === 'join' || $action === 'jirc-resume') {
        $invite = $body['invite'] ?? null;
        if (!validToken($invite) || !isset($rooms[digest($invite)])) fail(403);
        $joined = &$rooms[digest($invite)];
        if (!jircRoomActive($joined,$now)) fail(410);
        if ($action === 'jirc-resume') return jircResume($joined,$now);
        if (isset($joined['title']) || isset($joined['bannedIp'])) {
            $before = $joined['members'];
            $account = jircAccount($db,$rooms,$body,$now);
            if ($account === null) return ['invalidCredentials'=>true];
            $result = jircJoin($joined,$body,$now,false,$account);
            $person = &$joined['members'][$result['id']];
            $person['client'] = jircClient();
            if (!isset($before[$result['id']]) || !jircPresent($before[$result['id']],$now)) {
                jircNotice($joined,'join',jircDisplayName($person),'',$now,'',jircIp());
            }
            unset($person);
            unset($joined['resumeBlocked'][$joined['members'][$result['id']]['browser']]);
            return $result;
        }
        $result = member($joined,$body['name'] ?? null,$now);
        $address = jircIp();
        $joined['members'][$result['id']] += ['browser'=>jircBrowser(true),'ip'=>digest($address),'address'=>$address];
        unset($joined['resumeBlocked'][$joined['members'][$result['id']]['browser']]);
        jircNotice($joined,'join',jircDisplayName($joined['members'][$result['id']]),'',$now,'',$address);
        return $result;
    }
    [$roomId, $self] = identity($rooms);
    $room = &$rooms[$roomId];
    if (($room['members'][$self]['role'] ?? '') !== 'admin') {
        $address = jircIp();
        if (isset($room['bannedIp'][digest($address)]) || jircGloballyBanned($db,$address)) fail(451);
    }
    if ($action === 'jirc-msg') return jircRouteText($db,$rooms,$body,$now,false,$roomId,$self);
    if ($action === 'jirc-command') {
        $line = $body['line'] ?? null;
        if (is_string($line) && str_contains($line,'☼') && !jircSignedIn()) fail(422);
        return jircCommand($db,$rooms,$roomId,$self,$line,$now);
    }
    if ($action === 'jirc-room-history') {
        $before = $body['before'] ?? PHP_INT_MAX;
        if (!is_int($before) || $before < 1) fail(400);
        $rows = historyQuery($db,'SELECT id,stamp AS time,sender AS senderName,message AS value,format
            FROM archive_messages WHERE room=? AND private=0 AND stamp>=? AND id<? ORDER BY id DESC LIMIT 101',
            [$roomId,jircDayStart($now),$before])->fetchAll(PDO::FETCH_ASSOC);
        $more = count($rows) > 100;
        return ['messages'=>array_reverse(array_slice($rows,0,100)),'more'=>$more];
    }
    if ($action === 'jirc-support-status') {
        return ['open'=>historyOpenSupport($db,$room['members'][$self],$roomId,$self)];
    }
    if ($action === 'jirc-support-close-query') {
        if (($room['members'][$self]['role'] ?? '') !== 'admin') fail(403);
        $target = $body['target'] ?? null;
        if (!is_string($target) || $target === $self || !isset($room['members'][$target])) fail(404);
        $ticket = historyOpenSupport($db,$room['members'][$target],$roomId,$target);
        $requested = $body['id'] ?? null;
        if ($ticket === null || ($requested !== null && $ticket !== $requested)) fail(404);
        return historyCloseSupport($db,$ticket,$now);
    }
    if ($action === 'jirc-support-call') {
        $reason = $body['reason'] ?? null;
        $nonce = $body['nonce'] ?? null;
        if (!is_string($reason) || !is_string($nonce) || !preg_match('/^[a-f0-9-]{36}$/D',$nonce)) fail(400);
        $reason = trim($reason);
        if (str_contains($reason,'☼') && !jircSignedIn()) fail(422);
        if (!preg_match('/^[^\x00-\x08\x0B\x0C\x0E-\x1F\x7F]{1,1500}$/uD',$reason)) fail(400);
        $older = historyQuery($db,'SELECT id FROM jirc_support WHERE room=? AND requester=? AND nonce=?',[$roomId,$self,$nonce])->fetchColumn();
        if ($older !== false) return ['id'=>(int)$older];
        $person = $room['members'][$self];
        if (historyOpenSupport($db,$person,$roomId,$self) !== null) fail(409);
        historyQuery($db,'INSERT INTO jirc_support (room,requester,nonce,channel,nick,reason,created,owner) VALUES (?,?,?,?,?,?,?,?)',
            [$roomId,$self,$nonce,$room['title'] ?? 'Stanza AppArecchio',jircDisplayName($person),$reason,$now,supportOwner($person,$self)]);
        return ['id'=>(int)$db->lastInsertId()];
    }
    if ($action === 'jirc-whois') {
        if (($room['members'][$self]['role'] ?? '') !== 'admin' || !jircSignedIn()) fail(403);
        $target = $body['target'] ?? '';
        $person = is_string($target) ? ($room['members'][$target] ?? []) : [];
        if (!jircPresent($person,$now) || !isset($person['address'])) fail(404);
        return jircWho($person,$now);
    }
    if ($action === 'jirc-moderate') {
        $target = $body['target'] ?? null;
        $person = is_string($target) ? ($room['members'][$target] ?? null) : null;
        $result = jircModerate($room,$self,$body);
        if (!empty($result['changed']) && $person !== null) {
            jircNotice($room,$body['kind'],jircDisplayName($room['members'][$self]),$person['name'],$now);
        }
        return $result;
    }
    if ($action === 'jirc-leave') {
        $browser = $room['members'][$self]['browser'] ?? '';
        if ($browser !== '' && ($room['members'][$self]['role'] ?? '') !== 'admin') $room['resumeBlocked'][$browser] = true;
        jircEndPresence($room,$self,$now);
        return ['ok'=>true];
    }
    if ($now - ($room['members'][$self]['lastSeen'] ?? 0) >= 5000) {
        $address = jircIp();
        $room['members'][$self]['lastSeen'] = $now;
        $room['members'][$self]['address'] = $address;
        $room['members'][$self]['client'] = jircClient();
        $room['members'][$self]['ip'] = digest($address);
    }

    if ($action === 'send') {
        $kind = is_string($body['kind'] ?? null) ? $body['kind'] : '';
        if (in_array($kind,['text','audio','voice','voice-request','voice-accept'],true) && jircMuted($room,$self)) fail(423);
        $target = $body['to'] ?? null;
        $nonce = $body['nonce'] ?? null;
        if (!is_string($nonce) || preg_match('/^[a-f0-9-]{36}$/D', $nonce) !== 1 || !is_string($target)) fail(400);
        $value = valueOf($kind, $body['value'] ?? null);
        if ($kind === 'text' && str_contains($value,'☼')) fail(422);
        $format = $body['format'] ?? null;
        if ($format !== null && ($kind !== 'text' || !in_array($format,['bold','italic','underline','quote','strike'],true))) fail(400);
        $control = in_array($kind, ['voice-request','voice-accept','voice-stop'], true);
        $stream = ($control || $kind === 'voice') ? 'live' : 'events';
        foreach ($room[$stream] as $event) {
            if ($event['from'] === $self && $event['nonce'] === $nonce) return ['id'=>$event['id']];
        }

        if ($target === 'all') $audience = array_values(array_diff(array_keys($room['members']), [$self]));
        elseif ($target !== $self && isset($room['members'][$target])) $audience = [$target];
        else fail(400);
        if (!$audience && ($kind !== 'text' || $target !== 'all')) fail(409);
        if ($stream === 'events' && $kind !== 'text'
            && count(array_filter($room['events'],static fn($event)=>$event['kind'] !== 'text')) >= 80) fail(429);
        if ($stream === 'live' && count($room['live']) >= 180) fail(429);

        if ($control) {
            if (count($audience) !== 1) fail(400);
            $other = $audience[0];
            $direct = $self . ':' . $other;
            $reverse = $other . ':' . $self;
            $pair = strcmp($self, $other) < 0 ? $direct : $reverse;
            if ($kind === 'voice-request') $room['requests'][$direct] = $now + 30000;
            elseif ($kind === 'voice-accept') {
                if (($room['requests'][$reverse] ?? 0) < $now) fail(403);
                unset($room['requests'][$reverse]);
                $room['grants'][$pair] = $now + 3600000;
            } else unset($room['requests'][$direct], $room['requests'][$reverse], $room['grants'][$pair]);
        }
        if ($kind === 'voice') {
            $audience = array_values(array_filter($audience, static function(string $other) use ($room, $self, $now): bool {
                $pair = strcmp($self, $other) < 0 ? "$self:$other" : "$other:$self";
                return ($room['grants'][$pair] ?? 0) > $now;
            }));
            if (!$audience) fail(403);
            $recent = 0;
            foreach (array_reverse($room['live']) as $event) {
                if ($event['time'] < $now-1000) break;
                if ($event['from'] === $self && $event['kind'] === 'voice') $recent++;
            }
            if ($recent >= 8) fail(429);
        }
        $id = $room['next'] = max($now*1000, $room['next']+1);
        $room[$stream][] = ['id'=>$id,'nonce'=>$nonce,'kind'=>$kind,'value'=>$value,'from'=>$self,'to'=>$target,'people'=>$audience,
            'time'=>$now,'seen'=>[],'played'=>[]];
        if ($kind === 'text') {
            $index = array_key_last($room[$stream]);
            $room[$stream][$index]['senderName'] = jircDisplayName($room['members'][$self]);
            if ($format !== null) $room[$stream][$index]['format'] = $format;
        }
        return ['id'=>$id];
    }

    if ($action === 'receipt') {
        foreach ($room['events'] as &$event) {
            if ($event['id'] !== ($body['id'] ?? null) || !in_array($self, $event['people'], true)) continue;
            $field = !empty($body['played']) && $event['kind']==='audio' ? 'played' : 'seen';
            if (!in_array($self, $event[$field], true)) $event[$field][] = $self;
            return [];
        }
        fail(404);
    }

    if ($action === 'inbox') {
        $after = is_int($body['after'] ?? null) ? $body['after'] : 0;
        $includeSentText = ($body['includeSentText'] ?? false) === true;
        if ($includeSentText && ($room['members'][$self]['role'] ?? '') !== 'admin') {
            $browser = jircBrowser();
            if ($browser !== '' && $browser === ($room['members'][$self]['browser'] ?? null)) {
                $room['members'][$self]['web'] = true;
            }
        }
        $role = $room['members'][$self]['role'] ?? 'member';
        $readCommon = $role === 'admin';
        $joinedAt = $room['members'][$self]['joined'] ?? $room['members'][$self]['lastSeen'];
        $notices = $includeSentText ? ($room['service'] ?? []) : [];
        $dayStart = jircDayStart($now);
        $notices = array_filter($notices,static fn($event)=>$event['time'] >= $dayStart
            && ($role !== 'member' || $event['time'] >= $joinedAt));
        $events = array_filter(array_merge($room['events'], $room['live'], $notices), static fn($e)=>
            $e['id'] > $after && ($e['kind'] !== 'text' || $e['to'] !== 'all' || $e['time'] >= $dayStart)
            && ($e['kind'] === 'service' || in_array($self, $e['people'], true) ||
                ($includeSentText && $e['kind'] === 'text' && isset($e['to']) &&
                    ($e['from'] === $self || ($readCommon && $e['to'] === 'all')))));
        usort($events, static fn($a,$b)=>$a['id'] <=> $b['id']);
        $members = [];
        foreach ($room['members'] as $id => $person) {
            $role = $person['role'] ?? 'member';
            $name = $role === 'admin' ? jircOperatorNick($person['client'] ?? []) : $person['name'];
            $members[] = ['id'=>$id,'name'=>$name,'role'=>$role,'muted'=>jircMuted($room,$id),'online'=>jircPresent($person,$now)];
        }
        $counts = ['sent'=>0,'delivered'=>0,'played'=>0];
        foreach ($room['events'] as $event) {
            if ($event['from'] !== $self) continue;
            $counts['sent']++;
            if (!array_diff($event['people'], $event['seen'])) $counts['delivered']++;
            if ($event['kind'] === 'audio' && !array_diff($event['people'], $event['played'])) $counts['played']++;
        }
        $page = array_slice($events,0,4);
        foreach ($page as &$event) {
            unset($event['address']);
            if ($includeSentText && $event['kind'] === 'text' && !isset($event['senderName'])) {
                $sender = $room['members'][$event['from']] ?? null;
                $name = $sender === null
                    ? historyQuery($db,'SELECT sender FROM archive_messages WHERE room=? AND id=?',[$roomId,$event['id']])->fetchColumn()
                    : jircDisplayName($sender);
                if (is_string($name) && $name !== '') $event['senderName'] = $name;
            }
            $reason = match ($event['action'] ?? '') {
                'ping-timeout' => 'Server Ping timeout',
                'leave' => 'Disconnected',
                default => null,
            };
            if ($reason === null) continue;
            $date = new DateTimeImmutable('@' . intdiv($event['time'],1000));
            $event['serviceAction'] = $event['action'];
            // Older chat tabs render service notices as actor, action and target.
            $event['action'] = "ha lasciato la stanza: '$reason'";
            $event['target'] = $date->setTimezone(new DateTimeZone('Europe/Rome'))->format('H:i:s d/m/y');
        }
        unset($event);
        $result = ['self'=>$self,'invite'=>$room['invite'] ?? null,'members'=>$members,'events'=>$page,'counts'=>$counts,
            'topic'=>$room['topic'] ?? ''];
        if ($includeSentText && is_int($body['supportId'] ?? null)) {
            $request = historyQuery($db,'SELECT claimed,closed FROM jirc_support WHERE id=? AND
                (owner=? OR (owner IS NULL AND room=? AND requester=?))',
                [$body['supportId'],supportOwner($room['members'][$self],$self),$roomId,$self])->fetch(PDO::FETCH_ASSOC);
            if ($request !== false) {
                $result['supportClaimed'] = $request['claimed'] !== null;
                $result['supportClosed'] = $request['closed'] !== null;
            }
        }
        return $result;
    }
    fail(404);
}

$action = $_GET['action'] ?? '';
if (!is_string($action)) respond(400, ['error'=>'Richiesta non valida']);
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($action === 'status') respond(200, ['service'=>'apparecchio','internet'=>true,'translation'=>false]);
    if ($action === 'jirc-login') jircLoginPage();
    if ($action === 'jirc' || $action === 'jirc-operator') {
        $operator = $action === 'jirc-operator';
        if ($operator && !jircSignedIn()) jircLoginPage();
        require __DIR__ . ($operator ? '/jirc-lobby.php' : '/jirc-workspace.php');
        exit;
    }
    if (isset($_GET['Chan']) || isset($_GET['stanza']) || isset($_GET['operatore'])) {
        $chan = $_GET['Chan'] ?? null;
        $invite = $_GET['invito'] ?? $_GET['stanza'] ?? '';
        $resumeChan = is_string($chan) && $chan !== '' && $invite === '' && !isset($_GET['operatore']);
        $adminRoom = $_GET['operatore'] ?? null;
        $title = 'Stanza AppArecchio';
        $valid = false;
        if ($adminRoom !== null && (!is_string($adminRoom) || !preg_match('/^[a-f0-9]{64}$/D',$adminRoom) || !jircSignedIn())) {
            respond(403,['error'=>'Accesso riservato']);
        }
        if (validToken($invite) || $adminRoom !== null) {
            try {
                $rooms = historyStoredRooms();
            } catch (Throwable $error) {
                respond(503,['error'=>'Stanze temporaneamente non disponibili']);
            }
            $record = $rooms[$adminRoom ?? digest($invite)] ?? [];
            $valid = jircRoomActive($record,(int)floor(microtime(true)*1000));
            $title = $record['title'] ?? $title;
            if ($chan !== null && $chan !== ltrim($title, '#')) $valid = false;
            if ($valid && $adminRoom === null && isset($record['title']) && jircSignedIn()) {
                $adminRoom = digest($invite);
            }
        }
        if (!$valid) http_response_code(404);
        require __DIR__ . '/stanza-web.php';
        exit;
    }
    respond(404, ['error'=>'Pagina non disponibile']);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') respond(405, ['error'=>'Metodo non disponibile']);
if (!in_array($action, ['room','join','send','receipt','inbox','jirc-create','jirc-join-channel','jirc-chans','jirc-list','jirc-admin-join','jirc-moderate','jirc-whois','jirc-command','jirc-history','jirc-room-history','jirc-login','jirc-logout','jirc-resume','jirc-leave','jirc-support-call','jirc-support-status','jirc-support-close-query','jirc-support-inbox','jirc-support-claim','jirc-support-close','jirc-blacklist','jirc-blacklist-edit','jirc-service-feed','jirc-killchan','jirc-srv','jirc-msg'], true)) respond(404, ['error'=>'Servizio non disponibile']);

if (str_starts_with($action,'jirc-') && ($_SERVER['HTTP_X_JIRC'] ?? '') !== '1') respond(403,['error'=>'Accesso negato']);
if (in_array($action,['jirc-list','jirc-admin-join','jirc-history','jirc-support-inbox','jirc-support-claim','jirc-support-close','jirc-blacklist','jirc-blacklist-edit','jirc-service-feed'],true) && !jircSignedIn()) respond(403,['error'=>'Accesso riservato']);
try {
    $raw = file_get_contents('php://input', false, null, 0, MAX_BYTES+1);
    if ($raw === false || strlen($raw)>MAX_BYTES) fail(413);
    $data = json_decode($raw,true);
    if (!is_array($data)) fail(400);
    $directory = __DIR__ . '/.apparecchio';
    if (!is_dir($directory) && !@mkdir($directory, 0700) && !is_dir($directory)) fail(503);
    umask(0077);
    $lock = fopen($directory . '/rooms.lock.php','c+');
    if (!$lock || !flock($lock, LOCK_EX)) fail(503);
    try {
        $db = historyDb(true);
        historyInit($db);
        $db->beginTransaction();
        if ($action === 'jirc-login') {
            [$code,$result] = jircLoginWithBlacklist($db,$data,(int)floor(microtime(true)*1000));
            $db->commit();
            respond($code,$code === 200 ? $result : ['error'=>'Accesso negato']);
        }
        $seed = !$db->query('SELECT 1 FROM relay WHERE id=1')->fetchColumn();
        $before = historyStoredRooms($db);
        $rooms = $before;
        $now=(int)floor(microtime(true)*1000);
        $dayStart = jircDayStart($now);
        if ($seed) historySync($db,$before,$before,'',[],[],$now,true);
        foreach ($rooms as $id => &$room) {
            if (isset($room['closed'])) continue;
            if (!jircRoomActive($room,$now)) {unset($rooms[$id]);continue;}
            jircExpireMembers($room,$now);
            $room['events'] = array_values(array_filter($room['events'],static function($event) use ($db,$id,$room,$now,$dayStart) {
                if ($event['kind'] === 'text' && $event['to'] === 'all' && $event['time'] < $dayStart) {
                    historyMessage($db,$id,$event,$room['members']);
                    return false;
                }
                return $event['time'] > $now-7*DAY_MS;
            }));
            $room['live'] = array_values(array_filter($room['live'],static fn($e)=>$e['time'] > $now-LIVE_MS));
            $room['requests'] = array_filter($room['requests'], static fn($until)=>$until>$now);
            $room['grants'] = array_filter($room['grants'], static fn($until)=>$until>$now);
        }
        unset($room);
        if (!$db->query('SELECT 1 FROM archive_service LIMIT 1')->fetchColumn()) {
            historyStoreNotices($db,$before,[]);
        }
        if ($action === 'jirc-logout' && jircSignedIn()) jircEndBrowserOperatorPresence($rooms,jircBrowser(),$now);
        $result = match ($action) {
            'jirc-logout' => ['ok'=>true],
            'jirc-history' => historyOutput($db,$data,$now,$rooms),
            'jirc-service-feed' => historyServiceFeed($db,$data),
            default => apply($db,$rooms,$action,$data,$now),
        };
        historyStoreNotices($db,$rooms,$before);
        if ($seed || $rooms !== $before) {
            historySync($db,$before,$rooms,$action,$data,$result,$now,false);
            $encoded = json_encode($rooms,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
            if (strlen($encoded)>24*1024*1024) fail(429);
            historyQuery($db,'INSERT INTO relay VALUES (1,?) ON CONFLICT(id) DO UPDATE SET state=excluded.state',[$encoded]);
        }
        $db->commit();
        if ($action === 'jirc-logout') $result = jircLogout();
    } finally {flock($lock,LOCK_UN);fclose($lock);}
    if (($result['invalidCredentials'] ?? false) === true) respond(401,['error'=>'Credenziali non valide']);
    respond(200,$result);
} catch (Throwable $e) {
    $code=$e instanceof RuntimeException?(int)$e->getCode():0;
    respond($code>=400&&$code<600?$code:503,['error'=>'Richiesta non disponibile']);
}
