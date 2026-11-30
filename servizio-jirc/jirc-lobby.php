<?php
declare(strict_types=1);
$nonce=base64_encode(random_bytes(18));
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; script-src 'nonce-$nonce'; style-src 'nonce-$nonce'; connect-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'");
?><!doctype html>
<html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $operator ? 'J-IRC Operator' : 'Stanze J-IRC' ?> · ShiduLab</title>
<style nonce="<?=$nonce?>">
body{color-scheme:dark;background:#101719;color:#edf7f2;font:1rem system-ui;margin:0}
main{width:min(42rem,calc(100% - 2rem));margin:3rem auto}
form,section{background:#192527;border:1px solid #536961;padding:1rem;border-radius:.6rem;margin:1rem 0}
input,button{font:inherit;padding:.55rem;margin:.3rem 0;max-width:100%}a{color:#9aefc3}
li{margin:.45rem 0}label{display:block}
</style></head><body><main>
<h1><?= $operator ? 'J-IRC Operator' : 'Stanze J-IRC' ?></h1>
<?php if ($operator): ?>
<h2>/server</h2><ul id="rooms"></ul>
<?php else: ?>
<form id="create">
<label for="title">Nome della stanza</label>
<input id="title" maxlength="50" required> <button>Crea</button>
</form>
<section id="invitation" hidden>
<label for="link">Link della stanza</label><input id="link" readonly>
<div><button id="copy" type="button">Copia link</button> <button id="share" type="button" hidden>Condividi</button> <a id="open">Apri stanza</a></div>
</section>
<a href="?action=jirc-operator">J-IRC Operator</a>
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
let signature;
async function refresh() {
  try {
    const {rooms} = await post('jirc-list',{});
    const next = JSON.stringify(rooms);
    if (next !== signature) {
      get('rooms').replaceChildren(...rooms.map(room => {
        const row = document.createElement('li');
        const link = document.createElement('a');
        link.href = roomUrl('operatore',room.id);
        link.textContent = room.title;
        row.append(link, ' · ' + room.people.length + ' online');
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
    const {invite} = await post('jirc-create',{title:get('title').value.trim()});
    field.value = roomUrl('stanza',invite);
    get('open').href = field.value;
    get('invitation').hidden = false;
    statusOutput.textContent = 'Stanza creata.';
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
