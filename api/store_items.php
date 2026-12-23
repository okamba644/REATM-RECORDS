<?php
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/upload.php';
header('Content-Type: application/json; charset=utf-8');

$pdo = reatm_db();
$action = $_POST['action'] ?? $_GET['action'] ?? 'list';

function fetch_items(PDO $pdo): array {
  $items = $pdo->query('SELECT * FROM store_items ORDER BY section, ordre, id')->fetchAll();
  if (!$items) return [];
  $ids = array_column($items, 'id');
  $placeholders = implode(',', array_fill(0, count($ids), '?'));
  $stmt = $pdo->prepare("SELECT * FROM store_item_photos WHERE store_item_id IN ($placeholders) ORDER BY position, id");
  $stmt->execute($ids);
  $photosByItem = [];
  $photoIdsByItem = [];
  foreach ($stmt->fetchAll() as $p) {
    $photosByItem[$p['store_item_id']][] = $p['chemin'];
    $photoIdsByItem[$p['store_item_id']][] = (int)$p['id'];
  }
  foreach ($items as &$it) {
    $it['photos'] = $photosByItem[$it['id']] ?? [];
    $it['photo_ids'] = $photoIdsByItem[$it['id']] ?? [];
  }
  return $items;
}

if ($action === 'list') {
  echo json_encode(['items' => fetch_items($pdo)]);
  exit;
}

// déclenché par un clic public sur une fiche (voir store/index.php) : pas
// d'authentification, comme pour "list" — c'est un simple compteur de clics.
if ($action === 'incrementer_vue') {
  $id = (int)($_POST['id'] ?? 0);
  if (!$id) { http_response_code(400); echo json_encode(['error' => 'id manquant.']); exit; }
  $pdo->prepare('UPDATE store_items SET vues = vues + 1 WHERE id=?')->execute([$id]);
  echo json_encode(['ok' => true]);
  exit;
}

// tout le reste nécessite d'être connecté
auth_require();

$ETATS_VALIDES = ['disponible', 'reserve', 'maintenance'];

if ($action === 'create' || $action === 'update') {
  $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
  $section = $_POST['section'] === 'location' ? 'location' : 'achat';
  $nom = trim((string)($_POST['nom'] ?? ''));
  $categorie = trim((string)($_POST['categorie'] ?? ''));
  $reference = trim((string)($_POST['reference'] ?? ''));
  $affichageEntier = !empty($_POST['affichage_entier']) ? 1 : 0;
  $etat = in_array($_POST['etat'] ?? '', $ETATS_VALIDES, true) ? $_POST['etat'] : 'disponible';

  if ($nom === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Le nom est requis.']);
    exit;
  }

  if ($action === 'create') {
    $stmt = $pdo->prepare('SELECT COALESCE(MAX(ordre),-1) FROM store_items WHERE section=?');
    $stmt->execute([$section]);
    $ordre = (int)$stmt->fetchColumn() + 1;
    $stmt = $pdo->prepare('INSERT INTO store_items (section, nom, categorie, reference, affichage_entier, etat, ordre) VALUES (?,?,?,?,?,?,?)');
    $stmt->execute([$section, $nom, $categorie, $reference, $affichageEntier, $etat, $ordre]);
    $id = (int)$pdo->lastInsertId();
  } else {
    if (!$id) { http_response_code(400); echo json_encode(['error' => 'id manquant.']); exit; }
    $stmt = $pdo->prepare('UPDATE store_items SET section=?, nom=?, categorie=?, reference=?, affichage_entier=?, etat=? WHERE id=?');
    $stmt->execute([$section, $nom, $categorie, $reference, $affichageEntier, $etat, $id]);
  }

  // photo de couverture (optionnelle, distincte des « vraies » photos ci-dessous)
  if (!empty($_FILES['couverture']['tmp_name'])) {
    $nouvelleCouverture = reatm_save_upload($_FILES['couverture'], 'store-couverture-' . $id);
    if ($nouvelleCouverture) {
      $stmt = $pdo->prepare('SELECT couverture FROM store_items WHERE id=?');
      $stmt->execute([$id]);
      $ancienneCouverture = $stmt->fetchColumn();
      if ($ancienneCouverture) reatm_delete_upload($ancienneCouverture);
      $pdo->prepare('UPDATE store_items SET couverture=? WHERE id=?')->execute([$nouvelleCouverture, $id]);
    }
  } elseif (!empty($_POST['remove_couverture'])) {
    $stmt = $pdo->prepare('SELECT couverture FROM store_items WHERE id=?');
    $stmt->execute([$id]);
    $ancienneCouverture = $stmt->fetchColumn();
    if ($ancienneCouverture) reatm_delete_upload($ancienneCouverture);
    $pdo->prepare('UPDATE store_items SET couverture=NULL WHERE id=?')->execute([$id]);
  }

  // suppression de photos existantes demandées
  if (!empty($_POST['remove_photo_ids'])) {
    $removeIds = array_map('intval', json_decode($_POST['remove_photo_ids'], true) ?: []);
    if ($removeIds) {
      $placeholders = implode(',', array_fill(0, count($removeIds), '?'));
      $stmt = $pdo->prepare("SELECT chemin FROM store_item_photos WHERE id IN ($placeholders) AND store_item_id = ?");
      $stmt->execute([...$removeIds, $id]);
      foreach ($stmt->fetchAll() as $row) reatm_delete_upload($row['chemin']);
      $stmt = $pdo->prepare("DELETE FROM store_item_photos WHERE id IN ($placeholders) AND store_item_id = ?");
      $stmt->execute([...$removeIds, $id]);
    }
  }

  // ajout des nouvelles photos envoyées
  if (!empty($_FILES['photos'])) {
    $maxPos = (int)$pdo->query("SELECT COALESCE(MAX(position),-1) FROM store_item_photos WHERE store_item_id = $id")->fetchColumn();
    $names = $_FILES['photos']['name'];
    $count = is_array($names) ? count($names) : 0;
    for ($i = 0; $i < $count; $i++) {
      if ($_FILES['photos']['error'][$i] !== UPLOAD_ERR_OK) continue;
      $file = [
        'tmp_name' => $_FILES['photos']['tmp_name'][$i],
        'name' => $_FILES['photos']['name'][$i],
      ];
      $path = reatm_save_upload($file, 'store-' . $id);
      if ($path) {
        $maxPos++;
        $stmt = $pdo->prepare('INSERT INTO store_item_photos (store_item_id, chemin, position) VALUES (?,?,?)');
        $stmt->execute([$id, $path, $maxPos]);
      }
    }
  }

  $stmt = $pdo->prepare('SELECT * FROM store_items WHERE id=?');
  $stmt->execute([$id]);
  $item = $stmt->fetch();
  $stmt = $pdo->prepare('SELECT chemin FROM store_item_photos WHERE store_item_id=? ORDER BY position, id');
  $stmt->execute([$id]);
  $item['photos'] = array_column($stmt->fetchAll(), 'chemin');

  echo json_encode(['ok' => true, 'item' => $item]);
  exit;
}

if ($action === 'delete') {
  $id = (int)($_POST['id'] ?? 0);
  if (!$id) { http_response_code(400); echo json_encode(['error' => 'id manquant.']); exit; }
  $stmt = $pdo->prepare('SELECT couverture FROM store_items WHERE id=?');
  $stmt->execute([$id]);
  $couverture = $stmt->fetchColumn();
  if ($couverture) reatm_delete_upload($couverture);
  $stmt = $pdo->prepare('SELECT chemin FROM store_item_photos WHERE store_item_id=?');
  $stmt->execute([$id]);
  foreach ($stmt->fetchAll() as $row) reatm_delete_upload($row['chemin']);
  $stmt = $pdo->prepare('DELETE FROM store_items WHERE id=?');
  $stmt->execute([$id]);
  echo json_encode(['ok' => true]);
  exit;
}

if ($action === 'reorder') {
  $ids = json_decode($_POST['ids'] ?? '[]', true);
  if (!is_array($ids) || !$ids) { http_response_code(400); echo json_encode(['error' => 'ids manquant.']); exit; }
  $stmt = $pdo->prepare('UPDATE store_items SET ordre=? WHERE id=?');
  foreach ($ids as $pos => $itemId) {
    $stmt->execute([$pos, (int)$itemId]);
  }
  echo json_encode(['ok' => true]);
  exit;
}

if ($action === 'set_etat') {
  $id = (int)($_POST['id'] ?? 0);
  $etat = $_POST['etat'] ?? '';
  if (!$id) { http_response_code(400); echo json_encode(['error' => 'id manquant.']); exit; }
  if (!in_array($etat, $ETATS_VALIDES, true)) { http_response_code(400); echo json_encode(['error' => 'État invalide.']); exit; }
  $stmt = $pdo->prepare('UPDATE store_items SET etat=? WHERE id=?');
  $stmt->execute([$etat, $id]);
  echo json_encode(['ok' => true]);
  exit;
}

http_response_code(400);
echo json_encode(['error' => 'Action inconnue.']);
