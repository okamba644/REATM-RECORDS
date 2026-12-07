<?php
require_once __DIR__ . '/../inc/auth.php';
header('Content-Type: application/json; charset=utf-8');

$pdo = reatm_db();
$action = $_POST['action'] ?? $_GET['action'] ?? 'list';

if ($action === 'list') {
  $items = $pdo->query('SELECT * FROM store_buyback ORDER BY ordre, id')->fetchAll();
  echo json_encode(['items' => $items]);
  exit;
}

auth_require();

if ($action === 'create' || $action === 'update') {
  $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
  $nom = trim((string)($_POST['nom'] ?? ''));
  $icone = trim((string)($_POST['icone'] ?? 'music'));
  if ($nom === '') { http_response_code(400); echo json_encode(['error' => 'Le nom est requis.']); exit; }

  if ($action === 'create') {
    $stmt = $pdo->prepare('INSERT INTO store_buyback (nom, icone) VALUES (?,?)');
    $stmt->execute([$nom, $icone]);
    $id = (int)$pdo->lastInsertId();
  } else {
    if (!$id) { http_response_code(400); echo json_encode(['error' => 'id manquant.']); exit; }
    $stmt = $pdo->prepare('UPDATE store_buyback SET nom=?, icone=? WHERE id=?');
    $stmt->execute([$nom, $icone, $id]);
  }
  echo json_encode(['ok' => true, 'id' => $id]);
  exit;
}

if ($action === 'delete') {
  $id = (int)($_POST['id'] ?? 0);
  if (!$id) { http_response_code(400); echo json_encode(['error' => 'id manquant.']); exit; }
  $stmt = $pdo->prepare('DELETE FROM store_buyback WHERE id=?');
  $stmt->execute([$id]);
  echo json_encode(['ok' => true]);
  exit;
}

http_response_code(400);
echo json_encode(['error' => 'Action inconnue.']);
