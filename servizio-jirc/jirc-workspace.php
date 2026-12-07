<?php
declare(strict_types=1);
$nonce = base64_encode(random_bytes(18));
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; script-src 'nonce-$nonce'; style-src 'nonce-$nonce'; connect-src 'self'; frame-src 'self'; img-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'");
?><!doctype html>
<html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>jIRCNET · ShiduLab</title><link rel="icon" href="/favicon.ico">
<style nonce="<?=$nonce?>">
:root{color-scheme:dark;font:16px/1.5 system-ui,sans-serif;background:#101719;color:#b8e3dc;--accent:#8ae5e6}
body{margin:0}main{max-width:90rem;margin:auto;padding:.65rem;box-sizing:border-box}
[hidden]{display:none!important}h1,h2{color:var(--accent);margin:.35rem 0}h1{font-size:1.55rem}h2{font-size:1.15rem}
nav{display:flex;gap:.35rem;overflow:auto;padding:.3rem .1rem;margin-bottom:.6rem}nav button{white-space:nowrap}
button,input{font:inherit;color:inherit;background:#17282b;border:1px solid #527c7e;border-radius:.4rem;padding:.45rem .65rem}
button{cursor:pointer}button[aria-selected=true],button:hover{background:#244046;color:var(--accent)}
:focus-visible{outline:2px solid var(--accent);outline-offset:2px}a{color:var(--accent)}
#server{max-width:48rem;padding:1rem;background:#172326;border:1px solid #35565a;border-radius:.6rem}
form{display:flex;gap:.5rem;flex-wrap:wrap;margin:.65rem 0}form input{flex:1;min-width:9rem}
iframe{display:block;width:100%;height:calc(100dvh - 4.5rem);border:0}
#active button{padding:.1rem .5rem}#active li,#joined li{margin:.25rem 0}#status{min-height:1.5em}
</style></head>
<body><main>
<nav id="tabs" role="tablist" aria-label="Server e canali"><button id="serverTab" role="tab" aria-selected="true" aria-controls="server">Server</button></nav>
<section id="server" role="tabpanel" aria-labelledby="serverTab">
<h1>jIRCNET</h1>
<p id="identity">Server jirc.shidulab.org · Scegli un nickname entrando in un canale.</p>
<h2>Stanze aperte</h2><ul id="joined"></ul>
<form id="command"><input id="line" aria-label="Comando Server" placeholder="/chans" required><button>Esegui</button></form>
<ul id="active" aria-label="Canali attivi" hidden></ul>
<form id="create"><input id="title" aria-label="Nome del canale" placeholder="#NomeCanale" maxlength="50" required><button>Crea canale</button></form>
<form id="joinInvite"><input id="invite" type="url" aria-label="Link di invito" placeholder="Incolla un link di invito" required><button>Apri invito</button></form>
<p id="status" role="status"></p><a href="?action=jirc-login">J IRC Operator</a>
</section>
<div id="channels"></div>
</main><script nonce="<?=$nonce?>">
(() => {
  const get = id => document.getElementById(id);
  const endpoint = new URL('index.php',location.href);
  const sessionKey = 'jircnet-workspace-v1';
  const rooms = new Map();
  const status = get('status');
  let selected = 'server', serial = 0, nick = '', bannerTimer, offset = 0;
  const defaultTitle = document.title;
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
    const unread = [...rooms.values()].reduce((total,room) => total + room.unread,0);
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
    get('server').hidden = selected !== 'server';
    get('serverTab').setAttribute('aria-selected',String(selected === 'server'));
    get('identity').textContent = nick ? 'Nick ' + nick + ' · Server jirc.shidulab.org'
      : 'Server jirc.shidulab.org · Scegli un nickname entrando in un canale.';
    const list = [];
    for (const [id,room] of rooms) {
      room.panel.hidden = selected !== id;
      room.button.setAttribute('aria-selected',String(selected === id));
      room.button.textContent = room.title + (room.unread ? ' (' + room.unread + ')' : '');
      room.frame.title = room.title;
      const item = document.createElement('li');
      const link = document.createElement('button');
      link.type = 'button'; link.textContent = room.title;
      link.addEventListener('click',() => select(id));
      item.append(link, ' ' + (room.people.length ? room.people.join(', ') : 'In attesa di ingresso'));
      list.push(item);
    }
    get('joined').replaceChildren(...list);
  }
  function select(id) {
    selected = id;
    const room = rooms.get(id);
    if (room && !document.hidden) room.unread = 0;
    const url = new URL(endpoint);
    url.searchParams.set('action','jirc');
    const chan = room?.url.searchParams.get('Chan');
    if (chan) url.searchParams.set('Chan',chan);
    window.history.replaceState(null,'',url);
    render(); updateTitle();
  }
  function open(raw, focus = true) {
    const incoming = new URL(raw,endpoint);
    const allowedPath = incoming.pathname === endpoint.pathname || incoming.pathname === new URL('invito',endpoint).pathname;
    if (incoming.origin !== endpoint.origin || !allowedPath) throw new Error('Invito non valido');
    const params = incoming.searchParams;
    const admin = params.get('operatore');
    const invite = params.get('invito') || params.get('stanza');
    if (admin ? !/^[a-f0-9]{64}$/.test(admin) : !/^[a-f0-9]{48}$/.test(invite || '')) throw new Error('Invito non valido');
    const id = admin || invite;
    if (rooms.has(id)) { if (focus) select(id); return; }
    const url = new URL(endpoint);
    if (admin) url.searchParams.set('operatore',admin);
    else {
      if (params.get('Chan')) url.searchParams.set('Chan',params.get('Chan'));
      url.searchParams.set('invito',invite);
    }
    const frameUrl = new URL(url);
    frameUrl.searchParams.set('embedded','1');
    const button = document.createElement('button'), panel = document.createElement('section'), frame = document.createElement('iframe');
    button.id = 'channelTab' + ++serial; panel.id = 'channelPanel' + serial;
    button.setAttribute('role','tab'); button.setAttribute('aria-controls',panel.id);
    panel.setAttribute('role','tabpanel'); panel.setAttribute('aria-labelledby',button.id);
    panel.append(frame); get('channels').append(panel); get('tabs').append(button);
    button.addEventListener('click',() => select(id));
    rooms.set(id,{url,frame,panel,button,title:params.get('Chan') ? '#' + params.get('Chan') : 'Canale',people:[],unread:0});
    frame.src = frameUrl.href;
    save();
    if (focus) select(id);
  }
  window.addEventListener('message',event => {
    if (event.origin !== location.origin) return;
    const room = [...rooms.values()].find(item => item.frame.contentWindow === event.source);
    if (!room || !event.data) return;
    const data = event.data;
    if (data.type === 'jirc-members') {
      room.title = data.title; room.people = data.people; nick = data.nick || nick;
    } else if (data.type === 'jirc-closed') {
      room.people = [];
    } else if (data.type === 'jirc-unread' && (document.hidden || rooms.get(selected) !== room)) {
      room.unread += data.count; updateTitle();
    }
    render();
  });
  document.addEventListener('visibilitychange',() => { if (!document.hidden) select(selected); });
  get('serverTab').addEventListener('click',() => select('server'));
  get('tabs').addEventListener('keydown',event => {
    const controls = [...get('tabs').querySelectorAll('[role=tab]')], index = controls.indexOf(event.target);
    const step = event.key === 'ArrowLeft' ? -1 : event.key === 'ArrowRight' ? 1 : 0;
    if (index < 0 || !step) return;
    event.preventDefault();
    const next = controls[(index + step + controls.length) % controls.length];
    next.focus(); next.click();
  });
  get('create').addEventListener('submit',async event => {
    event.preventDefault();
    const button = event.submitter;
    button.disabled = true;
    try {
      const {invite,chan} = await post('jirc-create',{title:get('title').value.trim()});
      const url = new URL(endpoint);
      url.searchParams.set('Chan',chan); url.searchParams.set('invito',invite);
      open(url); event.target.reset(); status.textContent = 'Canale creato.';
    } catch { status.textContent = 'Creazione del canale non riuscita.'; }
    finally { button.disabled = false; }
  });
  get('joinInvite').addEventListener('submit',event => {
    event.preventDefault();
    try { open(get('invite').value.trim()); event.target.reset(); status.textContent = ''; }
    catch { status.textContent = 'Inserisci un link di invito jIRCNET valido.'; }
  });
  get('command').addEventListener('submit',async event => {
    event.preventDefault();
    const line = get('line').value.trim().toLowerCase();
    if (line === '/help') {
      status.textContent = '/chans elenca i canali attivi. Per entrare in un canale, apri il suo invito.';
      return;
    }
    if (line !== '/chans' && line !== '/list') { status.textContent = 'Comando Server sconosciuto. Usa /help.'; return; }
    try {
      const {chans} = await post('jirc-chans',{});
      get('active').replaceChildren(...chans.map(name => {
        const row = document.createElement('li'), button = document.createElement('button');
        button.textContent = name;
        button.addEventListener('click',() => { status.textContent = name + ' è una stanza a invito.'; get('invite').focus(); });
        row.append(button); return row;
      }));
      get('active').hidden = !chans.length;
      status.textContent = chans.length ? 'Canali attivi' : 'Nessun canale attivo.';
      event.target.reset();
    } catch { status.textContent = 'Elenco dei canali non disponibile.'; }
  });
  const requested = new URL(location.href);
  try {
    const saved = JSON.parse(sessionStorage.getItem(sessionKey) || '[]');
    for (const url of saved) { try { open(url,false); } catch {} }
  } catch {}
  if (requested.searchParams.has('invito') || requested.searchParams.has('operatore')) {
    try { open(requested); } catch { status.textContent = 'Invito non valido.'; }
  } else if (requested.searchParams.has('Chan')) {
    const name = requested.searchParams.get('Chan');
    const room = [...rooms].find(([,item]) => item.url.searchParams.get('Chan') === name);
    if (room) select(room[0]);
    else status.textContent = '#' + name + ' è una stanza a invito.';
  }
  render();
})();
</script></body></html>
