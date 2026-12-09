<?php
declare(strict_types=1);

function jircGloballyBanned(PDO $db, string $address): bool {
    return historyQuery($db,'SELECT 1 FROM jirc_global_bans WHERE ip=?',[digest($address)])->fetchColumn() !== false;
}

function jircCommand(PDO $db, array &$rooms, string $roomId, string $self, mixed $raw, int $now): array {
    if (!is_string($raw) || strlen($raw) > 1024) fail(400);
    $room = &$rooms[$roomId];
    $actor = $room['members'][$self];
    if (preg_match('~^/topic(?:[ \t]+(.+))?$~iD',trim($raw),$topic)) {
        if (!isset($topic[1])) return ['topic'=>$room['topic'] ?? ''];
        if (!in_array($actor['role'] ?? '', ['operator','admin'],true)) fail(403);
        if (!preg_match('/^[^\p{C}]{1,250}$/uD',$topic[1])) fail(400);
        $room['topic'] = $topic[1];
        jircNotice($room,'topic',jircDisplayName($actor),$topic[1],$now);
        return ['topic'=>$room['topic']];
    }
    if (!preg_match('~^/(kick|ban|kb|op|whois|mute|unmute|permban)[ \t]+([+@]?)([^\r\n]+)$~iD',trim($raw),$match)) fail(400);
    $kind = strtolower($match[1]);
    if ($kind === 'kb') $kind = 'ban';
    $adminOnly = $kind === 'whois' || $kind === 'permban';
    if ($adminOnly ? (($actor['role'] ?? '') !== 'admin' || !jircSignedIn())
                   : !in_array($actor['role'] ?? '', ['operator','admin'],true)) fail(403);

    $target = null;
    $length = -1;
    $reason = '';
    foreach ($room['members'] as $id=>$person) {
        if (!jircPresent($person,$now)) continue;
        $nick = jircDisplayName($person);
        if ($match[2] !== '' && $match[2] !== $nick[0]) continue;
        $name = substr($nick,1);
        if ($name === '') continue;
        $suffix = '(?:[ \t]+(.+))?';
        if (strlen($name) <= $length
            || !preg_match('~^'.preg_quote($name,'~').$suffix.'$~iuD',trim($match[3]),$found)) continue;
        $target = $id;
        $length = strlen($name);
        $reason = trim($found[1] ?? '');
    }
    if ($target === null) fail(404);
    $person = $room['members'][$target];
    if (!preg_match('/^[^\p{C}]{0,300}$/uD',$reason)) fail(400);
    if ($kind === 'whois') {
        if (!isset($person['address'])) fail(404);
        return ['whois'=>jircWho($person,$now)];
    }
    if (($target === $self || ($person['role'] ?? '') === 'admin')
        && !(($actor['role'] ?? '') === 'admin' && $kind === 'kick')) fail(403);

    if ($kind === 'permban') {
        if (empty($person['ip'])) fail(409);
        historyQuery($db,'INSERT OR IGNORE INTO jirc_global_bans (ip,created) VALUES (?,?)',[$person['ip'],$now]);
        foreach ($rooms as &$activeRoom) {
            foreach ($activeRoom['members'] as $id=>$candidate) {
                if (($candidate['ip'] ?? null) !== $person['ip'] || ($candidate['role'] ?? '') === 'admin') continue;
                jircRemoveMember($activeRoom,$id);
            }
        }
        unset($activeRoom);
        if (isset($room['members'][$target])) jircRemoveMember($room,$target);
    } else {
        $result = jircModerate($room,$self,['kind'=>$kind,'target'=>$target]);
        if (empty($result['changed'])) return ['ok'=>true];
    }
    $actorName = jircDisplayName($actor);
    $targetName = jircDisplayName($person);
    jircNotice($room,$kind,$actorName,$targetName,$now,$reason);
    historyQuery($db,'INSERT INTO archive_moderation (room,stamp,action,actor,target) VALUES (?,?,?,?,?)',
        [$roomId,$now,$kind,$actorName,$targetName]);
    return ['ok'=>true];
}
