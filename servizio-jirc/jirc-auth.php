<?php
declare(strict_types=1);

const JIRC_SESSION_SECONDS = 3600;

function jircSession(bool $readOnly = false): bool {
    session_name('ShiduJirc');
    return session_start([
        'use_strict_mode'=>1, 'use_only_cookies'=>1, 'cookie_path'=>'/AppArecchio-Connect/',
        'cookie_secure'=>1, 'cookie_httponly'=>1, 'cookie_samesite'=>'Strict',
        'cache_limiter'=>'', 'gc_maxlifetime'=>JIRC_SESSION_SECONDS, 'read_and_close'=>$readOnly
    ]);
}

function jircSignedIn(): bool {
    static $signedIn;
    if ($signedIn !== null) return $signedIn;
    if (!isset($_COOKIE['ShiduJirc']) || !jircSession(true)) return $signedIn = false;
    return $signedIn = ($_SESSION['jirc_until'] ?? 0) > time();
}

function jircLogin(array $body): array {
    $user = $body['user'] ?? null;
    $password = $body['password'] ?? null;
    if (!is_string($user) || !is_string($password) || strlen($user)>128 || strlen($password)>1024) fail(403);
    $file = __DIR__ . '/.apparecchio/operator.php';
    $account = is_file($file) ? require $file : null;
    if (!is_array($account) || !is_string($account['user'] ?? null) || !is_string($account['hash'] ?? null)
        || !password_verify($password,$account['hash']) || !hash_equals($account['user'],$user)) fail(403);
    if (!jircSession() || !session_regenerate_id(true)) fail(503);
    $_SESSION['jirc_until'] = time()+JIRC_SESSION_SECONDS;
    if (!session_write_close()) fail(503);
    return ['ok'=>true];
}

function jircAccount(PDO $db,array $rooms,array $body,int $now): ?array {
    $nick = jircLabel($body['name'] ?? null);
    if ($nick[0] === '+' || strcasecmp($nick,'jircOp') === 0) fail(400);
    $password = $body['password'] ?? null;
    if (!is_string($password) || strlen($password) < 8 || strlen($password) > 72 || str_contains($password,"\0")) fail(422);
    $register = ($body['register'] ?? false) === true;
    $address = digest(jircIp());
    $attempts = historyQuery($db,'SELECT attempts FROM jirc_account_attempts WHERE address=? AND expires>?',[$address,$now])->fetchColumn();
    if ($attempts >= 10) fail(429);
    $fields = $register ? 'id,nick' : 'id,nick,password_hash';
    $account = historyQuery($db,"SELECT $fields FROM jirc_accounts WHERE nick=?",[$nick])->fetch(PDO::FETCH_ASSOC);
    $match = '~^'.preg_quote($nick,'~').'$~iuD';
    if (!$account) {
        foreach ($db->query("SELECT $fields FROM jirc_accounts") as $candidate) {
            if (preg_match($match,$candidate['nick'])) { $account = $candidate; break; }
        }
    }
    if (!$register) {
        if ($account && password_verify($password,$account['password_hash'])) {
            historyQuery($db,'DELETE FROM jirc_account_attempts WHERE address=?',[$address]);
            unset($account['password_hash']);
            return $account;
        }
        historyQuery($db,'DELETE FROM jirc_account_attempts WHERE expires<=?',[$now]);
        historyQuery($db,'INSERT INTO jirc_account_attempts VALUES (?,?,?)
            ON CONFLICT(address) DO UPDATE SET attempts=attempts+1',[$address,1,$now+900000]);
        return null;
    }
    if ($account) fail(409);

    $browser = jircBrowser();
    foreach ($rooms as $room) {
        foreach ($room['members'] as $member) {
            if (jircPresent($member,$now) && preg_match($match,ltrim($member['name'],'@+'))
                && ($browser === '' || ($member['browser'] ?? '') !== $browser)) fail(409);
        }
    }
    historyQuery($db,'INSERT INTO jirc_accounts (nick,password_hash) VALUES (?,?)',
        [$nick,password_hash($password,PASSWORD_DEFAULT)]);
    return ['id'=>(int)$db->lastInsertId(),'nick'=>$nick];
}

function jircLogout(): array {
    if (isset($_COOKIE['ShiduJirc']) && jircSession()) {
        $_SESSION = [];
        session_destroy();
        $params = session_get_cookie_params();
        unset($params['lifetime']);
        $params['expires'] = 1;
        setcookie(session_name(),'', $params);
    }
    return ['ok'=>true];
}

const JIRC_PHONE_SCRIPTS = 'https://www.shidulab.org/panoramio.js https://www.shidulab.org/panoramio-config.js';
const JIRC_PHONE_STYLE = 'https://www.shidulab.org/panoramio.css';

function jircPhone(string $nonce): void {
    ?>
<script type="module" nonce="<?=$nonce?>">
  if (window.top === window.self) {
    await import('https://www.shidulab.org/panoramio.js?v=2.2');
    const phone = document.querySelector('[data-panoramio-host]')?.shadowRoot;
    for (const link of phone?.querySelectorAll('a[href^="http:"], a[href^="https:"]') ?? []) {
      link.target = '_blank';
      link.rel = 'noopener noreferrer';
    }
  }
</script>
    <?php
}

function jircCommandAssistStyle(): void {
    echo <<<'CSS'
.command-assist{position:relative;flex:1;min-width:0}
.command-assist>input,.command-assist>textarea{box-sizing:border-box;width:100%;min-width:0}
.command-suggestions{position:absolute;inset:auto 0 calc(100% + .35rem);z-index:10;max-height:min(14rem,40vh);overflow:auto;background:#132426;border:1px solid #527c7e;border-radius:.4rem;padding:.2rem;box-shadow:0 .4rem 1rem #0008}
.command-suggestions[hidden]{display:none}
.command-suggestions button{display:block;width:100%;text-align:start;background:transparent;color:inherit;border:0;padding:.35rem .5rem;font:inherit;overflow-wrap:anywhere}
.command-suggestions button:hover,.command-suggestions [aria-selected=true]{background:#244046;color:#a6f1ef}
CSS;
}

function jircCommandAssistScript(): void {
    echo <<<'JS'
  let suggestionSerial = 0;
  function commandAssist(field, getCommands) {
    const form = field.form;
    const wrapper = document.createElement('div'), list = document.createElement('div');
    wrapper.className = 'command-assist';
    list.className = 'command-suggestions'; list.id = 'commandSuggestions' + ++suggestionSerial;
    list.setAttribute('role','listbox'); list.setAttribute('aria-label','Suggerimenti dei comandi');
    field.before(wrapper); wrapper.append(field,list);
    field.setAttribute('role','combobox');
    field.setAttribute('aria-autocomplete','list');
    field.setAttribute('aria-controls',list.id);
    let matches = [], selected = -1, historyIndex = 0, draft = '';
    const history = [];
    function close() {
      list.hidden = true;
      field.setAttribute('aria-expanded','false');
      field.removeAttribute('aria-activedescendant');
      selected = -1;
    }
    function fill(value) {
      field.value = value;
      field.focus();
      field.setSelectionRange(value.length,value.length);
      close();
    }
    function show() {
      const prefix = field.value.trimStart();
      if (!/^\/[a-z]*$/i.test(prefix)) { close(); return; }
      matches = getCommands().filter(command => command.toLowerCase().startsWith(prefix.toLowerCase()));
      if (!matches.length) { close(); return; }
      selected = -1;
      field.removeAttribute('aria-activedescendant');
      list.replaceChildren(...matches.map((command,i) => {
        const option = document.createElement('button');
        option.id = list.id + 'Option' + i;
        option.type = 'button'; option.tabIndex = -1;
        option.setAttribute('role','option'); option.setAttribute('aria-selected','false');
        option.textContent = command.trimEnd();
        option.addEventListener('pointerdown',event => event.preventDefault());
        option.addEventListener('click',() => fill(command));
        return option;
      }));
      list.hidden = false;
      field.setAttribute('aria-expanded','true');
    }
    close();
    field.addEventListener('input',show);
    field.addEventListener('focus',show);
    field.addEventListener('blur',close);
    field.addEventListener('keydown',event => {
      if (event.isComposing || event.shiftKey || event.ctrlKey || event.altKey || event.metaKey) return;
      const key = event.key;
      if (!list.hidden && (key === 'Escape' || key === 'Tab' || (key === 'Enter' && selected >= 0))) {
        event.preventDefault(); event.stopImmediatePropagation();
        if (key === 'Escape') close();
        else fill(matches[Math.max(0,selected)]);
        return;
      }
      if (!list.hidden && (key === 'ArrowDown' || (key === 'ArrowUp' && selected >= 0))) {
        event.preventDefault(); event.stopImmediatePropagation();
        selected = (selected + (key === 'ArrowDown' ? 1 : matches.length - 1)) % matches.length;
        [...list.children].forEach((option,i) => option.setAttribute('aria-selected',String(i === selected)));
        const option = list.children[selected];
        field.setAttribute('aria-activedescendant',option.id);
        option.scrollIntoView({block:'nearest'});
        return;
      }
      if (!history.length || (key !== 'ArrowUp' && !(key === 'ArrowDown' && historyIndex < history.length))) return;
      if (field.tagName === 'TEXTAREA' && field.value.includes('\n')) return;
      event.preventDefault(); event.stopImmediatePropagation();
      if (historyIndex === history.length) draft = field.value;
      historyIndex = Math.max(0,Math.min(history.length,historyIndex + (key === 'ArrowUp' ? -1 : 1)));
      fill(historyIndex === history.length ? draft : history[historyIndex]);
    },true);
    form.addEventListener('submit',() => {
      const command = field.value.trim();
      if (command.startsWith('/')) history.push(command);
      historyIndex = history.length;
      draft = '';
      close();
    },true);
  }
JS;
}

function jircLoginPage(): never {
    $nonce = base64_encode(random_bytes(18));
    header('Cache-Control: no-store');
    header('Referrer-Policy: no-referrer');
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; script-src 'nonce-$nonce' " . JIRC_PHONE_SCRIPTS . "; style-src 'nonce-$nonce' " . JIRC_PHONE_STYLE . "; img-src 'self' https://www.shidulab.org; connect-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'none'");
    ?>
<!doctype html>
<html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Accesso J-IRC Operator · ShiduLab</title><link rel="icon" type="image/x-icon" href="/favicon.ico">
<style nonce="<?=$nonce?>">
:root{color-scheme:dark;background:#101719;color:#edf7f2;font:1rem system-ui}main{width:min(27rem,calc(100% - 2rem));margin:3rem auto}
form{display:grid;gap:.45rem;background:#192527;border:1px solid #536961;padding:1rem;border-radius:.6rem}
input,button{font:inherit;padding:.55rem;border-radius:.35rem}button{margin-top:.55rem}a{color:#9aefc3}
</style><?php jircPhone($nonce); ?></head>
<body><main><h1>Accesso J-IRC Operator</h1>
<form id="login">
<label for="user">Nome utente</label><input id="user" autocomplete="username" required maxlength="128" autofocus>
<label for="password">Password</label><input id="password" type="password" autocomplete="current-password" required maxlength="1024">
<button>Accedi</button>
</form>
<p id="status" role="status"></p><a href="?action=jirc">Torna alle stanze</a>
</main><script nonce="<?=$nonce?>">
const form = document.getElementById('login');
const status = document.getElementById('status');
form.addEventListener('submit',async event => {
  event.preventDefault();
  const button = form.querySelector('button');
  const user = document.getElementById('user');
  const password = document.getElementById('password');
  button.disabled = true;
  try {
    const response = await fetch('?action=jirc-login',{method:'POST',
      headers:{'Content-Type':'application/json','X-JIRC':'1'},
      body:JSON.stringify({user:user.value,password:password.value}),signal:AbortSignal.timeout(8000)});
    if (response.status === 403) {
      status.textContent = 'Nome utente o password non validi.';
      password.focus();
      return;
    }
    if (!response.ok) throw new Error();
    location.replace('?action=jirc-operator');
  } catch {
    status.textContent = 'Accesso temporaneamente non disponibile. Riprova.';
  } finally {
    button.disabled = false;
  }
});
</script></body></html>
    <?php
    exit;
}
