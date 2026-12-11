<?php
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/upload.php';
header('Content-Type: application/json; charset=utf-8');

$pdo = reatm_db();
$action = $_POST['action'] ?? $_GET['action'] ?? 'list';

if ($action === 'list') {
  $rows = $pdo->query('SELECT * FROM production_gallery ORDER BY ordre, id')->fetchAll();
  echo json_encode(['items' => $rows]);
  exit;
}

// ajout et suppression : réservés à l'admin
auth_require();

if ($action === 'create') {
  if (empty($_FILES['photos'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Aucune photo reçue.']);
    exit;
  }
  $maxOrdre = (int)$pdo->query('SELECT COALESCE(MAX(ordre),-1) FROM production_gallery')->fetchColumn();
  $added = [];
  $names = $_FILES['photos']['name'];
  $count = is_array($names) ? count($names) : 0;
  for ($i = 0; $i < $count; $i++) {
    if ($_FILES['photos']['error'][$i] !== UPLOAD_ERR_OK) continue;
    $file = ['tmp_name' => $_FILES['photos']['tmp_name'][$i], 'name' => $_FILES['photos']['name'][$i]];
    $path = reatm_save_upload($file, 'prod-gallery');
    if ($path) {
      $maxOrdre++;
      $stmt = $pdo->prepare('INSERT INTO production_gallery (chemin, ordre) VALUES (?,?)');
      $stmt->execute([$path, $maxOrdre]);
      $added[] = ['id' => (int)$pdo->lastInsertId(), 'chemin' => $path, 'ordre' => $maxOrdre];
    }
  }
  if (!$added) { http_response_code(400); echo json_encode(['error' => 'Aucune photo valide.']); exit; }
  echo json_encode(['ok' => true, 'items' => $added]);
  exit;
}

if ($action === 'delete') {
  $id = (int)($_POST['id'] ?? 0);
  if (!$id) { http_response_code(400); echo json_encode(['error' => 'id manquant.']); exit; }
  $stmt = $pdo->prepare('SELECT chemin FROM production_gallery WHERE id=?');
  $stmt->execute([$id]);
  $row = $stmt->fetch();
  if ($row) reatm_delete_upload($row['chemin']);
  $stmt = $pdo->prepare('DELETE FROM production_gallery WHERE id=?');
  $stmt->execute([$id]);
  echo json_encode(['ok' => true]);
  exit;
}

http_response_code(400);
echo json_encode(['error' => 'Action inconnue.']);
