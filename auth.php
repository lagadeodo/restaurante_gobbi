<?php
require_once __DIR__ . '/database.php';
$pdo = database_connection();

const AUTH_REMEMBER_COOKIE = 'restaurantly_remember';
const AUTH_REMEMBER_DURATION = 2592000;

function auth_cookie_options(int $expires): array
{
  $scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
  if (basename($scriptDirectory) === 'forms') {
    $scriptDirectory = dirname($scriptDirectory);
  }
  $path = rtrim($scriptDirectory, '/');

  return [
    'expires' => $expires,
    'path' => $path === '' ? '/' : $path . '/',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
  ];
}

function auth_clear_remember_cookie(): void
{
  setcookie(AUTH_REMEMBER_COOKIE, '', auth_cookie_options(time() - 3600));
  unset($_COOKIE[AUTH_REMEMBER_COOKIE]);
}

function auth_remember_selector(): ?string
{
  $cookie = $_COOKIE[AUTH_REMEMBER_COOKIE] ?? '';

  if (!is_string($cookie) || !preg_match('/\A([a-f0-9]{32}):[a-f0-9]{64}\z/i', $cookie, $matches)) {
    return null;
  }

  return strtolower($matches[1]);
}

function auth_issue_remember_token(PDO $pdo, int $userId): void
{
  $currentSelector = auth_remember_selector();
  if ($currentSelector !== null) {
    $deleteCurrent = $pdo->prepare('DELETE FROM TOKEN_SESSAO WHERE selector = :selector');
    $deleteCurrent->execute(['selector' => $currentSelector]);
  }
  $pdo->exec('DELETE FROM TOKEN_SESSAO WHERE expira_em <= CURRENT_TIMESTAMP');

  $selector = bin2hex(random_bytes(16));
  $validator = bin2hex(random_bytes(32));
  $expiresAt = time() + AUTH_REMEMBER_DURATION;

  $statement = $pdo->prepare("
    INSERT INTO TOKEN_SESSAO (selector, validator_hash, id_utilizador, expira_em)
    VALUES (:selector, :validator_hash, :id_utilizador, :expira_em)
  ");
  $statement->execute([
    'selector' => $selector,
    'validator_hash' => hash('sha256', $validator),
    'id_utilizador' => $userId,
    'expira_em' => gmdate('Y-m-d H:i:s', $expiresAt),
  ]);

  $cookieValue = $selector . ':' . $validator;
  setcookie(AUTH_REMEMBER_COOKIE, $cookieValue, auth_cookie_options($expiresAt));
}

function auth_revoke_remember_token(PDO $pdo): void
{
  $selector = auth_remember_selector();
  if ($selector !== null) {
    $statement = $pdo->prepare('DELETE FROM TOKEN_SESSAO WHERE selector = :selector');
    $statement->execute(['selector' => $selector]);
  }

  auth_clear_remember_cookie();
}

function auth_current_user(PDO $pdo): ?array
{
  if (isset($_SESSION['auth_user']) && is_array($_SESSION['auth_user'])) {
    return $_SESSION['auth_user'];
  }

  $cookie = $_COOKIE[AUTH_REMEMBER_COOKIE] ?? '';
  if (!is_string($cookie) || !preg_match('/\A([a-f0-9]{32}):([a-f0-9]{64})\z/i', $cookie, $matches)) {
    if ($cookie !== '') {
      auth_clear_remember_cookie();
    }
    return null;
  }

  $selector = strtolower($matches[1]);
  $validator = strtolower($matches[2]);
  $now = gmdate('Y-m-d H:i:s');
  $statement = $pdo->prepare("
    SELECT t.validator_hash, u.id_utilizador, u.nome, u.email, u.eh_admin
    FROM TOKEN_SESSAO t
    JOIN UTILIZADOR u ON u.id_utilizador = t.id_utilizador
    WHERE t.selector = :selector AND t.expira_em > :now
  ");
  $statement->execute(['selector' => $selector, 'now' => $now]);
  $user = $statement->fetch();

  if (!$user || !hash_equals($user['validator_hash'], hash('sha256', $validator))) {
    $delete = $pdo->prepare('DELETE FROM TOKEN_SESSAO WHERE selector = :selector');
    $delete->execute(['selector' => $selector]);
    auth_clear_remember_cookie();
    return null;
  }

  session_regenerate_id(true);
  $newValidator = bin2hex(random_bytes(32));
  $expiresAt = time() + AUTH_REMEMBER_DURATION;
  $update = $pdo->prepare("
    UPDATE TOKEN_SESSAO
    SET validator_hash = :validator_hash, expira_em = :expira_em
    WHERE selector = :selector
  ");
  $update->execute([
    'validator_hash' => hash('sha256', $newValidator),
    'expira_em' => gmdate('Y-m-d H:i:s', $expiresAt),
    'selector' => $selector,
  ]);

  $_SESSION['auth_user'] = [
    'id' => (int) $user['id_utilizador'],
    'nome' => $user['nome'],
    'email' => $user['email'],
    'eh_admin' => (int) $user['eh_admin'],
  ];
  setcookie(AUTH_REMEMBER_COOKIE, $selector . ':' . $newValidator, auth_cookie_options($expiresAt));

  return $_SESSION['auth_user'];
}

function auth_csrf_token(): string
{
  if (empty($_SESSION['auth_csrf_token'])) {
    $_SESSION['auth_csrf_token'] = bin2hex(random_bytes(32));
  }

  return $_SESSION['auth_csrf_token'];
}

function auth_end_session(PDO $pdo): void
{
  auth_revoke_remember_token($pdo);
  $_SESSION = [];
  setcookie(session_name(), '', auth_cookie_options(time() - 3600));
  session_destroy();
}

session_name('restaurantly_session');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
$sessionCookieOptions = auth_cookie_options(0);
unset($sessionCookieOptions['expires']);
$sessionCookieOptions['lifetime'] = 0;
session_set_cookie_params($sessionCookieOptions);
session_start();

auth_current_user($pdo);
