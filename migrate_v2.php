<?php
/* Script de migration à usage unique : ajoute les colonnes etat (store_items) et
   statut (registrations, academy_enrollments) à une base déjà en place et déjà
   peuplée, sans toucher aux données existantes. Vérifie chaque colonne avant de
   l'ajouter, donc peut être relancé sans risque. Lancer via navigateur ou en CLI :
     php migrate_v2.php
   À supprimer (ou protéger) du serveur une fois exécuté.
*/
require_once __DIR__ . '/inc/db.php';

$pdo = reatm_db();
$cfg = reatm_config();
$driver = $cfg['driver'] ?? 'mysql';

function column_exists(PDO $pdo, string $driver, string $table, string $column): bool {
  if ($driver === 'sqlite') {
    $stmt = $pdo->query("PRAGMA table_info($table)");
    foreach ($stmt->fetchAll() as $row) if ($row['name'] === $column) return true;
    return false;
  }
  $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?");
  $stmt->execute([$table, $column]);
  return (int)$stmt->fetchColumn() > 0;
}

$done = [];

if (!column_exists($pdo, $driver, 'store_items', 'etat')) {
  $sql = $driver === 'sqlite'
    ? "ALTER TABLE store_items ADD COLUMN etat TEXT DEFAULT 'disponible'"
    : "ALTER TABLE store_items ADD COLUMN etat ENUM('disponible','reserve','maintenance') DEFAULT 'disponible'";
  $pdo->exec($sql);
  $pdo->exec("UPDATE store_items SET etat='disponible' WHERE etat IS NULL");
  $done[] = 'store_items.etat ajoutée.';
} else {
  $done[] = 'store_items.etat existait déjà.';
}

if (!column_exists($pdo, $driver, 'registrations', 'statut')) {
  $sql = $driver === 'sqlite'
    ? "ALTER TABLE registrations ADD COLUMN statut TEXT DEFAULT 'en_attente'"
    : "ALTER TABLE registrations ADD COLUMN statut ENUM('en_attente','confirme','annule') DEFAULT 'en_attente'";
  $pdo->exec($sql);
  $pdo->exec("UPDATE registrations SET statut='en_attente' WHERE statut IS NULL");
  $done[] = 'registrations.statut ajoutée.';
} else {
  $done[] = 'registrations.statut existait déjà.';
}

// academy_enrollments peut ne pas encore exister du tout sur ce serveur :
// on (re)crée la table avec IF NOT EXISTS (inclut déjà statut), inoffensif si elle existe.
$pdo->exec($driver === 'sqlite'
  ? "CREATE TABLE IF NOT EXISTS academy_enrollments (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      prenom TEXT NOT NULL,
      nom TEXT NOT NULL,
      email TEXT NOT NULL,
      telephone TEXT DEFAULT '',
      formation TEXT DEFAULT '',
      duree TEXT DEFAULT '',
      statut TEXT DEFAULT 'en_attente',
      created_at TEXT DEFAULT CURRENT_TIMESTAMP
    )"
  : "CREATE TABLE IF NOT EXISTS academy_enrollments (
      id INT AUTO_INCREMENT PRIMARY KEY,
      prenom VARCHAR(120) NOT NULL,
      nom VARCHAR(120) NOT NULL,
      email VARCHAR(190) NOT NULL,
      telephone VARCHAR(60) DEFAULT '',
      formation VARCHAR(190) DEFAULT '',
      duree VARCHAR(190) DEFAULT '',
      statut ENUM('en_attente','confirme','annule') DEFAULT 'en_attente',
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);
if (!column_exists($pdo, $driver, 'academy_enrollments', 'statut')) {
  $sql = $driver === 'sqlite'
    ? "ALTER TABLE academy_enrollments ADD COLUMN statut TEXT DEFAULT 'en_attente'"
    : "ALTER TABLE academy_enrollments ADD COLUMN statut ENUM('en_attente','confirme','annule') DEFAULT 'en_attente'";
  $pdo->exec($sql);
  $pdo->exec("UPDATE academy_enrollments SET statut='en_attente' WHERE statut IS NULL");
  $done[] = 'academy_enrollments créée/vérifiée, statut ajoutée.';
} else {
  $done[] = 'academy_enrollments.statut existait déjà.';
}

// Mur de photos de la page Production : la table peut ne pas encore exister,
// et si elle est vide on la peuple avec les 15 photos actuellement codées en dur.
$pdo->exec($driver === 'sqlite'
  ? "CREATE TABLE IF NOT EXISTS production_gallery (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      chemin TEXT NOT NULL,
      ordre INTEGER DEFAULT 0,
      created_at TEXT DEFAULT CURRENT_TIMESTAMP
    )"
  : "CREATE TABLE IF NOT EXISTS production_gallery (
      id INT AUTO_INCREMENT PRIMARY KEY,
      chemin VARCHAR(255) NOT NULL,
      ordre INT DEFAULT 0,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);
$galleryCount = (int)$pdo->query('SELECT COUNT(*) FROM production_gallery')->fetchColumn();
if ($galleryCount === 0) {
  $stmt = $pdo->prepare('INSERT INTO production_gallery (chemin, ordre) VALUES (?,?)');
  for ($i = 1; $i <= 15; $i++) {
    $stmt->execute(["assets/ip-photos/ip-$i.webp", $i - 1]);
  }
  $done[] = 'production_gallery créée et peuplée avec les 15 photos existantes.';
} else {
  $done[] = "production_gallery existait déjà ($galleryCount photo(s)).";
}

// Bibliothèque de documents PDF (page bibliotheque) : mêmes principes que
// production_gallery, avec en plus la table des images de l'aperçu feuilleté.
$pdo->exec($driver === 'sqlite'
  ? "CREATE TABLE IF NOT EXISTS bibliotheque_docs (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      titre TEXT NOT NULL,
      auteur TEXT DEFAULT '',
      type TEXT DEFAULT 'accords',
      gamme TEXT DEFAULT '',
      fichier_pdf TEXT NOT NULL,
      vignette TEXT NOT NULL,
      pages INTEGER DEFAULT 1,
      taille_octets INTEGER DEFAULT 0,
      cle TEXT DEFAULT '',
      ordre INTEGER DEFAULT 0,
      created_at TEXT DEFAULT CURRENT_TIMESTAMP,
      updated_at TEXT DEFAULT CURRENT_TIMESTAMP
    )"
  : "CREATE TABLE IF NOT EXISTS bibliotheque_docs (
      id INT AUTO_INCREMENT PRIMARY KEY,
      titre VARCHAR(190) NOT NULL,
      auteur VARCHAR(190) DEFAULT '',
      type ENUM('accords','paroles') DEFAULT 'accords',
      gamme VARCHAR(190) DEFAULT '',
      fichier_pdf VARCHAR(255) NOT NULL,
      vignette VARCHAR(255) NOT NULL,
      pages INT DEFAULT 1,
      taille_octets INT DEFAULT 0,
      cle VARCHAR(255) DEFAULT '',
      ordre INT DEFAULT 0,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);
$pdo->exec($driver === 'sqlite'
  ? "CREATE TABLE IF NOT EXISTS bibliotheque_doc_pages (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      doc_id INTEGER NOT NULL,
      chemin TEXT NOT NULL,
      position INTEGER DEFAULT 0
    )"
  : "CREATE TABLE IF NOT EXISTS bibliotheque_doc_pages (
      id INT AUTO_INCREMENT PRIMARY KEY,
      doc_id INT NOT NULL,
      chemin VARCHAR(255) NOT NULL,
      position INT DEFAULT 0,
      FOREIGN KEY (doc_id) REFERENCES bibliotheque_docs(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);
$bkCount = (int)$pdo->query('SELECT COUNT(*) FROM bibliotheque_docs')->fetchColumn();
if ($bkCount === 0) {
  $docs = [
    ['Ton Nom est Yeshua', 'Hamos Ki-Say', 'accords', 'Gamme Fa', 'ton-nom-est-yeshua-hamos-ki-say', 53060, 1,
      'ton nom est yeshua hamos ki-say kisay accords gamme fa adoration'],
    ["L'entrée du Roi", 'Jonathan C. Gambela', 'accords', 'Gamme Fa', 'l-entree-du-roi-jonathan-c-gambela', 98159, 1,
      "l'entree du roi lentree jonathan c. gambela accords gamme fa louange"],
    ['Yeshua', 'Derek Jones', 'accords', 'Gamme Sol#', 'yeshua-derek-jones', 9893, 1,
      'yeshua derek jones derek-jones accords gamme sol diese sol# alpha omega'],
    ['Paroles — PFR 17 mai', 'Recueil · Roi de gloire, Esprit de Dieu, Rouah Elohim, Sabaoth, Intensifie', 'paroles', 'Recueil', 'paroles-pfr-17-mai', 182647, 2,
      'paroles pfr 17 mai recueil roi de gloire esprit de dieu rouah elohim sabaoth intensifie'],
  ];
  $stmtDoc = $pdo->prepare('INSERT INTO bibliotheque_docs (titre, auteur, type, gamme, fichier_pdf, vignette, pages, taille_octets, cle, ordre) VALUES (?,?,?,?,?,?,?,?,?,?)');
  $stmtPage = $pdo->prepare('INSERT INTO bibliotheque_doc_pages (doc_id, chemin, position) VALUES (?,?,?)');
  foreach ($docs as $i => $d) {
    [$titre, $auteur, $type, $gamme, $slug, $taille, $pages, $cle] = $d;
    $stmtDoc->execute([$titre, $auteur, $type, $gamme, "assets/biblio/$slug.pdf", "assets/biblio/$slug-vignette.jpg", $pages, $taille, $cle, $i]);
    $docId = (int)$pdo->lastInsertId();
    for ($p = 1; $p <= $pages; $p++) {
      $stmtPage->execute([$docId, "assets/biblio/$slug-p-$p.jpg", $p - 1]);
    }
  }
  $done[] = 'bibliotheque_docs créée et peuplée avec les 4 documents existants.';
} else {
  $done[] = "bibliotheque_docs existait déjà ($bkCount document(s)).";
}

// Formation média : les quatre modules « Nos formations en images ».
$pdo->exec($driver === 'sqlite'
  ? "CREATE TABLE IF NOT EXISTS formation_media_modules (
      id INTEGER PRIMARY KEY AUTOINCREMENT,
      titre TEXT NOT NULL,
      description TEXT DEFAULT '',
      photo TEXT NOT NULL,
      ordre INTEGER DEFAULT 0,
      created_at TEXT DEFAULT CURRENT_TIMESTAMP,
      updated_at TEXT DEFAULT CURRENT_TIMESTAMP
    )"
  : "CREATE TABLE IF NOT EXISTS formation_media_modules (
      id INT AUTO_INCREMENT PRIMARY KEY,
      titre VARCHAR(190) NOT NULL,
      description TEXT,
      photo VARCHAR(255) NOT NULL,
      ordre INT DEFAULT 0,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);
$fmCount = (int)$pdo->query('SELECT COUNT(*) FROM formation_media_modules')->fetchColumn();
if ($fmCount === 0) {
  $modules = [
    ['Shooting images', "Formation en 24h : cadrage, réglages, lumière, shooting portrait/produit et tournage vidéo.", 'fm-shooting.webp'],
    ['Traitement photo', "Formation en 18h : correction lumière/couleurs, retouche, détourage, filtres et export réseaux.", 'fm-traitement-photo.webp'],
    ['Design graphique', "Formation en 18h : bases du design, affiches et flyers, identité visuelle, Canva et Photoshop.", 'fm-design-graphic.webp'],
    ['Montage vidéo', "Formation en 20h : découpe et assemblage, transitions, musique et titres, export haute qualité.", 'fm-montage-video.webp'],
  ];
  $stmtFm = $pdo->prepare('INSERT INTO formation_media_modules (titre, description, photo, ordre) VALUES (?,?,?,?)');
  foreach ($modules as $i => $m) {
    $stmtFm->execute([$m[0], $m[1], "assets/formation-media/{$m[2]}", $i]);
  }
  $done[] = 'formation_media_modules créée et peuplée avec les 4 modules existants.';
} else {
  $done[] = "formation_media_modules existait déjà ($fmCount module(s)).";
}

// Store : photo de couverture propre à chaque fiche, distincte des « vraies »
// photos (affichées au clic). Optionnelle : NULL si l'admin n'en choisit pas.
if (!column_exists($pdo, $driver, 'store_items', 'couverture')) {
  $sql = $driver === 'sqlite'
    ? "ALTER TABLE store_items ADD COLUMN couverture TEXT DEFAULT NULL"
    : "ALTER TABLE store_items ADD COLUMN couverture VARCHAR(255) DEFAULT NULL";
  $pdo->exec($sql);
  $done[] = 'store_items.couverture ajoutée.';
} else {
  $done[] = 'store_items.couverture existait déjà.';
}

// Store : compteur de vues réelles (clics), affiché à la place de l'ancien
// badge qui comptait en fait le nombre de photos.
if (!column_exists($pdo, $driver, 'store_items', 'vues')) {
  $pdo->exec("ALTER TABLE store_items ADD COLUMN vues INT DEFAULT 0");
  $pdo->exec("UPDATE store_items SET vues=0 WHERE vues IS NULL");
  $done[] = 'store_items.vues ajoutée.';
} else {
  $done[] = 'store_items.vues existait déjà.';
}

header('Content-Type: text/plain; charset=utf-8');
echo "Migration v2 terminée :\n- " . implode("\n- ", $done) . "\n";
