<?php
require_once __DIR__ . '/../inc/auth.php';
header('Content-Type: application/json; charset=utf-8');

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$email = trim((string)($input['email'] ?? ''));
$password = (string)($input['password'] ?? '');

if ($email === '' || $password === '') {
  http_response_code(400);
  echo json_encode(['error' => 'E-mail et mot de passe requis.']);
  exit;
}

if (!auth_login($email, $password)) {
  http_response_code(401);
  echo json_encode(['error' => 'Identifiants incorrects.']);
  exit;
}

echo json_encode(['ok' => true, 'email' => $_SESSION['admin_email']]);
