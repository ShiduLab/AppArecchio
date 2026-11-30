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

function jircLoginPage(): never {
    $nonce = base64_encode(random_bytes(18));
    header('Cache-Control: no-store');
    header('Referrer-Policy: no-referrer');
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; script-src 'nonce-$nonce'; style-src 'nonce-$nonce'; img-src 'self'; connect-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'none'");
    ?>
<!doctype html>
<html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Accesso J-IRC Operator · ShiduLab</title><link rel="icon" type="image/x-icon" href="/favicon.ico">
<style nonce="<?=$nonce?>">
:root{color-scheme:dark;background:#101719;color:#edf7f2;font:1rem system-ui}main{width:min(27rem,calc(100% - 2rem));margin:3rem auto}
form{display:grid;gap:.45rem;background:#192527;border:1px solid #536961;padding:1rem;border-radius:.6rem}
input,button{font:inherit;padding:.55rem;border-radius:.35rem}button{margin-top:.55rem}a{color:#9aefc3}
</style></head>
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
