<?php
require_once __DIR__ . '/../inc/auth.php';
header('Content-Type: application/json; charset=utf-8');
echo json_encode([
  'authenticated' => auth_check(),
  'email' => $_SESSION['admin_email'] ?? null,
]);
