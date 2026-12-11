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

header('Content-Type: text/plain; charset=utf-8');
echo "Migration v2 terminée :\n- " . implode("\n- ", $done) . "\n";
