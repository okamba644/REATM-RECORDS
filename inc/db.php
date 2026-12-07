<?php
function reatm_config(): array {
  static $cfg = null;
  if ($cfg === null) $cfg = require __DIR__ . '/config.php';
  return $cfg;
}

function reatm_db(): PDO {
  static $pdo = null;
  if ($pdo) return $pdo;
  $cfg = reatm_config();
  $driver = $cfg['driver'] ?? 'mysql';
  if ($driver === 'sqlite') {
    // utilisé uniquement en développement local ; la production (StackCP) utilise mysql.
    $pdo = new PDO('sqlite:' . $cfg['sqlite_path'], null, null, [
      PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    return $pdo;
  }
  $dsn = "mysql:host={$cfg['db_host']};dbname={$cfg['db_name']};charset={$cfg['db_charset']}";
  $pdo = new PDO($dsn, $cfg['db_user'], $cfg['db_pass'], [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);
  return $pdo;
}
