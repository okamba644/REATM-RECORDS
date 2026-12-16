<?php
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/upload.php';
header('Content-Type: application/json; charset=utf-8');

$pdo = reatm_db();
$action = $_POST['action'] ?? $_GET['action'] ?? 'list';
$TYPES_VALIDES = ['accords', 'paroles'];

function bk_cle(string $titre, string $auteur, string $gamme, string $type): string {
  $s = mb_strtolower("$titre $auteur $gamme $type", 'UTF-8');
  if (function_exists('transliterator_transliterate')) {
    $s = transliterator_transliterate('Any-Latin; Latin-ASCII', $s);
  } else {
    $s = preg_replace('/[éèêë]/u', 'e', $s);
    $s = preg_replace('/[àâ]/u', 'a', $s);
    $s = preg_replace('/[ùû]/u', 'u', $s);
    $s = preg_replace('/[ôö]/u', 'o', $s);
    $s = preg_replace('/[îï]/u', 'i', $s);
    $s = preg_replace('/ç/u', 'c', $s);
  }
  return trim(preg_replace('/[^a-z0-9\s#]/', ' ', $s));
}

function fetch_docs(PDO $pdo): array {
  $docs = $pdo->query('SELECT * FROM bibliotheque_docs ORDER BY ordre, id')->fetchAll();
  if (!$docs) return [];
  $ids = array_column($docs, 'id');
  $placeholders = implode(',', array_fill(0, count($ids), '?'));
  $stmt = $pdo->prepare("SELECT * FROM bibliotheque_doc_pages WHERE doc_id IN ($placeholders) ORDER BY position, id");
  $stmt->execute($ids);
  $pagesByDoc = [];
  foreach ($stmt->fetchAll() as $p) $pagesByDoc[$p['doc_id']][] = $p['chemin'];
  foreach ($docs as &$d) $d['pages_images'] = $pagesByDoc[$d['id']] ?? [];
  return $docs;
}

if ($action === 'list') {
  echo json_encode(['items' => fetch_docs($pdo)]);
  exit;
}

// ajout, modification et suppression : réservés à l'admin
auth_require();

if ($action === 'create' || $action === 'update') {
  $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
  $titre = trim((string)($_POST['titre'] ?? ''));
  $auteur = trim((string)($_POST['auteur'] ?? ''));
  $type = in_array($_POST['type'] ?? '', $TYPES_VALIDES, true) ? $_POST['type'] : 'accords';
  $gamme = trim((string)($_POST['gamme'] ?? ''));

  if ($titre === '') { http_response_code(400); echo json_encode(['error' => 'Le titre est requis.']); exit; }

  $fichierPdf = null;
  $fichierPdfAbs = null;
  $taille = null;
  $pages = null;
  if (!empty($_FILES['pdf']['tmp_name'])) {
    $fichierPdf = reatm_save_pdf_upload($_FILES['pdf'], 'biblio');
    if (!$fichierPdf) { http_response_code(400); echo json_encode(['error' => 'Le fichier doit être un PDF valide.']); exit; }
    $cfg = reatm_config();
    $fichierPdfAbs = rtrim($cfg['upload_dir'], '/') . '/' . basename($fichierPdf);
    $taille = filesize($fichierPdfAbs) ?: 0;
    $pages = reatm_pdf_page_count($fichierPdfAbs);
  }
  if (!empty($_POST['pages']) && (int)$_POST['pages'] > 0) $pages = (int)$_POST['pages'];

  $vignette = null;
  if (!empty($_FILES['vignette']['tmp_name'])) {
    $vignette = reatm_save_upload($_FILES['vignette'], 'biblio-vignette');
    if (!$vignette) { http_response_code(400); echo json_encode(['error' => 'La vignette doit être une image valide.']); exit; }
  }
  // pas de vignette fournie : on tente une capture automatique de la première page du PDF
  if (!$vignette && $fichierPdfAbs) {
    $vignette = reatm_pdf_first_page_thumbnail($fichierPdfAbs, 'biblio-auto');
  }

  $cle = bk_cle($titre, $auteur, $gamme, $type);

  if ($action === 'create') {
    if (!$fichierPdf) { http_response_code(400); echo json_encode(['error' => 'Le PDF est requis.']); exit; }
    if (!$vignette) { http_response_code(400); echo json_encode(['error' => "Impossible de générer une image de couverture automatiquement depuis ce PDF sur ce serveur : merci d'en fournir une manuellement."]); exit; }
    $maxOrdre = (int)$pdo->query('SELECT COALESCE(MAX(ordre),-1) FROM bibliotheque_docs')->fetchColumn();
    $stmt = $pdo->prepare('INSERT INTO bibliotheque_docs (titre, auteur, type, gamme, fichier_pdf, vignette, pages, taille_octets, cle, ordre) VALUES (?,?,?,?,?,?,?,?,?,?)');
    $stmt->execute([$titre, $auteur, $type, $gamme, $fichierPdf, $vignette, $pages ?: 1, $taille ?: 0, $cle, $maxOrdre + 1]);
    $id = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO bibliotheque_doc_pages (doc_id, chemin, position) VALUES (?,?,0)')->execute([$id, $vignette]);
  } else {
    if (!$id) { http_response_code(400); echo json_encode(['error' => 'id manquant.']); exit; }
    $stmt = $pdo->prepare('SELECT * FROM bibliotheque_docs WHERE id=?');
    $stmt->execute([$id]);
    $existing = $stmt->fetch();
    if (!$existing) { http_response_code(404); echo json_encode(['error' => 'Document introuvable.']); exit; }

    $newFichier = $fichierPdf ?: $existing['fichier_pdf'];
    $newVignette = $vignette ?: $existing['vignette'];
    $newPages = $pages ?: (int)$existing['pages'];
    $newTaille = $taille ?: (int)$existing['taille_octets'];

    $stmt = $pdo->prepare('UPDATE bibliotheque_docs SET titre=?, auteur=?, type=?, gamme=?, fichier_pdf=?, vignette=?, pages=?, taille_octets=?, cle=? WHERE id=?');
    $stmt->execute([$titre, $auteur, $type, $gamme, $newFichier, $newVignette, $newPages, $newTaille, $cle, $id]);

    if ($fichierPdf && $fichierPdf !== $existing['fichier_pdf']) reatm_delete_upload($existing['fichier_pdf']);
    if ($vignette && $vignette !== $existing['vignette']) {
      reatm_delete_upload($existing['vignette']);
      // la nouvelle vignette remplace l'aperçu feuilleté par une page unique
      $pdo->prepare('DELETE FROM bibliotheque_doc_pages WHERE doc_id=?')->execute([$id]);
      $pdo->prepare('INSERT INTO bibliotheque_doc_pages (doc_id, chemin, position) VALUES (?,?,0)')->execute([$id, $vignette]);
    }
  }

  $stmt = $pdo->prepare('SELECT * FROM bibliotheque_docs WHERE id=?');
  $stmt->execute([$id]);
  $item = $stmt->fetch();
  echo json_encode(['ok' => true, 'item' => $item]);
  exit;
}

if ($action === 'delete') {
  $id = (int)($_POST['id'] ?? 0);
  if (!$id) { http_response_code(400); echo json_encode(['error' => 'id manquant.']); exit; }
  $stmt = $pdo->prepare('SELECT fichier_pdf, vignette FROM bibliotheque_docs WHERE id=?');
  $stmt->execute([$id]);
  $row = $stmt->fetch();
  if ($row) {
    reatm_delete_upload($row['fichier_pdf']);
    reatm_delete_upload($row['vignette']);
  }
  $pdo->prepare('DELETE FROM bibliotheque_docs WHERE id=?')->execute([$id]);
  echo json_encode(['ok' => true]);
  exit;
}

http_response_code(400);
echo json_encode(['error' => 'Action inconnue.']);
