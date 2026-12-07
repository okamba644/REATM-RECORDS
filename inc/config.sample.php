<?php
/* Copier ce fichier en "config.php" (même dossier) directement sur le serveur StackCP,
   et renseigner les vraies valeurs ci-dessous. Ce fichier (config.php) ne doit JAMAIS
   être commité dans git : il est listé dans .gitignore. */
return [
  'db_host'    => 'localhost',
  'db_name'    => 'CHANGE_ME',
  'db_user'    => 'CHANGE_ME',
  'db_pass'    => 'CHANGE_ME',
  'db_charset' => 'utf8mb4',
  'upload_dir' => __DIR__ . '/../assets/uploads',
  'upload_url' => 'assets/uploads',
];
