<?php
declare(strict_types=1);
$nonce = base64_encode(random_bytes(18));
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; script-src 'nonce-$nonce' " . JIRC_PHONE_SCRIPTS . "; style-src 'nonce-$nonce' " . JIRC_PHONE_STYLE . "; connect-src 'self'; frame-src 'self'; img-src 'self' https://www.shidulab.org; frame-ancestors 'none'; base-uri 'none'; form-action 'none'");
?><!doctype html>
<html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>jIRCNET · ShiduLab</title><link rel="icon" href="/favicon.ico">
<style nonce="<?=$nonce?>">
:root{color-scheme:dark;font:16px/1.5 system-ui,sans-serif;background:#101719;color:#b8e3dc;--accent:#8ae5e6}
body{margin:0}main{max-width:90rem;margin:auto;padding:.65rem;box-sizing:border-box}
[hidden]{display:none!important}h1,h2{color:var(--accent);margin:.35rem 0}h1{font-size:1.55rem}h2{font-size:1.15rem}
nav{display:flex;gap:.35rem;overflow:auto;padding:.3rem .1rem;margin-bottom:.6rem}nav button{white-space:nowrap}
.roomTab{display:inline-flex;flex:none}.roomTab [role=tab]{border-radius:.4rem 0 0 .4rem}
.roomTab .closeTab{border-inline-start:0;border-radius:0 .4rem .4rem 0;padding-inline:.5rem}
button,input{font:inherit;color:inherit;background:#17282b;border:1px solid #527c7e;border-radius:.4rem;padding:.45rem .65rem}
button{cursor:pointer}button[aria-selected=true],button:hover{background:#244046;color:var(--accent)}
:focus-visible{outline:2px solid var(--accent);outline-offset:2px}a{color:var(--accent)}
#server{display:grid;grid-template-rows:auto minmax(0,1fr) auto;min-height:20rem;height:calc(100dvh - 5rem);background:#0b1113;border:1px solid #35565a;border-radius:.4rem;font:1rem/1.5 ui-monospace,Consolas,monospace}
#consoleHead{padding:.45rem .8rem;border-bottom:1px solid #35565a}#consoleHead p{margin:0}
#consoleIntro{margin-top:.2rem;overflow-wrap:anywhere} #consoleLinks{display:flex;align-items:center;gap:.45rem;flex-wrap:wrap} #consoleLinks button{padding:0 .4rem}
#operatorLogout{float:inline-end;margin-inline-start:.5rem;padding:.15rem .4rem}
#otherSessions button{padding:.1rem .35rem;margin-inline-end:.25rem}
#terminal{overflow:auto;padding:.6rem .8rem;white-space:pre-wrap;overflow-wrap:anywhere}
#terminal div{min-height:1.5em}#terminal .input{color:var(--accent)}
#command{border-top:1px solid #35565a;padding:.45rem .8rem;margin:0;align-items:center}
@media(max-width:100rem){body:has([data-panoramio-host]) #command{padding-inline-end:max(4.5rem,calc(env(safe-area-inset-right) + 3.5rem))}}
#command input{background:#0b1113}dialog{background:#172326;color:inherit;border:1px solid #527c7e;border-radius:.4rem}
form{display:flex;gap:.5rem;flex-wrap:wrap;margin:.65rem 0}form input{flex:1;min-width:9rem}
iframe{display:block;width:100%;height:calc(100dvh - 4.5rem);border:0}
#terminal button{padding:0 .4rem}
#terminal table{border-collapse:collapse;white-space:normal;margin:.25rem 0 .45rem}
#terminal th,#terminal td{padding:.15rem .8rem .15rem 0;text-align:start;vertical-align:top}
#terminal td:last-child,#terminal th:last-child{text-align:end}
.supportPanel{background:#172326;border:1px solid #35565a;padding:1rem}
.supportPanel p{white-space:pre-wrap;overflow-wrap:anywhere}
@media(max-width:600px){
  body>main{display:grid;grid-template-rows:auto minmax(0,1fr);height:100dvh;padding:.25rem .35rem}
  #tabs{gap:.22rem;margin:0;padding:.15rem .1rem .35rem;overscroll-behavior-inline:contain;scrollbar-width:thin}
  #tabs button{font-size:.875rem;min-height:2.25rem;padding:.24rem .45rem}
  #serverTab{position:sticky;inset-inline-start:0;z-index:1;flex:none}
  #server{height:100%;min-height:0;box-sizing:border-box;font-size:.875rem}
  #consoleHead,#terminal{padding:.35rem .5rem}
  #command{flex-wrap:nowrap;gap:.3rem;padding-block:.3rem;padding-inline-start:.5rem}
  #command input{min-width:0;font-size:1rem}
  #channels,#channels>section{height:100%;min-height:0;min-width:0;box-sizing:border-box}
  #channels iframe{height:100%}
  .supportPanel{overflow:auto}
}
#server.operator-console{--accent:#79ff8a;background:#000;color:#7cf589;border-color:#424242}
#server.operator-console #consoleHead,#server.operator-console #command{border-color:#424242}
#server.operator-console #consoleHead{color:#8dff9e}
#server.operator-console #command input{background:#0b0b0b;border-color:#555;color:#a6ffb1}
#server.operator-console #command input::placeholder{color:#a1a1a1}
#server.operator-console button{background:#151515;border-color:#555;color:#7cf589}
#server.operator-console button:hover{background:#292929;color:#a6ffb1}
#server.operator-console :focus-visible{outline-color:var(--accent)}
<?php jircCommandAssistStyle(); ?>
</style><?php jircPhone($nonce); ?></head>
<body><main>
<nav id="tabs" role="tablist" aria-label="Server e canali"><button id="serverTab" role="tab" aria-selected="true" aria-controls="server">Server</button></nav>
<section id="server"<?= jircSignedIn() ? ' class="operator-console"' : '' ?> role="tabpanel" aria-labelledby="serverTab">
<header id="consoleHead"><button id="operatorLogout" type="button" hidden>Logout</button><p id="identity">jirc.shidulab.org</p><p id="joined">Stanze aperte: nessuna</p><p id="otherSessions" hidden></p>
<div id="consoleIntro">
<p>Server jirc.shidulab.org</p>
<p>Usa /join #chan per entrare o creare un canale. /help mostra i comandi.</p>
<div id="consoleLinks"><a href="?action=jirc-login">J IRC Operator</a><button id="olderNotices" type="button" hidden>Carica eventi precedenti</button></div>
</div></header>
<div id="terminal" role="log" aria-label="Terminale Server" tabindex="0"></div>
<form id="command"><span aria-hidden="true">&gt;</span><input id="line" aria-label="Comando Server" placeholder="/help" maxlength="1024" autocomplete="off" spellcheck="false" required><button>Invia</button></form>
<dialog id="inviteDialog" aria-labelledby="inviteTitle"><h2 id="inviteTitle">Stanza a invito</h2>
<form id="joinInvite"><input id="invite" type="url" aria-label="Link di invito" placeholder="Incolla il link di invito" required><button>Apri invito</button><button id="cancelInvite" type="button">Annulla</button></form>
<p id="inviteStatus" role="status"></p></dialog>
</section>
<div id="channels"></div>
</main><script nonce="<?=$nonce?>">
(() => {
<?php jircCommandAssistScript(); ?>
  const get = id => document.getElementById(id);
  const endpoint = new URL('index.php',location.href);
  const sessionKey = 'jircnet-workspace-v1';
  const rooms = new Map();
  const supportTabs = new Map();
  let operatorRooms = [], readingRooms = false, otherRoomsSignature = '';
  let canReadSupport = <?=jircSignedIn() ? 'true' : 'false'?>;
  const operatorNick = <?=json_encode('@' . jircOperatorNick(jircClient()), JSON_HEX_TAG)?>;
  const terminal = get('terminal'), pending = new Map();
  let expectedInvite = '';
  let selected = 'server', serial = 0, nick = '', bannerTimer, offset = 0;
  const defaultTitle = document.title;
  function appendOutput(row) {
    terminal.append(row);
    terminal.scrollTop = terminal.scrollHeight;
  }
  function write(value, input = false) {
    const row = document.createElement('div');
    if (input) row.className = 'input';
    row.textContent = value;
    appendOutput(row);
  }
  function writeChannels(channels) {
    const table = document.createElement('table');
    table.setAttribute('aria-label','Canali attivi');
    const head = table.createTHead().insertRow();
    for (const label of ['Canale','Topic','Utenti']) {
      const cell = document.createElement('th');
      cell.scope = 'col'; cell.textContent = label;
      head.append(cell);
    }
    const body = table.createTBody();
    for (const {name,topic,users} of channels) {
      const row = body.insertRow(), link = document.createElement('button');
      link.type = 'button'; link.textContent = name;
      link.addEventListener('click',() => execute('/join ' + name));
      row.insertCell().append(link);
      row.insertCell().textContent = topic || 'Nessun topic';
      row.insertCell().textContent = users;
    }
    appendOutput(table);
  }
  async function post(action, body) {
    const url = new URL(endpoint);
    url.searchParams.set('action',action);
    const response = await fetch(url,{method:'POST',cache:'no-store',headers:{'Content-Type':'application/json','X-JIRC':'1'},
      body:JSON.stringify(body),signal:AbortSignal.timeout(8000)});
    if (!response.ok) throw new Error(String(response.status));
    return response.json();
  }
  function save() {
    try { sessionStorage.setItem(sessionKey,JSON.stringify([...rooms.values()].map(room => room.url.href))); } catch {}
  }
  function updateTitle() {
    clearInterval(bannerTimer);
    bannerTimer = undefined;
    const unread = [...rooms.values()].reduce((total,room) => total + room.unread,0)
      + [...supportTabs.values()].filter(item => item.unread).length;
    if (!document.hidden || !unread) { document.title = defaultTitle; return; }
    const text = Array.from('New msg (' + unread + ') · ' + defaultTitle + ' · ');
    offset = 0;
    const rotate = () => {
      document.title = text.slice(offset).concat(text.slice(0,offset)).join('');
      offset = (offset + 1) % text.length;
    };
    rotate();
    bannerTimer = setInterval(rotate,450);
  }
  function render() {
    const server = get('server');
    server.hidden = selected !== 'server';
    server.classList.toggle('operator-console',
      canReadSupport || [...rooms.values()].some(room => room.role === 'admin'));
    get('operatorLogout').hidden = !canReadSupport;
    get('serverTab').setAttribute('aria-selected',String(selected === 'server'));
    const serverNick = canReadSupport ? operatorNick : nick;
    get('identity').textContent = serverNick ? 'Nick ' + serverNick + ' · Server jirc.shidulab.org'
      : 'Server jirc.shidulab.org · Scegli un nickname entrando in un canale.';
    const list = [];
    for (const [id,room] of rooms) {
      room.panel.hidden = selected !== id;
      room.button.setAttribute('aria-selected',String(selected === id));
      room.button.textContent = room.title + (room.unread ? ' (' + room.unread + ')' : '');
      room.close.setAttribute('aria-label','Chiudi ' + room.title);
      room.frame.title = room.title;
      if (room.people.length) list.push(room.title + ' [' + room.people.join(', ') + ']');
    }
    get('joined').textContent = 'Stanze aperte: ' + (list.join(' · ') || 'nessuna');
    const elsewhere = get('otherSessions');
    const otherRooms = canReadSupport ? operatorRooms.filter(room => !rooms.has(room.id)) : [];
    elsewhere.hidden = !otherRooms.length;
    const signature = JSON.stringify(otherRooms.map(room => [room.id,room.title]));
    if (signature !== otherRoomsSignature) {
      otherRoomsSignature = signature;
      elsewhere.replaceChildren('Attive in altre sessioni: ');
      for (const room of otherRooms) {
        const button = document.createElement('button');
        button.textContent = '#' + room.title.replace(/^#+/,'');
        button.addEventListener('click', () => {
          const url = new URL(endpoint);
          url.searchParams.set('operatore',room.id);
          open(url);
        });
        elsewhere.append(button);
      }
    }
    for (const [id,request] of supportTabs) {
      request.panel.hidden = selected !== id;
      request.tab.setAttribute('aria-selected',String(selected === id));
      request.tab.textContent = 'Assistenza #' + ticketNumber(request.id) + ' ' + request.nick + (request.claimed ? '' : ' (1)');
    }
  }
  function select(id) {
    selected = id;
    const room = rooms.get(id);
    if (room && !document.hidden) room.unread = 0;
    const request = supportTabs.get(id);
    if (request && !document.hidden) request.unread = false;
    const url = new URL(endpoint);
    url.searchParams.set('action','jirc');
    const chan = room?.url.searchParams.get('Chan');
    if (chan) url.searchParams.set('Chan',chan);
    window.history.replaceState(null,'',url);
    render(); updateTitle();
  }
  function removeRoom(id) {
    const room = rooms.get(id);
    if (!room) return;
    clearTimeout(room.closeTimer);
    rooms.delete(id);
    room.group.remove(); room.panel.remove();
    save();
    if (selected === id) { select('server'); get('serverTab').focus(); }
    else { render(); updateTitle(); }
  }
  function closeRoomTab(id) {
    const room = rooms.get(id);
    if (!room || room.close.disabled) return;
    room.close.disabled = true;
    room.frame.contentWindow.postMessage({type:'jirc-close-request'},location.origin);
    room.closeTimer = setTimeout(() => {
      if (!room.ready) { removeRoom(id); return; }
      room.close.disabled = false;
      write('Uscita da ' + room.title + ' non confermata. Riprova.');
    },10000);
  }
  function open(raw, focus = true, expected = '', autoJoin = false) {
    const incoming = new URL(raw,endpoint);
    const allowedPath = incoming.pathname === endpoint.pathname || incoming.pathname === new URL('invito',endpoint).pathname;
    if (incoming.origin !== endpoint.origin || !allowedPath) throw new Error('Invito non valido');
    const params = incoming.searchParams;
    const admin = params.get('operatore');
    const invite = params.get('invito') || params.get('stanza');
    if (admin ? (expected || !/^[a-f0-9]{64}$/.test(admin)) : !/^[a-f0-9]{48}$/.test(invite || '')) throw new Error('Invito non valido');
    if (expected && params.get('Chan') && params.get('Chan').toLowerCase() !== expected.toLowerCase()) throw new Error('Invito per un altro canale');
    const id = admin || invite;
    if (rooms.has(id)) { if (focus) select(id); return; }
    const url = new URL(endpoint);
    if (admin) url.searchParams.set('operatore',admin);
    else {
      if (params.get('Chan')) url.searchParams.set('Chan',params.get('Chan'));
      else if (expected) url.searchParams.set('Chan',expected);
      url.searchParams.set('invito',invite);
    }
    const frameUrl = new URL(url);
    frameUrl.searchParams.set('embedded','1');
    if (autoJoin) frameUrl.searchParams.set('autoJoin','1');
    const button = document.createElement('button'), close = document.createElement('button');
    const group = document.createElement('span'), panel = document.createElement('section'), frame = document.createElement('iframe');
    button.id = 'channelTab' + ++serial; panel.id = 'channelPanel' + serial;
    button.setAttribute('role','tab'); button.setAttribute('aria-controls',panel.id);
    panel.setAttribute('role','tabpanel'); panel.setAttribute('aria-labelledby',button.id);
    group.className = 'roomTab'; group.setAttribute('role','presentation');
    close.type = 'button'; close.className = 'closeTab'; close.textContent = '×';
    close.addEventListener('click',() => closeRoomTab(id));
    group.append(button,close);
    panel.append(frame); get('channels').append(panel); get('tabs').append(group);
    button.addEventListener('click',() => select(id));
    const chan = url.searchParams.get('Chan');
    rooms.set(id,{url,frame,panel,button,group,close,title:chan ? '#' + chan : 'Canale',people:[],unread:0});
    frame.src = frameUrl.href;
    save();
    if (focus) select(id);
  }
  window.addEventListener('message',event => {
    if (event.origin !== location.origin) return;
    const entry = [...rooms].find(([,item]) => item.frame.contentWindow === event.source);
    if (!entry || !event.data) return;
    const [id,room] = entry;
    const data = event.data;
    if (data.type === 'jirc-frame-ready') {
      room.ready = true;
      if (room.close.disabled) room.frame.contentWindow.postMessage({type:'jirc-close-request'},location.origin);
    } else if (data.type === 'jirc-left') {
      removeRoom(id);
      return;
    } else if (data.type === 'jirc-close-failed') {
      clearTimeout(room.closeTimer); room.close.disabled = false;
      write('Uscita da ' + room.title + ' non riuscita. Riprova.');
    } else if (data.type === 'jirc-members') {
      if (!room.people.length && data.nick) write(data.nick + ' connesso a ' + data.title + ' su jirc.shidulab.org');
      room.title = data.title; room.people = data.people; nick = data.nick || nick;
      room.role = data.role;
      if (data.role === 'admin' && !canReadSupport) refreshNotices();
    } else if (data.type === 'jirc-closed') {
      room.people = [];
      room.role = null;
    } else if (data.type === 'jirc-ticket-closed') {
      removeSupport(data.id);
      write('Ticket #' + ticketNumber(data.id) + ' chiuso.');
    } else if (data.type === 'jirc-terminal-command') {
      execute(data.line);
    } else if (data.type === 'jirc-terminal-result') {
      const request = pending.get(data.request);
      if (!request || request.room !== room) return;
      pending.delete(data.request);
      clearTimeout(request.timer);
      const result = data.result || {};
      if (data.error) write(room.title + ' · ' + ({
        400:'Comando o argomenti non validi.',403:'Permesso negato.',404:'Destinatario assente.',409:'Operazione non disponibile.',
        410:'Il canale è chiuso.',422:'Il sigillo ☼ è riservato ai messaggi /srv.',423:'Sei in mute.'
      })[data.error]);
      else if (result.sent) write('Messaggio inviato.');
      else if (result.whois) write(room.title + ' · ' + JSON.stringify(result.whois,null,2));
      else if (typeof result.topic === 'string') write(room.title + ' · ' + (result.topic || 'Nessun topic impostato.'));
      else write(room.title + ' · Comando eseguito.');
    } else if (data.type === 'jirc-unread' && (document.hidden || rooms.get(selected) !== room)) {
      room.unread += data.count; updateTitle();
    }
    render();
  });
  document.addEventListener('visibilitychange',() => { if (!document.hidden) select(selected); });
  get('serverTab').addEventListener('click',() => select('server'));
  get('tabs').addEventListener('keydown',event => {
    if (event.key === 'Delete') {
      const room = [...rooms].find(([,item]) => item.button === event.target);
      if (room) { event.preventDefault(); closeRoomTab(room[0]); }
      return;
    }
    const controls = [...get('tabs').querySelectorAll('[role=tab]')], index = controls.indexOf(event.target);
    const step = event.key === 'ArrowLeft' ? -1 : event.key === 'ArrowRight' ? 1 : 0;
    if (index < 0 || !step) return;
    event.preventDefault();
    const next = controls[(index + step + controls.length) % controls.length];
    next.focus(); next.click();
  });
  function requestInvite(chan) {
    expectedInvite = chan;
    get('inviteTitle').textContent = '#' + chan + ' · Stanza a invito';
    get('inviteStatus').textContent = '';
    get('joinInvite').reset();
    if (!get('inviteDialog').open) get('inviteDialog').showModal();
  }
  let noticeCursor = null, readingNotices = false;
  const noticeTime = new Intl.DateTimeFormat('it-IT',{
    dateStyle:'short',timeStyle:'medium',timeZone:'Europe/Rome'
  });
  const actions = {
    op:'ha oppato',kick:'ha kickato',ban:'ha bannato',kb:'ha espulso e bannato',
    mute:'ha silenziato',unmute:'ha riattivato',permban:'ha bannato dalla rete',
    topic:'ha impostato il topic:',join:'è entrato',leave:'ha lasciato la stanza:',
    'ping-timeout':"ha lasciato la stanza: 'Server Ping timeout'",'pull-op':'ha oppato'
  };
  const olderNotices = get('olderNotices');
  let olderCursor = null;
  function noticeRow({action,actor,target,room,time,reason,address}) {
    const row = document.createElement('div');
    const ip = address ? ' [IP ' + address + ']' : '';
    if (action === 'session-timeout' || action === 'session-leave') {
      const cause = action === 'session-timeout' ? 'Server Ping timeout' : 'Disconnected';
      row.textContent = noticeTime.format(time) + '  #' + room.replace(/^#+/,'') + '  ☼ '
        + actor + " ha chiuso una sessione: '" + cause + "'. Ancora presente da un'altra sessione." + ip + ' ☼';
      return row;
    }
    const nick = action === 'op' || action === 'pull-op' ? '@' + target.replace(/^[@+]/,'')
      : action === 'kick' && !/^[@+]/.test(target) ? '+' + target : target;
    const detail = action === 'leave' ? "'Disconnected'" : nick;
    const extra = reason && action !== 'ping-timeout' ? ' [' + reason + ']' : '';
    row.textContent = noticeTime.format(time) + '  #' + room.replace(/^#+/,'') + '  ☼ '
      + actor + ' ' + (Object.hasOwn(actions,action) ? actions[action] : action)
      + (detail ? ' ' + detail : '') + extra + ip + ' ☼';
    return row;
  }
  function setOlder(cursor) {
    olderCursor = cursor;
    olderNotices.hidden = cursor === null;
  }
  olderNotices.addEventListener('click',async () => {
    if (olderCursor === null) return;
    olderNotices.disabled = true;
    try {
      const page = await post('jirc-service-feed',{before:olderCursor});
      terminal.prepend(...page.notices.map(noticeRow));
      terminal.scrollTop = 0;
      setOlder(page.older);
    } catch {
      write('Impossibile caricare gli eventi precedenti. Riprova.');
    } finally { olderNotices.disabled = false; }
  });
  async function refreshNotices() {
    if (readingNotices) return;
    readingNotices = true;
    try {
      let page;
      do {
        page = await post('jirc-service-feed',{after:noticeCursor});
        if (!canReadSupport) {
          canReadSupport = true;
          render();
          refreshSupport();
          refreshOperatorRooms();
        }
        if (noticeCursor === null) {
          setOlder(page.older);
        }
        for (const notice of page.notices) appendOutput(noticeRow(notice));
        noticeCursor = page.cursor;
      } while (page.more);
    } catch (error) {
      if (error.message === '403' && canReadSupport) {
        canReadSupport = false;
        render();
        noticeCursor = null;
        setOlder(null);
        terminal.replaceChildren();
        write('Sessione operatore terminata. Ricarica la pagina per tornare al Server.');
      }
    } finally { readingNotices = false; }
  }
  async function refreshOperatorRooms() {
    if (!canReadSupport || readingRooms) return;
    readingRooms = true;
    try {
      const result = await post('jirc-list',{});
      operatorRooms = result.rooms.filter(room => room.people.some(person => person.role === 'admin'));
      render();
    } catch (error) {
      if (error.message === '403') {
        operatorRooms = [];
        render();
      }
    } finally { readingRooms = false; }
  }
  get('operatorLogout').addEventListener('click',async event => {
    const button = event.currentTarget;
    button.disabled = true;
    try {
      await post('jirc-logout',{});
      try {
        sessionStorage.removeItem(sessionKey);
        sessionStorage.removeItem('jircnet-nick');
        for (const key of Object.keys(sessionStorage)) {
          if (key.startsWith('apparecchio-browser-room:')) sessionStorage.removeItem(key);
        }
      } catch {}
      location.replace('?action=jirc');
    } catch {
      write('Logout non riuscito. Riprova.');
      button.disabled = false;
    }
  });
  const ticketNumber = id => String(id).padStart(3,'0');
  function removeSupport(number) {
    const id = 'support' + number, item = supportTabs.get(id);
    if (!item) return;
    item.tab.remove(); item.panel.remove(); supportTabs.delete(id);
    if (selected === id) select('server');
    else render();
  }
  async function closeSupport(number) {
    await post('jirc-support-close',{id:number});
    removeSupport(number);
    write('Ticket #' + ticketNumber(number) + ' chiuso.');
  }
  async function refreshSupport() {
    try {
      const {requests} = await post('jirc-support-inbox',{});
      let received = false;
      const activeRequests = new Set(requests.map(data => 'support' + data.id));
      for (const [id,item] of supportTabs) if (!activeRequests.has(id)) removeSupport(item.id);
      for (const data of requests) {
        const id = 'support' + data.id;
        if (supportTabs.has(id)) {
          const item = supportTabs.get(id);
          item.claimed = data.claimed;
          item.button.disabled = Boolean(data.claimed);
          item.button.textContent = data.claimed ? 'Presa in carico' : 'Prendi in carico';
          continue;
        }
        const tab = document.createElement('button'), panel = document.createElement('section');
        tab.id = id + 'Tab'; panel.id = id + 'Panel'; panel.className = 'supportPanel';
        tab.setAttribute('role','tab'); tab.setAttribute('aria-controls',panel.id);
        panel.setAttribute('role','tabpanel'); panel.setAttribute('aria-labelledby',tab.id);
        tab.addEventListener('click',() => select(id));
        const heading = document.createElement('h2'), time = document.createElement('p');
        const reason = document.createElement('p'), button = document.createElement('button'), feedback = document.createElement('p');
        heading.textContent = 'Ticket #' + ticketNumber(data.id) + ' · ' + data.nick + ' · ' + data.channel;
        time.textContent = new Date(data.created).toLocaleString('it-IT',{timeZone:'Europe/Rome'});
        reason.textContent = data.reason;
        button.textContent = data.claimed ? 'Presa in carico' : 'Prendi in carico';
        button.disabled = Boolean(data.claimed);
        feedback.setAttribute('role','status');
        const item = {id:data.id,tab,panel,nick:data.nick,button,claimed:data.claimed,unread:!data.claimed};
        button.addEventListener('click',async () => {
          button.disabled = true;
          try {
            const result = await post('jirc-support-claim',{id:data.id});
            item.claimed = result.claimed; button.textContent = 'Presa in carico'; render();
          } catch { feedback.textContent = 'Presa in carico non riuscita.'; button.disabled = false; }
        });
        const command = document.createElement('form'), field = document.createElement('input');
        const submit = document.createElement('button');
        field.placeholder = '/Ticket ' + ticketNumber(data.id) + ' close';
        field.setAttribute('aria-label','Comando del ticket #' + ticketNumber(data.id));
        field.required = true;
        submit.textContent = 'Invia';
        command.append(field,submit);
        command.addEventListener('submit',async event => {
          event.preventDefault();
          if (/^\/(srv|msg|killchan)\b/i.test(field.value)) {
            await execute(field.value.trimStart(),false);
            return;
          }
          const match = /^\/ticket(?:\s+#?(\d+))?\s+close$/i.exec(field.value.trim());
          if (!match || (match[1] !== undefined && Number(match[1]) !== Number(data.id))) {
            feedback.textContent = 'Usa ' + field.placeholder + '.';
            return;
          }
          submit.disabled = true;
          try { await closeSupport(data.id); }
          catch { feedback.textContent = 'Chiusura non riuscita.'; submit.disabled = false; }
        });
        panel.append(heading,time,reason,button,command,feedback);
        commandAssist(field,() => [field.placeholder]);
        get('channels').append(panel); get('tabs').append(tab); supportTabs.set(id,item);
        if (!data.claimed) {
          received = true;
          write('Nuova richiesta privata di assistenza #' + ticketNumber(data.id) + ' da ' + data.nick + ' in ' + data.channel + '.');
        }
      }
      if (supportTabs.size) {
        render();
        if (document.hidden && received) updateTitle();
      }
    } catch {}
  }
  get('cancelInvite').addEventListener('click',() => get('inviteDialog').close());
  get('joinInvite').addEventListener('submit',event => {
    event.preventDefault();
    try { open(get('invite').value.trim(),true,expectedInvite,true); get('inviteDialog').close(); }
    catch { get('inviteStatus').textContent = 'Inserisci un link valido per il canale richiesto.'; }
  });
  async function execute(line, echo = true) {
    if (typeof line !== 'string' || !line.startsWith('/') || line.length > 1024) return;
    if (echo) write('> ' + line,true);
    const [verb] = line.split(/\s+/,1), command = verb.toLowerCase(), args = line.slice(verb.length).trim();
    if (command === '/help') {
      write('/join #chan  /join #chan +public  /chans  /names');
      write('/msg #chan messaggio  /msg @nick messaggio');
      if (canReadSupport) write('/ticket numero close  /killchan #chan  /srv #chan o @nick messaggio');
      if ([...rooms.values()].some(room => ['admin','operator'].includes(room.role))) write('/kick +nick #chan [motivo]  /op +nick #chan  /ban +nick #chan  /mute +nick #chan  /unmute +nick #chan');
      if ([...rooms.values()].some(room => room.role === 'admin')) write('/whois +nick #chan  /permban +nick #chan');
      return;
    }
    if (command === '/ticket') {
      const match = /^#?(\d+)\s+close$/i.exec(args);
      if (!match || !Number.isSafeInteger(Number(match[1])) || Number(match[1]) < 1) { write('Uso: /Ticket 001 close'); return; }
      try { await closeSupport(Number(match[1])); }
      catch (error) {
        write(({403:'Comando riservato a @jircOp.',404:'Ticket inesistente.'})[error.message] || 'Chiusura non riuscita.');
      }
      return;
    }
    if (command === '/names') { write(get('joined').textContent); return; }
    try {
      if (command === '/killchan') {
        if (!canReadSupport) { write('Comando riservato a @jircOp.'); return; }
        if (!args.startsWith('#')) { write('Uso: /killchan #chan'); return; }
        if (!confirm('Chiudere definitivamente ' + args + '? Lo storico resterà archiviato.')) return;
        const {closed} = await post('jirc-killchan',{chan:args,confirm:true});
        write(closed + ' chiuso.');
        refreshOperatorRooms();
      } else if (command === '/srv') {
        if (!canReadSupport) { write('Comando riservato a @jircOp.'); return; }
        await post('jirc-srv',{args,nonce:crypto.randomUUID()});
        write('Messaggio del Server inviato.');
      } else if (command === '/msg') {
        const room = rooms.get(selected)?.role ? rooms.get(selected) : [...rooms.values()].find(item=>item.role);
        if (!room) { write('Entra in un canale per inviare un messaggio.'); return; }
        const request = crypto.randomUUID();
        const timer = setTimeout(() => { pending.delete(request); write('Il server non ha risposto.'); },10000);
        pending.set(request,{room,timer});
        room.frame.contentWindow.postMessage({type:'jirc-terminal-command',line:'/msg '+args,request},location.origin);
      } else if (command === '/chans' || command === '/list') {
        const {details} = await post('jirc-chans',{});
        if (details.length) writeChannels(details);
        else write('Nessun canale attivo.');
      } else if (command === '/join') {
        const isPublic = /\s+\+public$/i.test(args);
        const label = args.replace(/\s+\+public$/i,'').replace(/^#/,'').trim();
        if (!label || label.includes('#')) { write('Uso: /join NomeCanale oppure /join #NomeCanale'); return; }
        const name = '#' + label;
        const existing = [...rooms].find(([,room]) => room.title.toLowerCase() === name.toLowerCase());
        if (existing && !isPublic) { select(existing[0]); return; }
        const result = await post('jirc-join-channel',{chan:name,public:isPublic});
        if (result.state === 'operator') {
          const url = new URL(endpoint);
          url.searchParams.set('operatore',result.id);
          open(url);
          return;
        }
        if (result.state === 'invite') {
          write('#' + result.chan + ' esiste già ed è a invito.');
          requestInvite(result.chan);
          return;
        }
        const url = new URL(endpoint);
        url.searchParams.set('Chan',result.chan); url.searchParams.set('invito',result.invite);
        if (result.state === 'created') {
          write('Creato #' + result.chan);
        } else {
          const row = document.createElement('div'), entry = document.createElement('button');
          entry.type = 'button'; entry.textContent = '#' + result.chan;
          entry.addEventListener('click',() => open(url,true,'',true));
          row.append(entry,' esiste già ed è pubblico.');
          appendOutput(row);
          if (isPublic) return;
        }
        open(url,true,'',true);
      } else if (['/kick','/op','/ban','/kb','/mute','/unmute','/whois','/permban','/topic'].includes(command)) {
        const candidates = [...rooms.values()].filter(room => room.role);
        const channelStart = args.search(/(?:^|\s)#\S/);
        const target = candidates.map(room => {
          const escaped = room.title.replace(/[.*+?^${}()|[\]\\]/g,'\\$&');
          return {room,match:new RegExp('(?:^|\\s)'+escaped+'(?=\\s|$)','i').exec(args)};
        }).filter(item => item.match?.index === channelStart).sort((a,b) => b.match[0].length-a.match[0].length);
        const first = target[0], next = target[1];
        if (!first || (next && next.match.index === first.match.index && next.match[0].length === first.match[0].length)) {
          write('Indica un solo canale in cui sei connesso: ' + command + ' +nick #chan'); return;
        }
        const {room,match} = first;
        const rest = [args.slice(0,match.index).trimEnd(),args.slice(match.index+match[0].length).trimStart()].filter(Boolean).join(' ');
        const request = crypto.randomUUID();
        const timer = setTimeout(() => { pending.delete(request); write(room.title + ' · Il server non ha risposto.'); },10000);
        pending.set(request,{room,timer});
        room.frame.contentWindow.postMessage({type:'jirc-terminal-command',line:(command+' '+rest).trim(),request},location.origin);
      } else write('Comando Server sconosciuto. Usa /help.');
    } catch (error) { write(({400:'Controlla la sintassi del comando.',403:'Permesso negato.',404:'Destinatario non disponibile.',
      409:'Destinatario ambiguo.',410:'Il canale è chiuso.',451:'Accesso bloccato.'})[error.message] || 'Comando non riuscito.'); }
  }
  commandAssist(get('line'),() => {
    const commands = ['/join ','/chans','/list','/names','/msg ','/help'];
    const connected = [...rooms.values()];
    if (connected.some(room => room.role)) commands.push('/topic ');
    if (connected.some(room => ['admin','operator'].includes(room.role)))
      commands.push('/kick ','/ban ','/kb ','/op ','/mute ','/unmute ');
    if (connected.some(room => room.role === 'admin')) commands.push('/whois ','/permban ');
    if (canReadSupport) commands.push('/ticket ','/srv ','/killchan ');
    return commands;
  });
  get('command').addEventListener('submit',event => {
    event.preventDefault();
    const line = get('line').value.trim();
    if (!line.startsWith('/')) { write('Digita un comando che inizia con /.'); return; }
    event.target.reset();
    execute(line);
  });
  const requested = new URL(location.href);
  try {
    const saved = JSON.parse(sessionStorage.getItem(sessionKey) || '[]');
    for (const url of saved) { try { open(url,false); } catch {} }
  } catch {}
  if (requested.searchParams.has('invito') || requested.searchParams.has('operatore')) {
    try { open(requested,requested.searchParams.has('invito') && !requested.searchParams.has('operatore')); }
    catch { write('Invito non valido.'); }
  } else if (requested.searchParams.has('Chan')) {
    const name = requested.searchParams.get('Chan');
    if (![...rooms.values()].some(item => item.url.searchParams.get('Chan') === name)) {
      write('Per aprire #' + name + ', usa /join #' + name + ' o il suo link di invito.');
    }
  }
  try { nick ||= sessionStorage.getItem('jircnet-nick') || ''; } catch {}
  render();
  refreshNotices();
  if (canReadSupport) refreshSupport();
  refreshOperatorRooms();
  setInterval(refreshOperatorRooms,15000);
  setInterval(() => {
    if (canReadSupport) {
      refreshNotices();
      refreshSupport();
    }
  },4000);
  document.addEventListener('visibilitychange',() => {
    if (!document.hidden) {
      refreshNotices();
      refreshOperatorRooms();
      if (canReadSupport) refreshSupport();
    }
  });
})();
</script></body></html>
