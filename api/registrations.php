<?php
require_once __DIR__ . '/../inc/auth.php';
header('Content-Type: application/json; charset=utf-8');

$pdo = reatm_db();
$action = $_POST['action'] ?? $_GET['action'] ?? 'create';

if ($action === 'create') {
  // champ piège anti-robot : un champ caché que seul un bot remplirait
  if (!empty($_POST['site_web'])) { echo json_encode(['ok' => true]); exit; }

  $nom = trim((string)($_POST['nom'] ?? ''));
  $email = trim((string)($_POST['email'] ?? ''));
  $telephone = trim((string)($_POST['telephone'] ?? ''));
  $message = trim((string)($_POST['message'] ?? ''));
  $eventId = !empty($_POST['event_id']) ? (int)$_POST['event_id'] : null;

  if ($nom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['error' => 'Merci de renseigner un nom et un e-mail valide.']);
    exit;
  }

  $stmt = $pdo->prepare('INSERT INTO registrations (event_id, nom, email, telephone, message) VALUES (?,?,?,?,?)');
  $stmt->execute([$eventId, $nom, $email, $telephone, $message]);
  echo json_encode(['ok' => true]);
  exit;
}

// liste et suppression : réservées à l'admin
auth_require();

if ($action === 'list') {
  $rows = $pdo->query(
    'SELECT r.*, e.nom AS event_nom FROM registrations r LEFT JOIN events e ON e.id = r.event_id ORDER BY r.created_at DESC'
  )->fetchAll();
  echo json_encode(['items' => $rows]);
  exit;
}

if ($action === 'delete') {
  $id = (int)($_POST['id'] ?? 0);
  if (!$id) { http_response_code(400); echo json_encode(['error' => 'id manquant.']); exit; }
  $stmt = $pdo->prepare('DELETE FROM registrations WHERE id=?');
  $stmt->execute([$id]);
  echo json_encode(['ok' => true]);
  exit;
}

$STATUTS_VALIDES = ['en_attente', 'confirme', 'annule'];

if ($action === 'update') {
  $id = (int)($_POST['id'] ?? 0);
  $nom = trim((string)($_POST['nom'] ?? ''));
  $email = trim((string)($_POST['email'] ?? ''));
  $telephone = trim((string)($_POST['telephone'] ?? ''));
  $message = trim((string)($_POST['message'] ?? ''));
  $statut = in_array($_POST['statut'] ?? '', $STATUTS_VALIDES, true) ? $_POST['statut'] : 'en_attente';

  if (!$id) { http_response_code(400); echo json_encode(['error' => 'id manquant.']); exit; }
  if ($nom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['error' => 'Merci de renseigner un nom et un e-mail valide.']);
    exit;
  }

  $stmt = $pdo->prepare('UPDATE registrations SET nom=?, email=?, telephone=?, message=?, statut=? WHERE id=?');
  $stmt->execute([$nom, $email, $telephone, $message, $statut, $id]);
  echo json_encode(['ok' => true]);
  exit;
}

if ($action === 'set_statut') {
  $id = (int)($_POST['id'] ?? 0);
  $statut = $_POST['statut'] ?? '';
  if (!$id) { http_response_code(400); echo json_encode(['error' => 'id manquant.']); exit; }
  if (!in_array($statut, $STATUTS_VALIDES, true)) { http_response_code(400); echo json_encode(['error' => 'Statut invalide.']); exit; }
  $stmt = $pdo->prepare('UPDATE registrations SET statut=? WHERE id=?');
  $stmt->execute([$statut, $id]);
  echo json_encode(['ok' => true]);
  exit;
}

http_response_code(400);
echo json_encode(['error' => 'Action inconnue.']);
