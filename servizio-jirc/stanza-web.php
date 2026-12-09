<?php
declare(strict_types=1);
if (!isset($valid)) {http_response_code(404);exit;}
$nonce=base64_encode(random_bytes(18));
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
$embedded = ($_GET['embedded'] ?? '') === '1';
$ancestors = $embedded ? "'self'" : "'none'";
header("Content-Security-Policy: default-src 'none'; script-src 'nonce-$nonce' " . JIRC_PHONE_SCRIPTS . "; style-src 'nonce-$nonce' " . JIRC_PHONE_STYLE . "; img-src 'self' https://www.shidulab.org; connect-src 'self'; base-uri 'none'; frame-ancestors $ancestors; form-action 'none'");
$channelTitle = $valid ? jircChannelTitle($title ?? 'AppArecchio') : 'Stanza AppArecchio';
?><!doctype html>
<html lang="it">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($valid ? "ShiduLab $channelTitle" : "Stanza AppArecchio · ShiduLab",ENT_QUOTES,"UTF-8") ?></title>
<link rel="icon" type="image/x-icon" href="/favicon.ico">
<style nonce="<?=$nonce?>">
:root{color-scheme:dark;font:16px/1.5 system-ui,sans-serif;background:#101719;color:#b8e3dc;--panel:#172326;--line:#35565a;--accent:#8ae5e6}
*{box-sizing:border-box}body{margin:0}main{width:min(100% - 2rem,78rem);margin:clamp(.65rem,3vh,2rem) auto}
h1,h2{line-height:1.2;color:var(--accent);margin:0}h1{font-size:clamp(1.5rem,4vw,2.2rem)}h2{font-size:1.06rem}
.room-header{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.55rem}#shareRoom{white-space:nowrap}#manualShare{width:min(92vw,32rem);background:var(--panel);color:inherit;border:1px solid var(--line);border-radius:.65rem;padding:1rem}#manualShare::backdrop{background:#081012b8}#manualShare p{margin:.4rem 0}#manualShare button{margin-top:.7rem}aside{padding-bottom:3.5rem}
#moderation{position:fixed;inset:auto;margin:0;width:min(13rem,calc(100vw - 1rem));max-height:calc(100dvh - 1rem);overflow:auto;padding:.4rem;background:var(--panel);color:inherit;border:1px solid var(--line);border-radius:.45rem;box-shadow:0 .4rem 1.2rem #0008}
#moderation::backdrop{background:transparent}
#status{margin:.5rem 0 1rem;min-height:1.5rem;color:#a9c7c5;overflow-wrap:anywhere}
#join{max-width:31rem;padding:1rem;border:1px solid var(--line);border-radius:.65rem;background:var(--panel)}
#join label{display:block;margin-bottom:.4rem}.row{display:flex;gap:.55rem;align-items:stretch}
input,textarea,button{font:inherit;border:1px solid #51777b;border-radius:.35rem;padding:.5rem .65rem}
input,textarea{min-width:0;width:100%;background:#101719;color:inherit}textarea{resize:vertical;min-height:3rem;max-height:8rem}
button{cursor:pointer;background:var(--accent);color:#102124;font-weight:700}button:disabled{opacity:.55;cursor:default}
:focus-visible{outline:2px solid #88ded4;outline-offset:3px}[hidden]{display:none!important}
#room{display:grid;grid-template-columns:minmax(0,1fr) minmax(11rem,16rem);height:clamp(19rem,calc(100dvh - 7rem),52rem);border:1px solid var(--line);border-radius:.65rem;overflow:hidden;background:var(--panel)}
.chat{display:grid;grid-template-rows:auto minmax(0,1fr) auto;min-width:0;min-height:0}
.bar{padding:.7rem .85rem;border-bottom:1px solid var(--line);overflow-wrap:anywhere}
#queryTabs{display:flex;gap:.35rem;overflow:auto;margin-top:.4rem;padding:0}
.queryTab{display:inline-flex;flex:none}.queryTab button{background:#244046;color:var(--accent);padding:.18rem .45rem}
.queryTab [role=tab]{border-radius:.35rem 0 0 .35rem}.queryTab .closeQuery{border-inline-start:0;border-radius:0 .35rem .35rem 0}
.queryTab [aria-selected=true]{background:var(--accent);color:#102124}
#feedPane{overflow:auto;overscroll-behavior:contain;padding:.7rem .85rem}
#empty{margin:.2rem 0;color:#a9c7c5}#feed,#members{list-style:none;margin:0;padding:0}
#feed li{display:grid;grid-template-columns:3.4rem minmax(5rem,8.5rem) minmax(0,1fr);align-items:baseline;gap:.5rem;padding:.3rem 0;border-bottom:1px solid #23373a;overflow-wrap:anywhere}
#feed time{color:#9eb9b7;font: .78rem ui-monospace,monospace}#feed strong{color:var(--accent)}#feed span{white-space:pre-wrap}#feed .presence{display:block;color:#a9c7c5;font-style:italic;padding:.25rem 0}
#feed a{color:var(--accent);text-decoration:underline}
#feed .text-bold{font-weight:700}
#feed .text-italic{font-style:italic}
#feed .text-underline{text-decoration:underline}
#feed .text-strike{text-decoration:line-through}
#messageForm{display:flex;gap:.55rem;padding:.65rem .85rem;border-top:1px solid var(--line);align-items:center}
aside{min-height:0;overflow:auto;border-inline-start:1px solid var(--line)}
nav{padding:.6rem}nav h2{margin:.75rem .5rem .35rem}nav button{display:block;width:100%;text-align:start;background:transparent;color:inherit;border-color:transparent;font-weight:600;overflow-wrap:anywhere}
nav button:hover,nav button[aria-current=true]{background:#244046;border-color:#4c7378;color:var(--accent)}
button{appearance:none}::placeholder{color:#93b5b0}
#status a{color:var(--accent)}
@media(max-width:100rem){#messageForm{padding-inline-end:max(4.5rem,calc(env(safe-area-inset-right) + 3.5rem))}}
@media(max-width:600px){
  main{width:auto;margin:0;padding:.15rem;display:flex;flex-direction:column;height:100dvh;min-height:0}
  .room-header{gap:.25rem;flex-wrap:nowrap;min-width:0}
  .room-header h1{font-size:1.04rem;overflow-wrap:anywhere;min-width:0}
  .room-actions{display:flex;gap:.22rem;flex:none}
  .room-actions button{min-height:2.25rem;padding:.2rem .38rem;font-size:.8rem}
  #leaveRoom{font-size:0}
  #leaveRoom::after{content:"Esci";font-size:.8rem}
  #status{min-height:0;margin:.12rem .25rem .28rem;font-size:.78rem}
  #status[data-connected]{display:none}
  #room{grid-template-columns:minmax(0,1fr) clamp(4.8rem,23%,8rem);grid-template-rows:auto minmax(0,1fr) auto;flex:1;height:auto;min-height:0}
  .chat{display:contents}
  .bar,#messageForm{grid-column:1/-1}
  .bar{grid-row:1}
  #feedPane{grid-area:2/1}
  #messageForm{grid-row:3}
  .bar,#feedPane{padding:.3rem .45rem}
  .bar h2{font-size:.9rem}
  #currentTopic{margin:.25rem -.45rem -.3rem;padding:.24rem .45rem;border-top:1px solid var(--line);background:#101719;font-size:.86rem}
  #queryTabs{margin-top:.25rem}
  #feed li{grid-template-columns:2.55rem fit-content(26%) minmax(0,1fr);gap:.25rem;padding:.22rem 0}
  #feed strong{min-width:0}
  #messageForm{gap:.3rem;padding-block:.3rem;padding-inline-start:.45rem}
  #messageForm textarea{min-height:2.35rem;resize:none;padding:.35rem}
  #messageForm button{padding:.3rem .45rem}
  #room aside{grid-area:2/2;padding:0;overscroll-behavior:contain}
  #room nav{padding:.2rem}
  #room nav h2{margin:.25rem .1rem;font-size:.72rem}
  #room nav button{font-size:.77rem;padding:.2rem .15rem}
  #members{font-size:.77rem;overflow-wrap:anywhere}
}
<?php jircCommandAssistStyle(); ?>
</style>
<?php jircPhone($nonce); ?>
</head>
<body>
<main>
<header class="room-header"><h1><?= htmlspecialchars($channelTitle,ENT_QUOTES,"UTF-8") ?></h1>
<?php if ($valid): ?><div class="room-actions"><button id="shareRoom" type="button">Invita</button> <button id="leaveRoom" type="button" hidden>Esci dalla stanza</button></div><?php endif; ?>
</header>
<?php if (!$valid): ?>
<p>Questo invito è scaduto o non è valido. Chiedi un nuovo invito a chi ha aperto la stanza.</p>
<?php else: ?>
<p id="status" role="status">Scegli il nickname con cui vuoi apparire nella chat.</p>
<form id="join"<?= isset($adminRoom) ? " hidden" : "" ?>>
<label for="nickname">Il tuo nickname</label>
<input id="nickname" name="nickname" autocomplete="username" maxlength="50" autofocus required>
<?php if (isset($record['title'])): ?>
<label for="nickPassword">Password del nick</label>
<input id="nickPassword" type="password" autocomplete="current-password" minlength="8" maxlength="72" required>
<label><input id="registerNick" type="checkbox"> Spuntare in caso di prima Registrazione</label>
<?php endif; ?>
<button>Entra nella stanza</button>
</form>
<section id="room" hidden aria-label="Stanza">
<div class="chat">
<header class="bar"><h2 id="threadTitle">Chat comune</h2><p id="currentTopic" hidden></p>
<div id="queryTabs" role="tablist" aria-label="Conversazioni private" hidden></div></header>
<div id="feedPane" role="region" aria-labelledby="threadTitle" tabindex="0">
<p id="empty">Non ci sono ancora messaggi di testo.</p>
<ul id="feed" role="log" aria-live="polite"></ul>
</div>
<form id="messageForm">
<textarea id="message" rows="1" maxlength="2000" required aria-label="Scrivi nella chat comune" placeholder="Scrivi un messaggio"></textarea>
<button>Invia</button>
</form>
</div>
<aside>
<nav aria-label="Conversazioni della stanza">
<button id="common" type="button" aria-current="true">Chat comune</button>
<button id="previous" type="button" hidden>Messaggi precedenti</button>
<button id="loadArchive" type="button" hidden>Carica messaggi più vecchi</button>
<h2>Partecipanti</h2>
<ul id="members"></ul>
<dialog id="moderation" aria-labelledby="moderationTitle">
<h2 id="moderationTitle">Moderazione</h2>
<form method="dialog"><button value="query">Apri privato</button> <button value="copy">Copia nick</button> <button id="whois" value="whois" hidden>Who-is?</button> <button id="mute" value="mute">Mute</button> <button value="kick">Kick</button> <button value="ban">Ban</button> <button id="pullOp" value="pull-op" hidden>Pull Op</button> <button value="cancel">Chiudi</button></form>
</dialog>
</nav>
</aside>
</section>
<dialog id="manualShare" aria-labelledby="shareLabel"><h2 id="shareLabel">Link della stanza</h2><p>Copia il link e invialo a chi vuoi invitare.</p><input id="shareUrl" type="url" readonly aria-label="Link della stanza"><button id="closeShare" type="button">Chiudi</button></dialog>
<dialog id="supportDialog" aria-labelledby="supportTitle"><h2 id="supportTitle">Assistenza @jircOp</h2>
<form id="supportForm"><label for="supportReason">Motivo della richiesta</label>
<textarea id="supportReason" rows="4" maxlength="1500" required></textarea>
<p>La richiesta sarà inviata in privato. Attendi che venga presa in carico.</p>
<p id="supportStatus" role="status"></p><button>Invia</button> <button id="supportClose" type="button">Chiudi</button></form></dialog>
<script nonce="<?=$nonce?>">
(() => {
<?php jircCommandAssistScript(); ?>
  const params = new URL(location.href).searchParams;
  let invite = params.get('invito') || params.get('stanza');
  const adminRoom = <?=json_encode($valid ? ($adminRoom ?? null) : null, JSON_HEX_TAG)?>;
  const chan = <?=json_encode($valid ? ltrim($channelTitle, '#') : null, JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE)?>;
  const embedded = window.parent !== window;
  const channelTitle = <?=json_encode($channelTitle, JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE)?>;
  const signal = (type, data = {}) => {
    if (embedded) window.parent.postMessage({type, ...data}, location.origin);
  };
  const slot = name => 'apparecchio-chan-invite:' + name;
  <?php if (!$valid): ?>
  window.addEventListener('message',event => {
    if (embedded && event.origin === location.origin && event.source === window.parent
      && event.data?.type === 'jirc-close-request') signal('jirc-left');
  });
  signal('jirc-frame-ready');
  if (<?=!empty($resumeChan) ? 'true' : 'false'?>) {
    try {
      const saved = sessionStorage.getItem(slot(params.get('Chan')));
      if (/^[a-f0-9]{48}$/.test(saved || '')) {
        const url = new URL(location.href);
        url.searchParams.set('invito', saved);
        location.replace(url.href);
      }
    } catch {}
  }
  return;
  <?php endif; ?>
  if (!embedded && (invite || adminRoom)) {
    const workspace = new URL('index.php', location.href);
    workspace.searchParams.set('action','jirc');
    if (adminRoom) workspace.searchParams.set('operatore',adminRoom);
    else {
      if (chan) workspace.searchParams.set('Chan',chan);
      workspace.searchParams.set('invito',invite);
    }
    location.replace(workspace.href);
    return;
  }
  if (invite && chan && !adminRoom) {
    try { sessionStorage.setItem(slot(chan), invite); } catch {}
  }
  const get = id => document.getElementById(id);
  const statusLine = get('status');
  new MutationObserver(() => statusLine.toggleAttribute('data-connected',
    statusLine.textContent === 'Connesso alla stanza.')).observe(statusLine, {childList:true,subtree:true,characterData:true});
  get('shareRoom').addEventListener('click', async () => {
    if (!invite) return;
    const url = new URL('index.php', location.href);
    if (chan) url.searchParams.set('Chan', chan);
    url.searchParams.set(chan ? 'invito' : 'stanza', invite);
    try { await navigator.clipboard.writeText(url.href); } catch {}
    if (navigator.share) {
      try {
        await navigator.share({title:'Stanza AppArecchio', url:url.href});
        return;
      } catch (error) {
        if (error.name === 'AbortError') return;
      }
    }
    const dialog = get('manualShare'), input = get('shareUrl');
    get('shareLabel').textContent = 'Link della stanza';
    input.value = url.href;
    dialog.showModal();
    input.select();
    try {
      if (navigator.clipboard) {
        await navigator.clipboard.writeText(url.href);
        if (dialog.open) get('shareLabel').textContent = 'Link della stanza copiato';
      }
    } catch {}
  });
  get('closeShare').addEventListener('click', () => get('manualShare').close());
  const join = get('join'), room = get('room'), status = get('status');
  const form = get('messageForm'), message = get('message'), feed = get('feed');
  const feedPane = get('feedPane'), empty = get('empty'), members = get('members');
  const common = get('common'), previous = get('previous');
  const history = new Map(), drafts = new Map(), unread = new Map(), buttons = new Map();
  const endpoint = new URL('index.php', location.href);
  const storageKey = 'apparecchio-browser-room:' + (adminRoom || invite);
  const clock = new Intl.DateTimeFormat('it-IT', {hour:'2-digit', minute:'2-digit'});
  let key, self, cursor = 0, timer, polling = false, failed = false, leaving = false, resuming = false;
  let joining = false, closeRequested = false;
  let active = 'all', names = new Map(), memberSignature = '', sending = false;
  let privateNoticeSequence = 0;
  const queryTabs = get('queryTabs'), queryControls = new Map();
  function ensureQueryTab(id, label) {
    if (queryControls.has(id)) return;
    const group = document.createElement('span'), tab = document.createElement('button'), close = document.createElement('button');
    const name = label || threadName(id);
    group.className = 'queryTab'; group.setAttribute('role','presentation');
    tab.type = close.type = 'button'; tab.setAttribute('role','tab');
    close.textContent = '×'; close.className = 'closeQuery'; close.setAttribute('aria-label','Chiudi privato con ' + name);
    tab.addEventListener('click',() => select(id));
    close.addEventListener('click',() => {
      queryControls.delete(id); group.remove(); unread.delete(id);
      queryTabs.hidden = !queryControls.size;
      if (active === id) select('all');
      else updateButtons();
    });
    tab.addEventListener('keydown',event => { if (event.key === 'Delete') { event.preventDefault(); close.click(); } });
    group.append(tab,close); queryTabs.append(group); queryTabs.hidden = false;
    queryControls.set(id,{tab,name});
  }
  let supportId, supportNonce, supportText, checkingSupport = false;
  const supportKey = storageKey + ':support';
  try { supportId = Number(sessionStorage.getItem(supportKey)) || undefined; } catch {}
  get('supportClose').addEventListener('click',() => get('supportDialog').close());
  get('supportForm').addEventListener('submit',async event => {
    event.preventDefault();
    const reason = get('supportReason').value.trim(), button = event.submitter;
    if (!key || !reason) return;
    if (reason !== supportText) { supportText = reason; supportNonce = crypto.randomUUID(); }
    button.disabled = true;
    try {
      const {id} = await send('jirc-support-call',{reason,nonce:supportNonce});
      supportId = id; supportNonce = undefined; supportText = undefined;
      try { sessionStorage.setItem(supportKey,String(id)); } catch {}
      event.target.reset();
      get('supportDialog').close();
      remember({id:'support:' + id,to:'all',from:self,notice:'Richiesta di assistenza inviata in privato a @jircOp. In attesa di presa in carico.'});
      select('all',false);
    } catch (error) {
      get('supportStatus').textContent = error.message === '409' ? 'Hai già un ticket aperto. Attendi che @jircOp lo chiuda.'
        : 'Invio non riuscito. Il motivo è ancora qui.';
    } finally { button.disabled = false; }
  });
  const noticeTime = new Intl.DateTimeFormat('it-IT',{dateStyle:'short',timeStyle:'medium'});

  async function send(action, data) {
    const url = new URL(endpoint);
    url.searchParams.set('action', action);
    const headers = {'Content-Type':'application/json','X-JIRC':'1'};
    if (key) headers.Authorization = 'Bearer ' + key;
    const result = await fetch(url, {method:'POST', headers, body:JSON.stringify(data),
      cache:'no-store', credentials:'same-origin', referrerPolicy:'no-referrer', signal:AbortSignal.timeout(8000)});
    if (!result.ok) throw new Error(String(result.status));
    return result.json();
  }

  function threadName(id) {
    if (id === 'all') return channelTitle;
    if (id === 'previous') return 'Messaggi precedenti';
    return names.get(id) || queryControls.get(id)?.name || 'Partecipante';
  }
  function updateButtons() {
    for (const [id,{tab,name}] of queryControls) {
      const count = unread.get(id) || 0;
      tab.textContent = name + (count ? ' (' + count + ')' : '');
      tab.setAttribute('aria-selected',String(id === active));
    }
    for (const [id, button] of [['all', common], ['previous', previous], ...buttons]) {
      const count = unread.get(id) || 0;
      const label = threadName(id) + (count ? ' (' + count + ')' : '');
      if (button.textContent !== label) button.textContent = label;
      button.setAttribute('aria-current', String(id === active));
    }
  }
  const moderation = get('moderation');
  let roomPeople = new Map();
  let target;
  function moderate(person, x, y) {
    const role = roomPeople.get(self)?.role;
    const online = Boolean(person.id && roomPeople.has(person.id) && roomPeople.get(person.id).online !== false);
    const ownRow = person.id === self;
    const canModerate = online && !ownRow && person.role !== 'admin' && ['admin','operator'].includes(role);
    moderation.querySelector('[value="query"]').hidden = !online || ownRow;
    moderation.querySelector('[value="kick"]').hidden = !canModerate && !(role === 'admin' && online);
    moderation.querySelector('[value="ban"]').hidden = !canModerate;
    get('whois').hidden = role !== 'admin' || !online;
    const mute = get('mute');
    mute.hidden = !canModerate;
    mute.value = person.muted ? 'unmute' : 'mute';
    mute.textContent = person.muted ? 'Unmute' : 'Mute';
    get('pullOp').hidden = !canModerate || role !== 'admin' || person.role !== 'member';
    target = person;
    moderation.returnValue = 'cancel';
    get('moderationTitle').textContent = person.id ? participantName(person) : person.name;
    moderation.style.left = '0px';
    moderation.style.top = '0px';
    moderation.showModal();
    const {width,height} = moderation.getBoundingClientRect();
    const viewport = document.documentElement;
    const margin = 8;
    const left = x + width + margin > viewport.clientWidth ? x - width : x;
    const top = y + height + margin > viewport.clientHeight ? y - height : y;
    moderation.style.left = Math.max(margin,Math.min(left,viewport.clientWidth-width-margin)) + 'px';
    moderation.style.top = Math.max(margin,Math.min(top,viewport.clientHeight-height-margin)) + 'px';
  }
  function bindUserMenu(element, getPerson) {
    function open(event) {
      const person = getPerson();
      if (!person) return;
      event.preventDefault();
      const {left,bottom} = element.getBoundingClientRect();
      moderate(person,event.clientX || left,event.clientY || bottom);
    }
    element.addEventListener('contextmenu',open);
    element.addEventListener('keydown',event => {
      if (event.key === 'ContextMenu' || (event.shiftKey && event.key === 'F10')) open(event);
    });
  }
  moderation.addEventListener('click', event => {
    if (event.target !== moderation) return;
    const bounds = moderation.getBoundingClientRect();
    if (event.clientX < bounds.left || event.clientX > bounds.right ||
        event.clientY < bounds.top || event.clientY > bounds.bottom) moderation.close('cancel');
  });
  function showWhois(result) {
    const fields = ['IP ' + result.ip,'Browser ' + result.browser,'Dispositivo ' + result.device,
      result.client.platform && 'Piattaforma ' + result.client.platform,
      result.client.language && 'Lingue ' + result.client.language,
      result.client.brands && 'Browser dichiarati ' + result.client.brands,
      result.client.agent && 'User agent ' + result.client.agent,
      'Ruolo ' + ({admin:'jircOp',operator:'Operator',member:'Utente'}[result.role] || result.role),
      result.joined && 'Ingresso ' + noticeTime.format(result.joined),
      'Ultima attività ' + noticeTime.format(result.lastSeen)];
    remember({id:'whois:' + ++privateNoticeSequence,to:'all',from:self,
      notice:'☼ ' + result.name + ' is: ' + fields.filter(Boolean).join(' · ') + ' ☼'});
    if (active !== 'all') select('all',false);
  }
  moderation.addEventListener('close', async () => {
    const kind = moderation.returnValue;
    if (kind === 'query') { select(target.id); return; }
    if (kind === 'copy') {
      try { await navigator.clipboard.writeText(target.id ? participantName(target) : target.name); }
      catch { status.textContent = 'Copia del nick non riuscita.'; }
      return;
    }
    if (!['whois','mute','unmute','kick','ban','pull-op'].includes(kind)) return;
    if (kind === 'kick' && target.role === 'admin' && !confirm('Scollegare la sessione ' + participantName(target) + '?')) return;
    try {
      if (kind === 'whois') {
        showWhois(await send('jirc-whois',{target:target.id}));
        return;
      }
      await send('jirc-moderate',{target:target.id,kind});
      const confirmation = {
        mute:'Mute applicato.', unmute:'Mute rimosso.', kick:'Partecipante espulso.',
        ban:'Ban applicato.', 'pull-op':target.name + ' è ora Operator.'
      };
      status.textContent = confirmation[kind];
      refresh();
    } catch {
      status.textContent = 'Moderazione non riuscita.';
    }
  });
  function participantName(person) {
    return (person.role === 'admin' || person.role === 'operator' ? '@' : '+') + person.name.replace(/^[@+]+/, '');
  }
  function visibleMembers(people) {
    const byNick = new Map();
    for (const person of people) {
      if (person.online === false) continue;
      const nick = person.name.toLowerCase();
      if (!byNick.has(nick) || person.id === self) byNick.set(nick,person);
    }
    return [...byNick.values()];
  }
  function updateMembers(people) {
    const signature = JSON.stringify(people);
    if (signature === memberSignature) return;
    memberSignature = signature;
    roomPeople = new Map(people.map(person => [person.id,person]));
    names = new Map(people.map(person => [person.id, participantName(person)]));
    if (!['all','previous','server'].includes(active) && !people.some(person => person.id === active && person.online !== false)) select('all', false);
    const focused = document.activeElement?.dataset.person;
    buttons.clear();
    members.replaceChildren(...visibleMembers(people).map(person => {
      const row = document.createElement('li');
      if (person.id === self) {
        row.textContent = participantName(person) + ' (tu)';
      } else {
        const button = document.createElement('button');
        button.type = 'button';
        button.dataset.person = person.id;
        button.addEventListener('click', () => select(person.id));
        buttons.set(person.id, button);
        row.append(button);
      }
      if (person.id === self) row.tabIndex = 0;
      bindUserMenu(row,() => roomPeople.get(person.id));
      return row;
    }));
    updateButtons();
    if (focused && buttons.has(focused)) buttons.get(focused).focus();
  }
  function serviceNotice(event) {
    const {action,actor,target,room,time} = event;
    if (action === 'session-timeout' || action === 'session-leave') {
      const reason = action === 'session-timeout' ? 'Server Ping timeout' : 'Disconnected';
      return '☼ ' + actor + " ha chiuso una sessione: '" + reason
        + "'. Ancora presente da un'altra sessione. " + noticeTime.format(time) + ' ☼';
    }
    if (action === 'ping-timeout') {
      return "☼ " + actor + " ha lasciato la stanza [Reason] 'Server Ping timeout' " + noticeTime.format(time) + " ☼";
    }
    if (action === 'join' || action === 'leave') {
      return '☼ ' + actor + (action === 'join' ? ' Join ' : ' Leave ') + room + ', ' + noticeTime.format(time) + ' ☼';
    }
    if (action === 'pull-op') {
      const rome = {timeZone:'Europe/Rome'};
      const clock = new Intl.DateTimeFormat('it-IT',{...rome,timeStyle:'medium'}).format(time);
      const date = new Intl.DateTimeFormat('it-IT',{...rome,dateStyle:'short'}).format(time);
      return '☼ ' + actor + ' PullOp @' + target.replace(/^[@+]+/,'') + ' NewOperator ' + clock + ' ' + date + ' ☼';
    }
    if (action === 'kick') {
      const nick = /^[+@]/.test(target) ? target : '+' + target;
      return '☼ ' + actor + ' ha kickato ' + nick + (event.reason ? ' [' + event.reason + ']' : '')
        + ' [' + noticeTime.format(time) + '] ☼';
    }
    const reason = event.reason && !event.serviceAction ? ' [' + event.reason + ']' : '';
    if (action === 'op') return '☼ ' + actor + ' ha promosso ' + target + ' a Operatore' + reason + ' ☼';
    if (action === 'topic') return '☼ ' + actor + ' ha impostato il topic: ' + target + ' ☼';
    return '☼ ' + actor + ' ' + action + ' ' + target + reason + ' ☼';
  }
  function appendMessageText(container, value) {
    let cursor = 0;
    for (const match of value.matchAll(/\b(?:https?:\/\/|www\.)[^\s<>"`]+/giu)) {
      let address = match[0];
      while (/[.,;:!?\])}’”]$/u.test(address)) {
        const closing = address.at(-1), opening = {')':'(',']':'[','}':'{'}[closing];
        if (opening && address.split(closing).length <= address.split(opening).length) break;
        address = address.slice(0,-1);
      }
      let url;
      try { url = new URL(/^www\./i.test(address) ? 'https://' + address : address); }
      catch { continue; }
      if (!['http:','https:'].includes(url.protocol)) continue;
      container.append(value.slice(cursor,match.index));
      const link = document.createElement('a');
      link.href = url.href;
      link.target = '_blank';
      link.rel = 'noopener noreferrer';
      link.textContent = address;
      container.append(link);
      cursor = match.index + address.length;
    }
    container.append(value.slice(cursor));
  }
  const textFormats = new Map([
    ['/bold','bold'],['/grassetto','bold'],['/corsivo','italic'],['/italic','italic'],
    ['/sottolineato','underline'],['/underline','underline'],
    ['/virgolettato','quote'],['/quote','quote'],['/barrato','strike'],['/strike','strike']
  ]);
  function append(event) {
    const item = document.createElement('li');
    if (event.notice || event.format === 'server') {
      item.className = 'presence';
      item.textContent = event.notice || event.value;
      feed.append(item);
      empty.hidden = true;
      return;
    }
    const time = document.createElement('time');
    time.dateTime = new Date(event.time).toISOString();
    time.textContent = clock.format(event.time);
    const author = document.createElement('strong');
    const sender = event.senderName || threadName(event.from);
    const operator = /^@jircOp(?:-in|-out)?$/i.test(sender) ? sender
      : /^jircOp$/i.test(sender) ? '@jircOp' : '';
    author.textContent = operator || (event.from === self ? 'Tu' : sender);
    author.tabIndex = 0;
    bindUserMenu(author,() => roomPeople.get(event.from) || (() => {
      const match = [...roomPeople.values()].filter(person =>
        person.name.replace(/^[@+]+/,'').toLowerCase() === sender.replace(/^[@+]+/,'').toLowerCase());
      return match.length === 1 ? match[0] : {name:sender};
    })());
    const text = document.createElement('span');
    if (['bold','italic','underline','strike'].includes(event.format)) text.classList.add('text-' + event.format);
    if (event.format === 'quote') text.append('"');
    appendMessageText(text,event.value);
    if (event.format === 'quote') text.append('"');
    item.append(time, author, text);
    feed.append(item);
    empty.hidden = true;
  }
  function select(id, focus = true) {
    if (id !== 'all' && id !== 'previous') ensureQueryTab(id);
    active = id;
    unread.delete(id);
    const title = get('threadTitle');
    title.textContent = id === 'all' || id === 'previous' ? threadName(id) : 'Privato con ' + threadName(id);
    message.setAttribute('aria-label', 'Scrivi in ' + title.textContent);
    form.hidden = id === 'previous' || id === 'server';
    message.value = drafts.get(id)?.text || '';
    feed.replaceChildren();
    empty.textContent = id === 'previous' ? 'Non ci sono messaggi precedenti.' : 'Non ci sono ancora messaggi di testo.';
    empty.hidden = false;
    const entries = [...(history.get(id)?.values() || [])].sort((a,b) => a.time-b.time || Number(a.id)-Number(b.id));
    for (const event of entries) append(event);
    feedPane.scrollTop = feedPane.scrollHeight;
    updateButtons();
    if (focus && !form.hidden) message.focus();
  }
  function remember(event) {
    event.time ??= Date.now();
    const id = event.to === 'all' ? 'all' : !event.to ? 'previous' : event.from === self ? event.to : event.from;
    if (!history.has(id)) history.set(id, new Map());
    const thread = history.get(id);
    const saved = thread.get(event.id);
    if (saved) {
      if (saved.from === null && /^@jircOp-(in|out)$/.test(event.senderName || '') && saved.senderName !== event.senderName) {
        thread.set(event.id,{...saved,from:event.from,senderName:event.senderName});
        if (id === active) {
          const offset = feedPane.scrollTop;
          select(active,false);
          feedPane.scrollTop = offset;
        }
      }
      return;
    }
    thread.set(event.id, event);
    if (id !== 'all' && id !== 'previous') ensureQueryTab(id,id === event.from ? event.senderName : undefined);
    if (id === 'previous') previous.hidden = false;
    if (id === active) {
      const nearBottom = feedPane.scrollHeight - feedPane.scrollTop - feedPane.clientHeight < 80;
      append(event);
      if (nearBottom || event.from === self) feedPane.scrollTop = feedPane.scrollHeight;
    } else if (event.from !== self) unread.set(id, (unread.get(id) || 0) + 1);
  }
  const roomTitle = document.title;
  let titleTimer, unreadTitleCount = 0, titleOffset = 0, inboxReady = false;
  const loadArchive = get('loadArchive');
  let archiveBefore, archiveNewest = 0, loadingArchive = false, archiveStarted = false, canReadArchive = false;
  async function restoreArchive(older = false) {
    if (!canReadArchive || !key || loadingArchive) return;
    loadingArchive = true;
    loadArchive.disabled = true;
    const currentKey = key;
    try {
      const {messages,more} = await send('jirc-room-history',{before:archiveBefore});
      if (currentKey !== key) return;
      const thread = history.get('all') || new Map();
      for (const event of messages) {
        if (!thread.has(event.id)) thread.set(event.id,{...event,from:null,to:'all'});
      }
      if (messages.length) {
        archiveBefore = messages[0].id;
        archiveNewest = Math.max(archiveNewest,messages.at(-1).id);
      }
      history.set('all',thread);
      loadArchive.hidden = !more;
      if (active === 'all') {
        const fromBottom = feedPane.scrollHeight - feedPane.scrollTop;
        select('all',false);
        if (older) feedPane.scrollTop = feedPane.scrollHeight - fromBottom;
      }
    } catch { status.textContent = 'Non riesco a caricare lo storico. Riprova.'; loadArchive.hidden = false; }
    finally { loadingArchive = false; loadArchive.disabled = false; }
  }
  loadArchive?.addEventListener('click',() => restoreArchive(true));
  function showTitleAlert(count) {
    unreadTitleCount += count;
    titleOffset = 0;
    if (titleTimer) clearInterval(titleTimer);
    const banner = 'New msg (' + unreadTitleCount + ') · ' + roomTitle + ' · ';
    const characters = Array.from(banner);
    const rotate = () => {
      document.title = characters.slice(titleOffset).concat(characters.slice(0,titleOffset)).join('');
      titleOffset = (titleOffset + 1) % characters.length;
    };
    rotate();
    titleTimer = setInterval(rotate, 450);
  }
  function clearTitleAlert() {
    clearInterval(titleTimer);
    titleTimer = undefined;
    unreadTitleCount = 0;
    document.title = roomTitle;
  }
  async function refresh() {
    clearTimeout(timer);
    if (!key || polling || leaving) return;
    polling = true;
    try {
      const data = await send('inbox', {after:cursor, includeSentText:true, supportId});
      if (!key || leaving) return;
      self = data.self;
      const currentTopic = get('currentTopic');
      currentTopic.textContent = data.topic ? 'Topic: ' + data.topic : '';
      currentTopic.hidden = !data.topic;
      const role = data.members.find(person => person.id === self)?.role;
      canReadArchive = Boolean(role);
      if (!canReadArchive) loadArchive.hidden = true;
      else if (!archiveStarted) { archiveStarted = true; restoreArchive(); }
      if (supportId && data.supportClaimed && !data.supportClosed) {
        remember({id:'support-claimed:' + supportId,to:'all',from:self,notice:'@jircOp ha preso in carico la tua richiesta di assistenza.'});
      }
      if (supportId && data.supportClosed) {
        remember({id:'support-closed:' + supportId,to:'all',from:self,notice:'@jircOp ha chiuso il ticket #' + String(supportId).padStart(3,'0') + '.'});
        supportId = undefined;
        try { sessionStorage.removeItem(supportKey); } catch {}
      }
      invite ||= data.invite;
      get('shareRoom').hidden = !invite;
      updateMembers(data.members);
      signal('jirc-members', {title:channelTitle, nick:names.get(self), people:visibleMembers(data.members).map(participantName),
        role:data.members.find(person => person.id === self)?.role});
      let newMessages = 0;
      for (const event of data.events) {
        if (event.id > cursor && (event.kind === 'service' || (event.kind === 'text' && event.from !== self))) newMessages++;
        cursor = Math.max(cursor, event.id);
        if (event.kind === 'service') {
          remember({...event,notice:serviceNotice(event)});
          continue;
        }
        if (event.kind !== 'text') continue;
        remember(event);
        if (event.from !== self) send('receipt',{id:event.id}).catch(()=>{});
      }
      if (inboxReady && document.hidden && newMessages) showTitleAlert(newMessages);
      if (inboxReady && newMessages) signal('jirc-unread', {count:newMessages});
      if (archiveNewest && active === 'all' && data.events.some(event => event.id < archiveNewest)) {
        const atBottom = feedPane.scrollHeight - feedPane.scrollTop - feedPane.clientHeight < 80;
        const offset = feedPane.scrollTop;
        select('all',false);
        if (!atBottom) feedPane.scrollTop = offset;
      }
      inboxReady = true;
      updateButtons();
      if (failed || status.textContent === 'Connessione in corso…') status.textContent = 'Connesso alla stanza.';
      failed = false;
    } catch (error) {
      if (!key || leaving) return;
      if (adminRoom && error.message === '403') {
        if (!status.querySelector('a')) {
          const login = document.createElement('a');
          login.href = '?action=jirc-login';
          login.target = '_blank';
          login.rel = 'noopener';
          login.textContent = 'Accedi di nuovo';
          status.replaceChildren('Sessione operatore scaduta. ',login,'. La stanza resta aperta.');
        }
        failed = true;
      } else if (error.message === '403' || error.message === '451') {
        closeRoom(error.message === '451' ? 'Accesso bloccato in questa stanza.' : 'Sessione terminata.');
      } else {
        failed = true;
        status.textContent = 'Connessione interrotta. Riprovo a collegarmi.';
      }
    } finally {
      polling = false;
      if (key) timer = setTimeout(refresh, status.querySelector('a') ? 5000 : 1800);
    }
  }
  function storeKey() {
    try { sessionStorage.setItem(storageKey,JSON.stringify({invite,key})); } catch {}
  }
  function closeRoom(message) {
    signal('jirc-closed');
    clearTitleAlert();
    try { sessionStorage.removeItem(storageKey); } catch {}
    clearTimeout(timer);
    key = null;
    room.hidden = true;
    get('leaveRoom').hidden = true;
    join.hidden = Boolean(adminRoom);
    status.textContent = message;
  }
  async function restoreRoom() {
    if (key || resuming) return;
    resuming = true;
    try {
      key = (await send('jirc-resume',{invite})).key;
      storeKey();
      status.textContent = 'Connessione in corso…';
      openRoom();
    } catch (error) {
      if (error.message === '451') status.textContent = 'Accesso bloccato in questa stanza.';
    } finally {
      resuming = false;
      if (closeRequested) leaveCurrentRoom();
    }
  }
  async function leaveCurrentRoom() {
    closeRequested = true;
    if (leaving || joining || resuming) return;
    if (!key) { signal('jirc-left'); return; }
    leaving = true;
    try {
      await send('jirc-leave',{});
      closeRoom('Sei uscito dalla stanza.');
      signal('jirc-left');
      if (adminRoom && !embedded) location.assign('?action=jirc-operator');
    } catch {
      status.textContent = 'Uscita non riuscita. Riprova.';
      signal('jirc-close-failed');
    } finally {
      closeRequested = false;
      leaving = false;
      if (key) refresh();
    }
  }
  get('leaveRoom').addEventListener('click',leaveCurrentRoom);
  function openRoom() {
    archiveBefore = undefined; archiveNewest = 0; archiveStarted = false; canReadArchive = false;
    loadArchive.hidden = true;
    inboxReady = false;
    clearTitleAlert();
    cursor = 0;
    history.clear(); drafts.clear(); unread.clear();
    queryControls.clear(); queryTabs.replaceChildren(); queryTabs.hidden = true;
    memberSignature = '';
    previous.hidden = true;
    join.hidden = true;
    room.hidden = false;
    get('leaveRoom').hidden = false;
    select('all');
    refresh();
  }
  common.addEventListener('click', () => select('all'));
  window.addEventListener('message', async event => {
    if (!embedded || event.origin !== location.origin || event.source !== window.parent) return;
    if (event.data?.type === 'jirc-close-request') { leaveCurrentRoom(); return; }
    if (event.data?.type !== 'jirc-terminal-command' || typeof event.data.line !== 'string') return;
    try {
      if (!key) throw new Error('403');
      const line = event.data.line;
      const result = /^\/msg\s/i.test(line)
        ? await send('jirc-msg',{args:line.slice(5),nonce:event.data.request})
        : await send('jirc-command',{line});
      signal('jirc-terminal-result',{request:event.data.request,result});
      refresh();
    } catch (error) {
      signal('jirc-terminal-result',{request:event.data.request,error:error.message});
    }
  });
  signal('jirc-frame-ready');
  previous.addEventListener('click', () => select('previous'));
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) {
      clearTitleAlert();
      refresh();
    }
  });
  window.addEventListener('pageshow', refresh);
  window.addEventListener('online', refresh);
  commandAssist(message,() => {
    const commands = ['/query ','/msg ','/names','/part','/invite','/topic ','/call @jircOp','/help',
      ...[...textFormats.keys()].map(verb => verb + ' ')];
    if (embedded) commands.push('/join ');
    if (names.get(self)?.startsWith('@')) commands.push('/kick ','/ban ','/kb ','/op ','/mute ','/unmute ');
    if (adminRoom) {
      commands.push('/whois ','/permban ');
      if (active !== 'all' && active !== 'previous') commands.push('/ticket ');
    }
    return commands;
  });
  message.addEventListener('input', () => {
    drafts.set(active, {text:message.value});
  });
  message.addEventListener('keydown', event => {
    if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
      event.preventDefault();
      form.requestSubmit();
    }
  });
  join.addEventListener('submit', async event => {
    event.preventDefault();
    const name = get('nickname').value.trim();
    if (resuming) return;
    if (!name) { get('nickname').focus(); return; }
    const button = join.querySelector('button');
    joining = true;
    button.disabled = true;
    status.textContent = 'Connessione in corso…';
    try {
      const password = get('nickPassword');
      const credentials = password ? {password:password.value,register:get('registerNick').checked} : {};
      key = (await send('join',{invite,name,...credentials})).key;
      if (password) { password.value = ''; get('registerNick').checked = false; }
      try { sessionStorage.setItem('jircnet-nick',name); } catch {}
      storeKey();
      openRoom();
    } catch (error) {
      status.textContent = ({
        401:'Nick o password non validi. Se è la prima volta, seleziona la registrazione.',
        403:'Invito scaduto o non valido.',
        409:'Nick già in uso. Per entrare con il tuo account, usa la sua password senza selezionare la registrazione.',
        422:'Usa una password di almeno 8 caratteri e al massimo 72 byte.',
        429:'Troppi tentativi o stanza piena. Riprova più tardi.',
        451:'Accesso bloccato in questa stanza.'
      })[error.message] || 'Accesso non riuscito. Riprova.';
    } finally {
      joining = false; button.disabled = false;
      if (closeRequested) leaveCurrentRoom();
    }
  });
  form.addEventListener('submit', async event => {
    event.preventDefault();
    const text = message.value.trim(), to = active;
    if (!key || !text || sending || to === 'previous') return;
    const [verb] = text.split(/\s+/,1);
    const localCommand = verb.toLowerCase();
    if (localCommand === '/srv' || localCommand === '/killchan' ||
        (localCommand === '/msg' && /^\/msg\s+[#@"]/i.test(text))) {
      const args = text.slice(verb.length).trimStart();
      const action = localCommand === '/srv' ? 'jirc-srv' : localCommand === '/msg' ? 'jirc-msg' : 'jirc-killchan';
      if (localCommand === '/killchan' && !confirm('Chiudere definitivamente ' + args + '? Lo storico resterà archiviato.')) return;
      const draft = drafts.get(to) || {text};
      draft.nonce ||= crypto.randomUUID();
      drafts.set(to,draft);
      sending = true;
      try {
        await send(action,action === 'jirc-killchan' ? {chan:args,confirm:true} : {args,nonce:draft.nonce});
        drafts.delete(to); message.value = '';
        status.textContent = action === 'jirc-killchan' ? 'Canale chiuso.' : 'Messaggio inviato.';
        refresh();
      } catch (error) {
        status.textContent = ({400:'Controlla la sintassi del comando.',403:'Permesso negato.',404:'Destinatario non disponibile.',
          409:'Destinatario ambiguo.',410:'Il canale è chiuso.',422:'Il sigillo ☼ è riservato ai messaggi /srv.',423:'Sei in mute.'})[error.message]
          || 'Operazione non riuscita.';
      } finally { sending = false; }
      return;
    }
    if (localCommand === '/call') {
      if (!/^\/call\s+@jircOp$/i.test(text)) { status.textContent = 'Uso: /call @jircOp'; return; }
      if (checkingSupport) return;
      checkingSupport = true;
      drafts.delete(to); message.value = '';
      try {
        const {open} = await send('jirc-support-status',{});
        if (open !== null) {
          status.textContent = 'Hai già il ticket #' + String(open).padStart(3,'0') + ' aperto. Attendi che @jircOp lo chiuda.';
          return;
        }
        get('supportStatus').textContent = '';
        if (!get('supportDialog').open) get('supportDialog').showModal();
        get('supportReason').focus();
      } catch { status.textContent = 'Impossibile controllare i ticket. Riprova.'; }
      finally { checkingSupport = false; }
      return;
    }
    if (localCommand === '/ticket') {
      const match = /^\/ticket(?:\s+#?(\d+))?\s+close$/i.exec(text);
      const number = match?.[1] === undefined ? null : Number(match[1]);
      if (!match || to === 'all' || (number !== null && (!Number.isSafeInteger(number) || number < 1))) {
        status.textContent = 'Usa /Ticket 001 close nella query privata con il richiedente.';
        return;
      }
      drafts.delete(to); message.value = '';
      try {
        const {id} = await send('jirc-support-close-query',{target:to,id:number});
        status.textContent = 'Ticket #' + String(id).padStart(3,'0') + ' chiuso.';
        signal('jirc-ticket-closed',{id});
      } catch (error) {
        status.textContent = ({403:'Comando riservato a @jircOp.',404:'Nessun ticket aperto per questo utente.'})[error.message] || 'Chiusura non riuscita.';
      }
      return;
    }
    const argumentsText = text.slice(verb.length).trim();
    const bare = argumentsText.replace(/^[@+]/,'');
    const localNick = [...names.values()].map(name => name.replace(/^[@+]/,''))
      .sort((a,b) => b.length-a.length)
      .find(name => bare.slice(0,name.length).toLowerCase() === name.toLowerCase()
        && (bare.length === name.length || /\s/.test(bare.charAt(name.length))));
    const explicitChannel = localNick ? /^#\S/.test(bare.slice(localNick.length).trimStart()) : /\s#\S/.test(argumentsText);
    if (embedded && (localCommand === '/join' || (
      ['/kick','/op','/ban','/kb','/mute','/unmute','/whois','/permban','/topic'].includes(localCommand)
      && explicitChannel))) {
      drafts.delete(to); message.value = '';
      signal('jirc-terminal-command',{line:text});
      status.textContent = 'Comando inviato alla scheda Server.';
      return;
    }
    if (['/query','/names','/part','/invite','/help'].includes(localCommand)) {
      drafts.delete(to); message.value = '';
      if (localCommand === '/query') {
        const nick = text.slice(verb.length).trim().toLowerCase();
        const id = [...buttons.keys()].find(id => threadName(id).replace(/^[@+]/,'').toLowerCase() === nick.replace(/^[@+]/,''));
        if (id) select(id);
        else status.textContent = 'Nickname assente. Usa /query +nick.';
      }
      if (localCommand === '/names') {
        status.textContent = [...names].filter(([id]) => id === self || buttons.has(id)).map(([,name]) => name).join(', ');
      }
      if (localCommand === '/part') get('leaveRoom').click();
      if (localCommand === '/invite') get('shareRoom').click();
      if (localCommand === '/help') {
        const role = names.get(self);
        status.textContent = 'Comandi: /query, /msg, /names, /part, /invite, /topic, /call @jircOp. Formato: /bold, /corsivo, /sottolineato, /virgolettato, /barrato.'
          + (role?.startsWith('@') ? ' Operatori: /kick, /ban, /kb, /op, /mute, /unmute.' : '')
          + (adminRoom ? ' jircOp: /whois, /permban.' : '');
      }
      return;
    }
    let delivery = {to,value:text};
    if (localCommand === '/msg') {
      const input = text.slice(verb.length).trim();
      const typed = input.replace(/^[@+]/,'');
      const options = [...buttons.keys()].map(id => ({id,nick:threadName(id).replace(/^[@+]/,'')}))
        .sort((a,b) => b.nick.length - a.nick.length);
      const recipient = options.find(person => typed.slice(0,person.nick.length).toLowerCase() === person.nick.toLowerCase()
        && /\s/.test(typed.charAt(person.nick.length)));
      const value = recipient && typed.slice(recipient.nick.length).trim();
      if (!value) { status.textContent = 'Usa /msg +nick messaggio con un nickname presente.'; return; }
      delivery = {to:recipient.id,value};
    }
    const button = form.querySelector('button');
    const [formatVerb] = delivery.value.split(/\s+/,1);
    const format = textFormats.get(formatVerb.toLowerCase());
    if (format && (localCommand === '/msg' || textFormats.has(localCommand))) {
      const value = delivery.value.slice(formatVerb.length).trim();
      if (!value) { status.textContent = 'Scrivi il testo dopo ' + formatVerb + '.'; return; }
      delivery = {...delivery,value,format};
    }
    const command = text.startsWith('/') && localCommand !== '/msg' && !format;
    const existing = drafts.get(to);
    const draft = existing?.text.trim() === text ? existing : {text};
    draft.nonce ||= crypto.randomUUID();
    drafts.set(to, draft);
    sending = true;
    button.disabled = true;
    try {
      const result = command ? await send('jirc-command',{line:text})
        : await send('send', {kind:'text', ...delivery, nonce:draft.nonce});
      if (drafts.get(to) === draft) {
        drafts.delete(to);
        if (active === to) message.value = '';
      }
      if (command && result.whois) showWhois(result.whois);
      if (localCommand === '/msg') select(delivery.to);
      status.textContent = typeof result.topic === 'string' ? (result.topic || 'Nessun topic impostato.')
        : command ? 'Comando eseguito.' : 'Connesso alla stanza.';
      refresh();
    } catch (error) {
      if (command) {
        status.textContent = ({
          400:'Comando o argomenti non validi.',
          403:'Non hai il permesso di eseguire questo comando.',
          404:'Il nickname non è presente nella stanza.',
          409:'Operazione non disponibile per questo nickname.'
        })[error.message] || 'Comando non riuscito.';
      } else {
        status.textContent = error.message === '422' ? 'Il sigillo ☼ è riservato ai messaggi /srv.'
          : error.message === '409' ? 'Nessun altro partecipante a cui inviare.' : error.message === '423' ? 'Sei in mute in questa stanza. Il testo è ancora qui.' : 'Invio non riuscito. Il testo è ancora qui.';
      }
    } finally {
      sending = false;
      button.disabled = false;
    }
  });
  if (adminRoom) {
    joining = true;
    get('shareRoom').hidden = true;
    status.textContent = 'Connessione in corso…';
    send('jirc-admin-join',{id:adminRoom}).then(data => {
      key = data.key;
      openRoom();
    }).catch(() => { status.textContent = 'Accesso operatore non riuscito.'; }).finally(() => {
      joining = false;
      if (closeRequested) leaveCurrentRoom();
    });
    return;
  }
  try {
    const saved = JSON.parse(sessionStorage.getItem(storageKey));
    if (saved?.invite === invite && /^[a-f0-9]{48}$/.test(saved.key)) {
      key = saved.key;
      status.textContent = 'Connessione in corso…';
      openRoom();
    }
  } catch {}
  if (!key) restoreRoom().then(() => {
    if (!embedded || key || closeRequested || params.get('autoJoin') !== '1') return;
    try {
      const savedNick = sessionStorage.getItem('jircnet-nick');
      if (savedNick) {
        get('nickname').value = savedNick;
        if (get('nickPassword')) get('nickPassword').focus();
        else join.requestSubmit();
      }
    } catch {}
  });
})();
</script>
<?php endif;?>
</main>
</body>
</html>
