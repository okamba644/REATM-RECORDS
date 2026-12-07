<?php
/* Page de diagnostic temporaire — à supprimer une fois le problème résolu. */
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);
header('Content-Type: text/plain; charset=utf-8');

echo "PHP version: " . phpversion() . "\n";
echo "Extensions pdo_mysql present: " . (extension_loaded('pdo_mysql') ? 'OUI' : 'NON') . "\n";

$configPath = __DIR__ . '/inc/config.php';
echo "Fichier inc/config.php existe : " . (file_exists($configPath) ? 'OUI' : 'NON') . "\n";

if (!file_exists($configPath)) {
  echo "=> inc/config.php n'existe pas sur le serveur. C'est la cause probable.\n";
  exit;
}

try {
  $cfg = include $configPath;
  echo "Contenu lu, driver = " . ($cfg['driver'] ?? '(absent)') . "\n";
  echo "db_host = " . ($cfg['db_host'] ?? '(absent)') . "\n";
  echo "db_name = " . ($cfg['db_name'] ?? '(absent)') . "\n";
  echo "db_user = " . ($cfg['db_user'] ?? '(absent)') . "\n";
} catch (Throwable $e) {
  echo "ERREUR en lisant config.php : " . get_class($e) . " : " . $e->getMessage() . "\n";
  exit;
}

try {
  require_once __DIR__ . '/inc/db.php';
  $pdo = reatm_db();
  echo "Connexion à la base : OK\n";
} catch (Throwable $e) {
  echo "ERREUR de connexion à la base : " . get_class($e) . " : " . $e->getMessage() . "\n";
  exit;
}

try {
  $count = $pdo->query('SELECT COUNT(*) FROM store_items')->fetchColumn();
  echo "Table store_items trouvée, $count ligne(s).\n";
} catch (Throwable $e) {
  echo "ERREUR en lisant store_items (la table n'existe peut-être pas encore) : " . get_class($e) . " : " . $e->getMessage() . "\n";
  exit;
}

echo "\nTout fonctionne. Le problème vient d'ailleurs.\n";
