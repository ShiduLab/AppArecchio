<?php
declare(strict_types=1);

function historyDb(bool $write = false): ?PDO {
    $path = __DIR__ . '/.apparecchio/history.sqlite';
    if (!$write && !is_file($path)) return null;
    if (!class_exists(PDO::class) || !in_array('sqlite',PDO::getAvailableDrivers(),true)) fail(503);
    $db = new PDO('sqlite:' . $path,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec('PRAGMA busy_timeout = 5000');
    return $db;
}

function historyQuery(PDO $db,string $sql,array $values = []): PDOStatement {
    $query = $db->prepare($sql);
    $query->execute($values);
    return $query;
}

function historyInit(PDO $db): void {
    $db->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS relay (id INTEGER PRIMARY KEY, state TEXT NOT NULL);
CREATE TABLE IF NOT EXISTS jirc_login_failures (ip TEXT PRIMARY KEY, attempts INTEGER NOT NULL, updated INTEGER NOT NULL);
CREATE TABLE IF NOT EXISTS jirc_support (
    id INTEGER PRIMARY KEY, room TEXT NOT NULL, requester TEXT NOT NULL, nonce TEXT NOT NULL,
    channel TEXT NOT NULL, nick TEXT NOT NULL, reason TEXT NOT NULL, created INTEGER NOT NULL,
    claimed INTEGER, closed INTEGER, owner TEXT, UNIQUE(room,requester,nonce)
);
CREATE TABLE IF NOT EXISTS jirc_global_bans (ip TEXT PRIMARY KEY, created INTEGER NOT NULL);
CREATE TABLE IF NOT EXISTS archive_rooms (id TEXT PRIMARY KEY, title TEXT NOT NULL, opened INTEGER NOT NULL, touched INTEGER NOT NULL);
CREATE INDEX IF NOT EXISTS archive_rooms_order ON archive_rooms (opened DESC,id DESC);
CREATE TABLE IF NOT EXISTS archive_messages (
    room TEXT NOT NULL, id INTEGER NOT NULL, stamp INTEGER NOT NULL, sender TEXT NOT NULL,
    recipient TEXT NOT NULL, private INTEGER NOT NULL, message TEXT NOT NULL, format TEXT, PRIMARY KEY (room,id)
);
CREATE INDEX IF NOT EXISTS archive_messages_day ON archive_messages (room,stamp);
CREATE TABLE IF NOT EXISTS archive_sessions (
    id INTEGER PRIMARY KEY, room TEXT NOT NULL, member TEXT NOT NULL, name TEXT NOT NULL, role TEXT NOT NULL,
    started INTEGER, observed INTEGER NOT NULL, last_seen INTEGER NOT NULL, ended INTEGER,
    UNIQUE (room,member,observed)
);
CREATE INDEX IF NOT EXISTS archive_session_room ON archive_sessions (room,id DESC);
CREATE TABLE IF NOT EXISTS archive_addresses (
    session INTEGER NOT NULL, ip TEXT NOT NULL, first_seen INTEGER NOT NULL, last_seen INTEGER NOT NULL,
    PRIMARY KEY (session,ip)
);
CREATE TABLE IF NOT EXISTS jirc_account_attempts (
    address TEXT PRIMARY KEY, attempts INTEGER NOT NULL, expires INTEGER NOT NULL
);
CREATE TABLE IF NOT EXISTS jirc_accounts (
    id INTEGER PRIMARY KEY, nick TEXT NOT NULL COLLATE NOCASE UNIQUE, password_hash TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS archive_service (
    id INTEGER PRIMARY KEY, room TEXT NOT NULL, event INTEGER NOT NULL, notice TEXT NOT NULL,
    UNIQUE(room,event)
);
CREATE TABLE IF NOT EXISTS archive_moderation (
    id INTEGER PRIMARY KEY, room TEXT NOT NULL, stamp INTEGER NOT NULL, action TEXT NOT NULL, actor TEXT NOT NULL, target TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS archive_moderation_room ON archive_moderation (room,id DESC);
SQL);
    $messages = $db->query('PRAGMA table_info(archive_messages)')->fetchAll(PDO::FETCH_ASSOC);
    if (!in_array('format',array_column($messages,'name'),true)) $db->exec('ALTER TABLE archive_messages ADD COLUMN format TEXT');
    $columns = $db->query('PRAGMA table_info(jirc_support)')->fetchAll(PDO::FETCH_ASSOC);
    $names = array_column($columns,'name');
    if (!in_array('closed',$names,true)) $db->exec('ALTER TABLE jirc_support ADD COLUMN closed INTEGER');
    if (!in_array('owner',$names,true)) $db->exec('ALTER TABLE jirc_support ADD COLUMN owner TEXT');
    $db->exec('CREATE UNIQUE INDEX IF NOT EXISTS jirc_support_open_owner ON jirc_support(owner) WHERE closed IS NULL');
}

function supportOwner(array $person,string $id): string {
    return ($person['role'] ?? '') === 'admin' ? 'admin' : jircMuteKey($person,$id);
}

function historyOpenSupport(PDO $db,array $person,string $room,string $id): ?int {
    $row = historyQuery($db,"SELECT id FROM jirc_support WHERE closed IS NULL AND (owner=? OR
        (owner IS NULL AND ((room=? AND requester=?) OR (? AND ltrim(nick,'@+')=? COLLATE NOCASE))))
        ORDER BY id LIMIT 1",[supportOwner($person,$id),$room,$id,(int)isset($person['account']),$person['name']])->fetchColumn();
    return $row === false ? null : (int)$row;
}

function historyCloseSupport(PDO $db,int $id,int $now): array {
    $row = historyQuery($db,'SELECT closed FROM jirc_support WHERE id=?',[$id])->fetch(PDO::FETCH_ASSOC);
    if ($row === false) fail(404);
    historyQuery($db,'UPDATE jirc_support SET closed=? WHERE id=? AND closed IS NULL',[$now,$id]);
    return ['id'=>$id,'closed'=>$row['closed'] ?? $now];
}

function historyStoredRooms(?PDO $db = null): array {
    $db ??= historyDb();
    if ($db !== null) {
        $exists = $db->query("SELECT 1 FROM sqlite_master WHERE name='relay' AND type='table'")->fetchColumn();
        if ($exists) {
            $state = $db->query('SELECT state FROM relay WHERE id=1')->fetchColumn();
            if (is_string($state)) return json_decode($state,true,512,JSON_THROW_ON_ERROR);
        }
    }
    $file = __DIR__ . '/.apparecchio/rooms.php';
    $raw = is_file($file) ? file_get_contents($file) : null;
    if ($raw === null) return [];
    if (!is_string($raw) || !str_starts_with($raw,GUARD)) fail(503);
    return json_decode(substr($raw,strlen(GUARD)),true,512,JSON_THROW_ON_ERROR);
}

function historyMessage(PDO $db,string $room,array $event,array $members): void {
    if ($event['kind'] !== 'text') return;
    $to = $event['to'] ?? null;
    $sender = $event['senderName'] ?? '';
    if (($event['format'] ?? null) === 'server' && $event['from'] === 'server') {
        $sender = 'Server';
    } elseif (!in_array($sender,['@jircOp-in','@jircOp-out'],true)) {
        $sender = $members[$event['from']]['name'] ?? 'Nickname non disponibile';
    }
    historyQuery($db,'INSERT OR IGNORE INTO archive_messages (room,id,stamp,sender,recipient,private,message,format) VALUES (?,?,?,?,?,?,?,?)',[
        $room,$event['id'],$event['time'],
        $sender,
        $to === 'all' ? 'Chat comune' : ($members[$to]['name'] ?? 'Destinatario non disponibile'),
        $to === 'all' ? 0 : 1,$event['value'],$event['format'] ?? null
    ]);
}

function historySync(PDO $db,array $before,array $rooms,string $action,array $body,array $result,int $now,bool $seed): void {
    foreach ($rooms + $before as $id => $room) {
        $old = $before[$id] ?? [];
        $current = $rooms[$id] ?? [];
        if (!$seed && $old === $current) continue;
        $opened = $room['expires'] - 30*DAY_MS;
        $existing = $db->prepare('INSERT OR IGNORE INTO archive_rooms VALUES (?,?,?,?)');
        $existing->execute([$id,$room['title'] ?? 'Stanza AppArecchio',$opened,$opened]);
        if ($seed || ($action === 'send' && isset($result['id']))) {
            foreach ($room['events'] as $event) {
                if ($seed || $event['id'] === $result['id']) historyMessage($db,$id,$event,$room['members'] + ($old['members'] ?? []));
            }
        }
        if ($action === 'jirc-moderate' && !empty($result['changed']) && isset($old['members'][$body['target']]) && isset($rooms[$id])) {
            [, $actor] = identity($before);
            historyQuery($db,'INSERT INTO archive_moderation (room,stamp,action,actor,target) VALUES (?,?,?,?,?)',[
                $id,$now,$body['kind'],$old['members'][$actor]['name'],$old['members'][$body['target']]['name']
            ]);
        }
        $last = $opened;
        foreach (($current['members'] ?? []) + ($old['members'] ?? []) as $member => $person) {
            $prior = $old['members'][$member] ?? null;
            $seen = $person['lastSeen'] ?? 0;
            $last = max($last,$seen);
            if (!$seed && $person === $prior && isset($current['members'][$member])) continue;
            $session = historyQuery($db,'SELECT id,last_seen FROM archive_sessions WHERE room=? AND member=? AND ended IS NULL ORDER BY id DESC LIMIT 1',[$id,$member])->fetch(PDO::FETCH_ASSOC);
            if ($session && empty($prior['web']) && $seen - (int)$session['last_seen'] > PRESENCE_MS) {
                historyQuery($db,'UPDATE archive_sessions SET ended=last_seen WHERE id=?',[$session['id']]);
                $session = false;
            }
            if (!$session) {
                historyQuery($db,'INSERT INTO archive_sessions (room,member,name,role,started,observed,last_seen) VALUES (?,?,?,?,?,?,?)',[
                    $id,$member,$person['name'],$person['role'] ?? 'member',
                    (!$prior || ($prior['lastSeen'] ?? 0) < $seen-PRESENCE_MS) && $seen > 0 ? $seen : null,
                    $seen ?: $now,$seen
                ]);
                $session = ['id'=>$db->lastInsertId()];
            } else {
                historyQuery($db,'UPDATE archive_sessions SET last_seen=?,role=? WHERE id=?',[$seen,$person['role'] ?? 'member',$session['id']]);
            }
            if (!empty($person['address']) && $seen > 0) {
                historyQuery($db,'INSERT INTO archive_addresses VALUES (?,?,?,?) ON CONFLICT(session,ip) DO UPDATE SET last_seen=excluded.last_seen',
                    [$session['id'],$person['address'],$seen,$seen]);
            }
            if (!isset($current['members'][$member])) {
                $ended = in_array($action,['jirc-command','jirc-moderate','jirc-leave'],true) ? $now : $seen;
                historyQuery($db,'UPDATE archive_sessions SET ended=? WHERE id=?',[$ended,$session['id']]);
            }
        }
        if ($seed) foreach ($room['events'] as $event) $last=max($last,$event['time']);
        historyQuery($db,'UPDATE archive_rooms SET touched=max(touched,?) WHERE id=?',[$last,$id]);
    }
}

function historyStoreNotices(PDO $db,array $rooms,array $before): void {
    $notices = [];
    foreach ($rooms as $id => $room) {
        $prior = $before[$id]['service'] ?? [];
        $last = $prior ? $prior[array_key_last($prior)]['id'] : 0;
        foreach ($room['service'] ?? [] as $event) {
            if ($event['id'] > $last && ($event['to'] ?? '') === 'all') $notices[] = [$id,$event];
        }
    }
    usort($notices,static fn($a,$b)=>$a[1]['id'] <=> $b[1]['id']);
    foreach ($notices as [$id,$event]) {
        $notice = array_intersect_key($event,array_flip(['action','actor','target','room','time','reason','address']));
        historyQuery($db,'INSERT OR IGNORE INTO archive_service (room,event,notice) VALUES (?,?,?)',
            [$id,$event['id'],json_encode($notice,JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]);
    }
}

function historyServiceFeed(PDO $db,array $data): array {
    $after = $data['after'] ?? null;
    $before = $data['before'] ?? null;
    if ($after !== null && (!is_int($after) || $after < 0)) fail(400);
    if ($before !== null && ($after !== null || !is_int($before) || $before < 1)) fail(400);
    $rows = $after === null
        ? array_reverse(array_slice(historyQuery($db,'SELECT id,notice FROM archive_service WHERE id<? ORDER BY id DESC LIMIT 101',
            [$before ?? PHP_INT_MAX])->fetchAll(PDO::FETCH_ASSOC),0,100))
        : historyQuery($db,'SELECT id,notice FROM archive_service WHERE id>? ORDER BY id LIMIT 100',[$after])->fetchAll(PDO::FETCH_ASSOC);
    $oldest = $rows ? (int)$rows[0]['id'] : null;
    return [
        'older'=>$after === null && $oldest !== null &&
            historyQuery($db,'SELECT 1 FROM archive_service WHERE id<? LIMIT 1',[$oldest])->fetchColumn() ? $oldest : null,
        'cursor'=>$rows ? (int)$rows[array_key_last($rows)]['id'] : ($after ?? 0),
        'notices'=>array_map(static fn($row)=>json_decode($row['notice'],true,512,JSON_THROW_ON_ERROR),$rows),
        'more'=>$after !== null && count($rows) === 100,
    ];
}

function jircRomeDate(int $stamp): DateTimeImmutable {
    return (new DateTimeImmutable('@'.intdiv($stamp,1000)))->setTimezone(new DateTimeZone('Europe/Rome'));
}

function jircDayStart(int $stamp): int {
    return jircRomeDate($stamp)->setTime(0,0)->getTimestamp()*1000;
}

function historyOutput(PDO $db,array $body,int $now,?array $liveRooms = null): array {
    $id = $body['id'] ?? null;
    $offset = max(0,min(100000000,(int)($body['offset'] ?? 0)));
    $scan = 51;
    if ($id === null) {
        $rows = $db->query("SELECT r.id,r.title,r.opened,r.touched,
            (SELECT count(*) FROM archive_messages m WHERE m.room=r.id) AS messages,
            (SELECT count(DISTINCT s.member) FROM archive_sessions s WHERE s.room=r.id) AS participants
            FROM archive_rooms r ORDER BY opened DESC,id DESC LIMIT $scan OFFSET $offset")->fetchAll(PDO::FETCH_ASSOC);
        return ['rows'=>array_slice($rows,0,50),'more'=>count($rows)>50];
    }
    if (!is_string($id) || !preg_match('/^[0-9a-f]{64}$/D',$id)) fail(400);
    $room = historyQuery($db,'SELECT * FROM archive_rooms WHERE id=?',[$id])->fetch(PDO::FETCH_ASSOC);
    if (!$room) fail(404);
    $view = $body['view'] ?? 'messages';
    if ($view === 'days') {
        $before = $body['before'] ?? jircDayStart($now);
        if (!is_int($before) || $before < 1) fail(400);
        $rows = [];
        for ($i=0; $i<$scan; $i++) {
            $stamp = historyQuery($db,'SELECT MAX(stamp) FROM archive_messages WHERE room=? AND stamp<?',[$id,$before])->fetchColumn();
            if ($stamp === null || $stamp === false) break;
            $day = jircRomeDate((int)$stamp);
            $before = jircDayStart((int)$stamp);
            $rows[] = ['day'=>$day->format('Y-m-d'),'start'=>$before];
        }
    } elseif ($view === 'messages' && isset($body['day'])) {
        $day = is_string($body['day']) ? DateTimeImmutable::createFromFormat('!Y-m-d',$body['day'],new DateTimeZone('Europe/Rome')) : false;
        if (!$day || $day->format('Y-m-d') !== $body['day']) fail(400);
        $rows = historyQuery($db,"SELECT stamp,sender,recipient,private,message FROM archive_messages
            WHERE room=? AND stamp>=? AND stamp<? ORDER BY id LIMIT $scan OFFSET $offset",
            [$id,$day->getTimestamp()*1000,$day->modify('+1 day')->getTimestamp()*1000])->fetchAll(PDO::FETCH_ASSOC);
    } elseif ($view === 'messages') {
        $rows = historyQuery($db,"SELECT stamp,sender,recipient,private,message FROM archive_messages WHERE room=? ORDER BY id LIMIT $scan OFFSET $offset",[$id])->fetchAll(PDO::FETCH_ASSOC);
    } elseif ($view === 'sessions') {
        $liveRooms ??= historyStoredRooms($db);
        $rows = historyQuery($db,"SELECT name,role,started,last_seen,ended,id,member FROM archive_sessions WHERE room=? ORDER BY id DESC LIMIT $scan OFFSET $offset",[$id])->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) {
            $row['addresses'] = historyQuery($db,'SELECT ip,first_seen,last_seen FROM archive_addresses WHERE session=? ORDER BY first_seen',[$row['id']])->fetchAll(PDO::FETCH_ASSOC);
            $person = $liveRooms[$id]['members'][$row['member']] ?? null;
            $row['online'] = $row['ended'] === null && $person !== null && jircPresent($person,$now);
            unset($row['member']);
        }
        unset($row);
    } elseif ($view === 'moderation') {
        $rows = historyQuery($db,"SELECT stamp,action,actor,target FROM archive_moderation WHERE room=? ORDER BY id DESC LIMIT $scan OFFSET $offset",[$id])->fetchAll(PDO::FETCH_ASSOC);
    } else fail(400);
    return ['room'=>$room,'rows'=>array_slice($rows,0,50),'more'=>count($rows)>50];
}
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    require __DIR__ . '/jirc-auth.php';
    header('Cache-Control: no-store');
    if (!jircSignedIn()) {http_response_code(404);exit;}
    header('Content-Type: application/json; charset=utf-8');
    $ready = class_exists(PDO::class) && in_array('sqlite',PDO::getAvailableDrivers(),true)
        && is_writable(__DIR__ . '/.apparecchio');
    echo json_encode(['ready'=>$ready]);
}
