<?php
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
  session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
  session_start();
}

function auth_check(): bool {
  return !empty($_SESSION['admin_id']);
}

function auth_require(): void {
  if (!auth_check()) {
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Non authentifié.']);
    exit;
  }
}

function auth_login(string $email, string $password): bool {
  $pdo = reatm_db();
  $stmt = $pdo->prepare('SELECT id, password_hash FROM admin_users WHERE email = ? LIMIT 1');
  $stmt->execute([$email]);
  $row = $stmt->fetch();
  if (!$row || !password_verify($password, $row['password_hash'])) return false;
  session_regenerate_id(true);
  $_SESSION['admin_id'] = $row['id'];
  $_SESSION['admin_email'] = $email;
  return true;
}

function auth_logout(): void {
  $_SESSION = [];
  if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
  }
  session_destroy();
}
