<?php
declare(strict_types=1);
$nonce=base64_encode(random_bytes(18));
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; script-src 'nonce-$nonce' " . JIRC_PHONE_SCRIPTS . "; style-src 'nonce-$nonce' " . JIRC_PHONE_STYLE . "; img-src 'self' https://www.shidulab.org; connect-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'");
?><!doctype html>
<html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $operator ? 'J-IRC Operator' : 'Stanze J-IRC' ?> · ShiduLab</title>
<style nonce="<?=$nonce?>">
body{color-scheme:dark;background:#101719;color:#b8e3dc;font:1rem system-ui;margin:0}
main{width:min(42rem,calc(100% - 2rem));margin:3rem auto}
form,section{background:#192527;border:1px solid #536961;padding:1rem;border-radius:.6rem;margin:1rem 0}
input,button{font:inherit;padding:.55rem;margin:.3rem 0;max-width:100%}a{color:#9aefc3}
li{margin:.45rem 0}label{display:block}
#historyRows p{white-space:pre-wrap;overflow-wrap:anywhere;margin:.2rem 0 .8rem}
#historyRows small{color:#b9cfc4}#historyRows li{margin:.7rem 0}
#historyNav{display:flex;flex-wrap:wrap;gap:.5rem;align-items:center}

button,input,textarea,select{font:inherit;color:#b8e3dc;background:#17282b;border:1px solid #527c7e;border-radius:.4rem}
button{appearance:none;background:#8bd5cf;color:#102729;font-weight:650;cursor:pointer}
button:hover:not(:disabled),button[aria-pressed="true"]{background:#a5e3d8;color:#102729}
button:disabled{background:#294447;color:#a6c7c1;cursor:default}
:focus-visible{outline:2px solid #88ded4;outline-offset:3px}
::placeholder{color:#93b5b0}
</style><?php jircPhone($nonce); ?></head><body><main>
<h1><?= $operator ? 'J-IRC Operator' : 'Stanze J-IRC' ?></h1>
<?php if ($operator): ?>
<p><a href="?action=jirc">Apri jIRCNET e assistenza</a> <button id="operatorLogout" type="button">Esci dalla regia</button></p>
<section id="siteBlacklist" aria-labelledby="blacklistTitle">
<h2 id="blacklistTitle">Blacklist del sito</h2>
<form id="blacklistForm"><label for="blockedIp">Indirizzo IP</label>
<input id="blockedIp" maxlength="45" required><button>Blocca IP</button></form>
<ul id="blacklistRows"></ul><p id="blacklistStatus" role="status"></p>
</section>
<h2>/server</h2><ul id="rooms"></ul>
<section aria-labelledby="historyTitle">
<h2 id="historyTitle" tabindex="-1">Storico stanze</h2>
<nav id="historyNav" aria-label="Storico">
<button id="historyBack" type="button" hidden>Tutte le stanze</button>
<button id="historyDays" type="button" hidden>Giornate</button>
<button id="historyMessages" type="button" hidden>Messaggi</button>
<button id="historySessions" type="button" hidden>Presenze e IP</button>
<button id="historyModeration" type="button" hidden>Moderazione</button>
</nav>
<label id="historyDayPicker" hidden>Data dei messaggi <input id="historyDay" type="date"></label>
<p id="historyStatus" role="status"></p>
<ol id="historyRows"></ol>
<button id="historyPrevious" type="button" hidden>Pagina precedente</button>
<button id="historyNext" type="button" hidden>Pagina successiva</button>
</section>
<?php else: ?>
<form id="create">
<label for="title">Nome della stanza</label>
<input id="title" maxlength="50" required> <button>Crea</button>
</form>
<section id="invitation" hidden>
<label for="link">Link della stanza</label><input id="link" readonly>
<div><button id="copy" type="button">Copia link</button> <button id="share" type="button" hidden>Condividi</button> <a id="open">Apri stanza</a></div>
</section>
<a href="?action=jirc-login">J-IRC Operator</a>
<?php endif; ?>
<p id="status" role="status"></p></main>
<script nonce="<?=$nonce?>">
const get = id => document.getElementById(id);
const statusOutput = get('status');
async function post(action, body) {
  const response = await fetch('?action=' + action, {method:'POST', credentials:'same-origin',
    headers:{'Content-Type':'application/json','X-JIRC':'1'},body:JSON.stringify(body),signal:AbortSignal.timeout(8000)});
  if (!response.ok) throw new Error(String(response.status));
  return response.json();
}
function roomUrl(parameter, value) {
  const url = new URL(location.pathname, location.origin);
  url.searchParams.set(parameter, value);
  return url.href;
}
<?php if ($operator): ?>
const blacklistStatus = get('blacklistStatus');
function showBlacklist(ips) {
  get('blacklistRows').replaceChildren(...ips.map(ip => {
    const row = document.createElement('li'), remove = document.createElement('button');
    remove.type = 'button'; remove.textContent = 'Sblocca';
    remove.addEventListener('click',() => editBlacklist(ip,false,remove));
    row.append(ip + ' ',remove);
    return row;
  }));
  blacklistStatus.textContent = ips.length ? ips.length + ' IP bloccati.' : 'Nessun IP bloccato.';
}
async function editBlacklist(ip,blocked,button) {
  button.disabled = true;
  try { showBlacklist((await post('jirc-blacklist-edit',{ip,blocked})).ips); return true; }
  catch { blacklistStatus.textContent = 'Modifica della blacklist non riuscita.'; return false; }
  finally { button.disabled = false; }
}
get('blacklistForm').addEventListener('submit',async event => {
  event.preventDefault();
  if (await editBlacklist(get('blockedIp').value.trim(),true,event.submitter)) event.target.reset();
});
post('jirc-blacklist',{}).then(result => showBlacklist(result.ips))
  .catch(() => { blacklistStatus.textContent = 'Blacklist non disponibile.'; });
get('operatorLogout').addEventListener('click',async () => {
  try {
    await post('jirc-logout',{});
    location.replace('?action=jirc-login');
  } catch {
    statusOutput.textContent = 'Uscita non riuscita. Riprova.';
  }
});
let signature;
const historyTitle = get('historyTitle'), historyStatus = get('historyStatus');
const historyRows = get('historyRows'), previous = get('historyPrevious'), nextPage = get('historyNext');
const views = {days:get('historyDays'),messages:get('historyMessages'),sessions:get('historySessions'),moderation:get('historyModeration')};
const historyDay = get('historyDay');
let archivePage = 0, archiveRoom = null, archiveView = 'days', requestNumber = 0, dayCursors = [];
const dateFormat = new Intl.DateTimeFormat('it-IT',{timeZone:'Europe/Rome',dateStyle:'short',timeStyle:'medium'});
const date = value => value ? dateFormat.format(new Date(Number(value))) : 'orario non disponibile';
function duration(start,end) {
  if (!start || !end) return '';
  const seconds = Math.max(0,Math.floor((end-start)/1000));
  return ' · ' + Math.floor(seconds/3600) + ' h ' + Math.floor(seconds/60)%60 + ' min ' + seconds%60 + ' s';
}
function openArchive(id) {
  archiveRoom = id;
  archiveView = 'days';
  archivePage = 0;
  historyDay.value = '';
  dayCursors = [];
  loadArchive(true);
}
function article(label,body) {
  const item = document.createElement('li');
  const caption = document.createElement('small');
  caption.textContent = label;
  const content = document.createElement('p');
  content.textContent = body;
  item.append(caption, content);
  return item;
}
function archiveLink(room) {
  const link = document.createElement('a');
  const url = new URL(location.href);
  url.searchParams.set('archivio',room.id);
  link.href = url.href;
  link.textContent = room.title;
  link.addEventListener('click',event => {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    openArchive(room.id);
  });
  return link;
}
function archiveRow(row) {
  if (!archiveRoom) {
    const item = document.createElement('li');
    item.append(archiveLink(row),' · ' + row.participants + ' partecipanti · ' + row.messages +
      ' messaggi · Apertura ' + date(row.opened) + ' · Ultima attività ' + date(row.touched));
    return item;
  }
  if (archiveView === 'sessions') {
    const label = row.name + ' · Ingresso ' + date(row.started) + ' · ' +
      (row.online ? 'Online' : 'Uscita ' + date(row.ended || row.last_seen)) +
      duration(row.started,row.ended || row.last_seen);
    return article(label,row.addresses.map(a => a.ip + ' · ' + date(a.first_seen) + ' → ' + date(a.last_seen)).join('\n'));
  }
  if (archiveView === 'days') {
    const item = document.createElement('li'), button = document.createElement('button');
    button.type = 'button';
    button.textContent = row.day.split('-').reverse().join('/');
    button.addEventListener('click',() => {
      historyDay.value = row.day;
      archiveView = 'messages';
      archivePage = 0;
      loadArchive(true);
    });
    item.append(button);
    return item;
  }
  if (archiveView === 'moderation') return article(date(row.stamp),row.actor + ' · ' + row.action + ' · ' + row.target);
  return article(date(row.stamp) + ' · ' + row.sender + ' → ' + (row.private ? row.recipient + ' (privato)' : row.recipient),row.message);
}
async function loadArchive(focus = false) {
  const requested = ++requestNumber;
  previous.disabled = nextPage.disabled = true;
  try {
    const body = {id:archiveRoom,view:archiveView,offset:archivePage*50};
    if (archiveView === 'days' && dayCursors[archivePage]) body.before = dayCursors[archivePage];
    if (archiveView === 'messages' && historyDay.value) body.day = historyDay.value;
    const result = await post('jirc-history',body);
    if (requestNumber !== requested) return;
    historyTitle.textContent = result.room ? 'Storico · ' + result.room.title : 'Storico stanze';
    get('historyBack').hidden = !archiveRoom;
    get('historyDayPicker').hidden = !archiveRoom || archiveView !== 'messages';
    for (const [name,button] of Object.entries(views)) {
      button.hidden = !archiveRoom;
      button.setAttribute('aria-pressed',String(name === archiveView));
    }
    historyRows.replaceChildren(...result.rows.map(archiveRow));
    historyRows.start = archivePage*50+1;
    previous.hidden = archivePage === 0;
    nextPage.hidden = !result.more;
    if (archiveView === 'days' && result.more) dayCursors[archivePage+1] = result.rows.at(-1).start;
    historyStatus.textContent = result.rows.length ? '' : 'Nessuna voce registrata.';
    if (focus) historyTitle.focus();
  } catch {
    if (requestNumber === requested) historyStatus.textContent = 'Storico temporaneamente non disponibile.';
  } finally {
    if (requestNumber === requested) previous.disabled = nextPage.disabled = false;
  }
}
get('historyBack').addEventListener('click',() => openArchive(null));
for (const [name,button] of Object.entries(views)) button.addEventListener('click',() => {
  archiveView = name;
  archivePage = 0;
  loadArchive();
});
historyDay.addEventListener('change',() => {archivePage=0;loadArchive();});
previous.addEventListener('click',() => {archivePage--;loadArchive();});
nextPage.addEventListener('click',() => {archivePage++;loadArchive();});
openArchive(new URL(location.href).searchParams.get('archivio'));
async function refresh() {
  try {
    const {rooms} = await post('jirc-list',{});
    const next = JSON.stringify(rooms);
    if (next !== signature) {
      get('rooms').replaceChildren(...rooms.map(room => {
        const row = document.createElement('li');
        const link = document.createElement('a');
        link.href = roomUrl('operatore',room.id);
        link.textContent = 'Entra';
        const kill = document.createElement('button');
        kill.type = 'button'; kill.textContent = 'KillChan';
        kill.addEventListener('click',async () => {
          if (!confirm('Chiudere definitivamente ' + room.title + '? Lo storico resterà archiviato.')) return;
          kill.disabled = true;
          try { await post('jirc-killchan',{id:room.id,confirm:true}); row.remove(); }
          catch { statusOutput.textContent = 'Chiusura non riuscita.'; kill.disabled = false; }
        });
        row.append(archiveLink(room), ' · ' + room.people.length + ' online · ',link,' ',kill);
        if (room.people.length) row.append(' · ' + room.people.map(person =>
          (person.role === 'member' ? '' : '@') + person.name).join(', '));
        return row;
      }));
      signature = next;
    }
    statusOutput.textContent = rooms.length ? '' : 'Nessuna stanza attiva.';
  } catch {
    statusOutput.textContent = 'Elenco temporaneamente non disponibile.';
  } finally {
    setTimeout(refresh,2000);
  }
}
refresh();
<?php else: ?>
const form = get('create'), field = get('link');
form.addEventListener('submit', async event => {
  event.preventDefault();
  const button = form.querySelector('button');
  button.disabled = true;
  try {
    const {invite, chan, state} = await post('jirc-create',{title:get('title').value.trim()});
    get('invitation').hidden = true;
    if (state === 'invite') {
      statusOutput.textContent = '#' + chan + ' esiste già ed è a invito.';
      return;
    }
    const link = new URL(roomUrl('Chan', chan));
    link.searchParams.set('invito', invite);
    field.value = link.href;
    get('open').href = field.value;
    get('invitation').hidden = false;
    statusOutput.textContent = 'Stanza creata.';
    if (state === 'public') {
      get('invitation').hidden = true;
      const entry = document.createElement('a');
      entry.href = link.href; entry.textContent = '#' + chan;
      statusOutput.replaceChildren(entry,' esiste già ed è pubblico.');
    }
  } catch {
    statusOutput.textContent = 'Creazione non riuscita. Controlla il nome e riprova.';
  } finally {
    button.disabled = false;
  }
});
get('copy').addEventListener('click',async () => {
  field.select();
  try {
    await navigator.clipboard.writeText(field.value);
    statusOutput.textContent = 'Link copiato.';
  } catch {
    statusOutput.textContent = 'Copia il link dal campo selezionato.';
  }
});
if (navigator.share) {
  get('share').hidden = false;
  get('share').addEventListener('click',async () => {
    try { await navigator.share({url:field.value}); }
    catch (error) { if (error.name !== 'AbortError') field.select(); }
  });
}
<?php endif; ?>
</script></body></html>
