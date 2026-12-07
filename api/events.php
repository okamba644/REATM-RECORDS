<?php
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/upload.php';
header('Content-Type: application/json; charset=utf-8');

$pdo = reatm_db();
$action = $_POST['action'] ?? $_GET['action'] ?? 'list';

if ($action === 'list') {
  $items = $pdo->query('SELECT * FROM events ORDER BY ordre, id')->fetchAll();
  echo json_encode(['items' => $items]);
  exit;
}

auth_require();

if ($action === 'create' || $action === 'update') {
  $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
  $nom = trim((string)($_POST['nom'] ?? ''));
  $tagline = trim((string)($_POST['tagline'] ?? ''));
  $description = trim((string)($_POST['description'] ?? ''));
  $etat = trim((string)($_POST['etat'] ?? ''));
  $bouton = trim((string)($_POST['bouton_texte'] ?? 'En savoir plus'));
  $inscriptionActive = !empty($_POST['inscription_active']) ? 1 : 0;

  if ($nom === '') { http_response_code(400); echo json_encode(['error' => 'Le nom est requis.']); exit; }

  $photoPath = null;
  if (!empty($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
    $photoPath = reatm_save_upload($_FILES['photo'], 'event');
  }

  if ($action === 'create') {
    $stmt = $pdo->prepare('INSERT INTO events (nom, tagline, description, etat, bouton_texte, photo, inscription_active) VALUES (?,?,?,?,?,?,?)');
    $stmt->execute([$nom, $tagline, $description, $etat, $bouton, $photoPath ?? '', $inscriptionActive]);
    $id = (int)$pdo->lastInsertId();
  } else {
    if (!$id) { http_response_code(400); echo json_encode(['error' => 'id manquant.']); exit; }
    if ($photoPath) {
      $stmt = $pdo->prepare('SELECT photo FROM events WHERE id=?');
      $stmt->execute([$id]);
      $old = $stmt->fetchColumn();
      if ($old) reatm_delete_upload($old);
      $stmt = $pdo->prepare('UPDATE events SET nom=?, tagline=?, description=?, etat=?, bouton_texte=?, photo=?, inscription_active=? WHERE id=?');
      $stmt->execute([$nom, $tagline, $description, $etat, $bouton, $photoPath, $inscriptionActive, $id]);
    } else {
      $stmt = $pdo->prepare('UPDATE events SET nom=?, tagline=?, description=?, etat=?, bouton_texte=?, inscription_active=? WHERE id=?');
      $stmt->execute([$nom, $tagline, $description, $etat, $bouton, $inscriptionActive, $id]);
    }
  }

  $stmt = $pdo->prepare('SELECT * FROM events WHERE id=?');
  $stmt->execute([$id]);
  echo json_encode(['ok' => true, 'item' => $stmt->fetch()]);
  exit;
}

if ($action === 'delete') {
  $id = (int)($_POST['id'] ?? 0);
  if (!$id) { http_response_code(400); echo json_encode(['error' => 'id manquant.']); exit; }
  $stmt = $pdo->prepare('SELECT photo FROM events WHERE id=?');
  $stmt->execute([$id]);
  $photo = $stmt->fetchColumn();
  if ($photo) reatm_delete_upload($photo);
  $stmt = $pdo->prepare('DELETE FROM events WHERE id=?');
  $stmt->execute([$id]);
  echo json_encode(['ok' => true]);
  exit;
}

http_response_code(400);
echo json_encode(['error' => 'Action inconnue.']);
