<?php
require_once __DIR__ . '/../inc/auth.php';
header('Content-Type: application/json; charset=utf-8');

$pdo = reatm_db();
$action = $_POST['action'] ?? $_GET['action'] ?? 'create';

if ($action === 'create') {
  // champ piège anti-robot
  if (!empty($_POST['site_web'])) { echo json_encode(['ok' => true]); exit; }

  $prenom = trim((string)($_POST['prenom'] ?? ''));
  $nom = trim((string)($_POST['nom'] ?? ''));
  $email = trim((string)($_POST['email'] ?? ''));
  $telephone = trim((string)($_POST['telephone'] ?? ''));
  $formation = trim((string)($_POST['formation'] ?? ''));
  $duree = trim((string)($_POST['duree'] ?? ''));

  if ($prenom === '' || $nom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['error' => 'Merci de renseigner prénom, nom et un e-mail valide.']);
    exit;
  }

  $stmt = $pdo->prepare('INSERT INTO academy_enrollments (prenom, nom, email, telephone, formation, duree) VALUES (?,?,?,?,?,?)');
  $stmt->execute([$prenom, $nom, $email, $telephone, $formation, $duree]);
  echo json_encode(['ok' => true]);
  exit;
}

auth_require();

if ($action === 'list') {
  $rows = $pdo->query('SELECT * FROM academy_enrollments ORDER BY created_at DESC')->fetchAll();
  echo json_encode(['items' => $rows]);
  exit;
}

if ($action === 'delete') {
  $id = (int)($_POST['id'] ?? 0);
  if (!$id) { http_response_code(400); echo json_encode(['error' => 'id manquant.']); exit; }
  $stmt = $pdo->prepare('DELETE FROM academy_enrollments WHERE id=?');
  $stmt->execute([$id]);
  echo json_encode(['ok' => true]);
  exit;
}

$STATUTS_VALIDES = ['en_attente', 'confirme', 'annule'];

if ($action === 'update') {
  $id = (int)($_POST['id'] ?? 0);
  $prenom = trim((string)($_POST['prenom'] ?? ''));
  $nom = trim((string)($_POST['nom'] ?? ''));
  $email = trim((string)($_POST['email'] ?? ''));
  $telephone = trim((string)($_POST['telephone'] ?? ''));
  $formation = trim((string)($_POST['formation'] ?? ''));
  $duree = trim((string)($_POST['duree'] ?? ''));
  $statut = in_array($_POST['statut'] ?? '', $STATUTS_VALIDES, true) ? $_POST['statut'] : 'en_attente';

  if (!$id) { http_response_code(400); echo json_encode(['error' => 'id manquant.']); exit; }
  if ($prenom === '' || $nom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['error' => 'Merci de renseigner prénom, nom et un e-mail valide.']);
    exit;
  }

  $stmt = $pdo->prepare('UPDATE academy_enrollments SET prenom=?, nom=?, email=?, telephone=?, formation=?, duree=?, statut=? WHERE id=?');
  $stmt->execute([$prenom, $nom, $email, $telephone, $formation, $duree, $statut, $id]);
  echo json_encode(['ok' => true]);
  exit;
}

if ($action === 'set_statut') {
  $id = (int)($_POST['id'] ?? 0);
  $statut = $_POST['statut'] ?? '';
  if (!$id) { http_response_code(400); echo json_encode(['error' => 'id manquant.']); exit; }
  if (!in_array($statut, $STATUTS_VALIDES, true)) { http_response_code(400); echo json_encode(['error' => 'Statut invalide.']); exit; }
  $stmt = $pdo->prepare('UPDATE academy_enrollments SET statut=? WHERE id=?');
  $stmt->execute([$statut, $id]);
  echo json_encode(['ok' => true]);
  exit;
}

http_response_code(400);
echo json_encode(['error' => 'Action inconnue.']);
