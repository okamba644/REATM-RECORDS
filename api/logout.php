<?php
require_once __DIR__ . '/../inc/auth.php';
header('Content-Type: application/json; charset=utf-8');
auth_logout();
echo json_encode(['ok' => true]);
