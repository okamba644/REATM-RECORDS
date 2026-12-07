<?php
require_once __DIR__ . '/../inc/auth.php';
header('Content-Type: application/json; charset=utf-8');
auth_require();

$pdo = reatm_db();
$action = $_POST['action'] ?? $_GET['action'] ?? 'list';
$myId = (int)$_SESSION['admin_id'];

if ($action === 'list') {
  $rows = $pdo->query('SELECT id, email, created_at FROM admin_users ORDER BY created_at')->fetchAll();
  echo json_encode(['items' => $rows, 'me' => $myId]);
  exit;
}

if ($action === 'change_password') {
  $current = (string)($_POST['current_password'] ?? '');
  $new = (string)($_POST['new_password'] ?? '');
  if (strlen($new) < 8) {
    http_response_code(400);
    echo json_encode(['error' => 'Le nouveau mot de passe doit faire au moins 8 caractères.']);
    exit;
  }
  $stmt = $pdo->prepare('SELECT password_hash FROM admin_users WHERE id=?');
  $stmt->execute([$myId]);
  $hash = $stmt->fetchColumn();
  if (!$hash || !password_verify($current, $hash)) {
    http_response_code(400);
    echo json_encode(['error' => 'Mot de passe actuel incorrect.']);
    exit;
  }
  $stmt = $pdo->prepare('UPDATE admin_users SET password_hash=? WHERE id=?');
  $stmt->execute([password_hash($new, PASSWORD_DEFAULT), $myId]);
  echo json_encode(['ok' => true]);
  exit;
}

if ($action === 'create') {
  $email = trim((string)($_POST['email'] ?? ''));
  $pass = (string)($_POST['password'] ?? '');
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['error' => 'Adresse e-mail invalide.']);
    exit;
  }
  if (strlen($pass) < 8) {
    http_response_code(400);
    echo json_encode(['error' => 'Le mot de passe doit faire au moins 8 caractères.']);
    exit;
  }
  $stmt = $pdo->prepare('SELECT COUNT(*) FROM admin_users WHERE email=?');
  $stmt->execute([$email]);
  if ((int)$stmt->fetchColumn() > 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Cet e-mail a déjà un compte admin.']);
    exit;
  }
  $stmt = $pdo->prepare('INSERT INTO admin_users (email, password_hash) VALUES (?,?)');
  $stmt->execute([$email, password_hash($pass, PASSWORD_DEFAULT)]);
  echo json_encode(['ok' => true, 'id' => (int)$pdo->lastInsertId()]);
  exit;
}

if ($action === 'delete') {
  $id = (int)($_POST['id'] ?? 0);
  if ($id === $myId) {
    http_response_code(400);
    echo json_encode(['error' => 'Tu ne peux pas supprimer ton propre compte.']);
    exit;
  }
  $total = (int)$pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
  if ($total <= 1) {
    http_response_code(400);
    echo json_encode(['error' => 'Impossible de supprimer le dernier compte admin.']);
    exit;
  }
  $stmt = $pdo->prepare('DELETE FROM admin_users WHERE id=?');
  $stmt->execute([$id]);
  echo json_encode(['ok' => true]);
  exit;
}

http_response_code(400);
echo json_encode(['error' => 'Action inconnue.']);
