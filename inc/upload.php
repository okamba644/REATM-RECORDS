<?php
require_once __DIR__ . '/db.php';

/** Redimensionne et enregistre une image téléversée. Renvoie le chemin web relatif, ou null. */
function reatm_save_upload(array $file, string $prefix): ?string {
  if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) return null;
  $info = @getimagesize($file['tmp_name']);
  if (!$info) return null;
  [$w, $h, $type] = $info;

  switch ($type) {
    case IMAGETYPE_JPEG: $src = imagecreatefromjpeg($file['tmp_name']); break;
    case IMAGETYPE_PNG:  $src = imagecreatefrompng($file['tmp_name']); break;
    case IMAGETYPE_WEBP: $src = imagecreatefromwebp($file['tmp_name']); break;
    default: return null;
  }
  if (!$src) return null;

  $maxSide = 1200;
  $ratio = min(1, $maxSide / max($w, $h));
  $nw = max(1, (int) round($w * $ratio));
  $nh = max(1, (int) round($h * $ratio));

  $dst = imagecreatetruecolor($nw, $nh);
  imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

  $cfg = reatm_config();
  if (!is_dir($cfg['upload_dir'])) mkdir($cfg['upload_dir'], 0755, true);

  $safePrefix = preg_replace('/[^a-z0-9\-]/i', '-', $prefix);
  $name = $safePrefix . '-' . bin2hex(random_bytes(4)) . '.jpg';
  $path = rtrim($cfg['upload_dir'], '/') . '/' . $name;
  imagejpeg($dst, $path, 86);

  imagedestroy($src);
  imagedestroy($dst);

  return rtrim($cfg['upload_url'], '/') . '/' . $name;
}

/** Supprime un fichier d'upload si son chemin pointe bien dans le dossier uploads (jamais ailleurs). */
function reatm_delete_upload(?string $webPath): void {
  if (!$webPath) return;
  $cfg = reatm_config();
  $base = basename($webPath);
  $full = rtrim($cfg['upload_dir'], '/') . '/' . $base;
  if (strpos($webPath, $cfg['upload_url']) === 0 && is_file($full)) {
    @unlink($full);
  }
}
