<?php
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/upload.php';
header('Content-Type: application/json; charset=utf-8');

$pdo = reatm_db();
$action = $_POST['action'] ?? $_GET['action'] ?? 'list';

if ($action === 'list') {
  $rows = $pdo->query('SELECT * FROM formation_media_modules ORDER BY ordre, id')->fetchAll();
  echo json_encode(['items' => $rows]);
  exit;
}

// ajout, modification et suppression : réservés à l'admin
auth_require();

if ($action === 'create' || $action === 'update') {
  $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
  $titre = trim((string)($_POST['titre'] ?? ''));
  $description = trim((string)($_POST['description'] ?? ''));

  if ($titre === '') { http_response_code(400); echo json_encode(['error' => 'Le titre est requis.']); exit; }

  $photo = null;
  if (!empty($_FILES['photo']['tmp_name'])) {
    $photo = reatm_save_upload($_FILES['photo'], 'formation-media');
    if (!$photo) { http_response_code(400); echo json_encode(['error' => "L'affiche doit être une image valide."]); exit; }
  }

  if ($action === 'create') {
    if (!$photo) { http_response_code(400); echo json_encode(['error' => "L'affiche est requise."]); exit; }
    $maxOrdre = (int)$pdo->query('SELECT COALESCE(MAX(ordre),-1) FROM formation_media_modules')->fetchColumn();
    $stmt = $pdo->prepare('INSERT INTO formation_media_modules (titre, description, photo, ordre) VALUES (?,?,?,?)');
    $stmt->execute([$titre, $description, $photo, $maxOrdre + 1]);
    $id = (int)$pdo->lastInsertId();
  } else {
    if (!$id) { http_response_code(400); echo json_encode(['error' => 'id manquant.']); exit; }
    $stmt = $pdo->prepare('SELECT photo FROM formation_media_modules WHERE id=?');
    $stmt->execute([$id]);
    $existing = $stmt->fetch();
    if (!$existing) { http_response_code(404); echo json_encode(['error' => 'Module introuvable.']); exit; }
    $newPhoto = $photo ?: $existing['photo'];
    $stmt = $pdo->prepare('UPDATE formation_media_modules SET titre=?, description=?, photo=? WHERE id=?');
    $stmt->execute([$titre, $description, $newPhoto, $id]);
    if ($photo && $photo !== $existing['photo']) reatm_delete_upload($existing['photo']);
  }

  $stmt = $pdo->prepare('SELECT * FROM formation_media_modules WHERE id=?');
  $stmt->execute([$id]);
  echo json_encode(['ok' => true, 'item' => $stmt->fetch()]);
  exit;
}

if ($action === 'delete') {
  $id = (int)($_POST['id'] ?? 0);
  if (!$id) { http_response_code(400); echo json_encode(['error' => 'id manquant.']); exit; }
  $stmt = $pdo->prepare('SELECT photo FROM formation_media_modules WHERE id=?');
  $stmt->execute([$id]);
  $row = $stmt->fetch();
  if ($row) reatm_delete_upload($row['photo']);
  $pdo->prepare('DELETE FROM formation_media_modules WHERE id=?')->execute([$id]);
  echo json_encode(['ok' => true]);
  exit;
}

http_response_code(400);
echo json_encode(['error' => 'Action inconnue.']);
