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

/** Enregistre un PDF téléversé tel quel (pas d'image à retraiter). Renvoie le chemin web relatif, ou null. */
function reatm_save_pdf_upload(array $file, string $prefix): ?string {
  if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) return null;
  $finfo = @finfo_open(FILEINFO_MIME_TYPE);
  $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : null;
  if ($finfo) finfo_close($finfo);
  if ($mime !== 'application/pdf') return null;

  $cfg = reatm_config();
  if (!is_dir($cfg['upload_dir'])) mkdir($cfg['upload_dir'], 0755, true);

  $safePrefix = preg_replace('/[^a-z0-9\-]/i', '-', $prefix);
  $name = $safePrefix . '-' . bin2hex(random_bytes(4)) . '.pdf';
  $path = rtrim($cfg['upload_dir'], '/') . '/' . $name;
  if (!move_uploaded_file($file['tmp_name'], $path)) return null;

  return rtrim($cfg['upload_url'], '/') . '/' . $name;
}

/**
 * Génère une image de la première page d'un PDF déjà enregistré, pour servir de
 * vignette quand l'admin n'en fournit pas. N'utilise QUE pdftoppm (poppler-utils) :
 * le repli précédent par Imagick/Ghostscript produisait des rendus corrompus (fond
 * noir, texte manquant) sur l'hébergement réel — mieux vaut échouer proprement
 * (et redemander une vignette manuelle) qu'afficher une image cassée. Renvoie le
 * chemin web relatif, ou null si pdftoppm n'est pas disponible ou a échoué.
 */
function reatm_pdf_first_page_thumbnail(string $absolutePdfPath, string $prefix): ?string {
  if (!function_exists('shell_exec')) return null;
  $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));
  if (in_array('shell_exec', $disabled, true)) return null;

  $cfg = reatm_config();
  if (!is_dir($cfg['upload_dir'])) mkdir($cfg['upload_dir'], 0755, true);
  $safePrefix = preg_replace('/[^a-z0-9\-]/i', '-', $prefix);
  $name = $safePrefix . '-' . bin2hex(random_bytes(4));
  $destJpg = rtrim($cfg['upload_dir'], '/') . '/' . $name . '.jpg';
  $destPrefix = rtrim($cfg['upload_dir'], '/') . '/' . $name; // pdftoppm ajoute lui-même .jpg en -singlefile

  $cmd = 'pdftoppm -jpeg -f 1 -l 1 -singlefile -scale-to 1200 -jpegopt quality=86 '
    . escapeshellarg($absolutePdfPath) . ' ' . escapeshellarg($destPrefix) . ' 2>&1';
  @shell_exec($cmd);

  if (!is_file($destJpg) || filesize($destJpg) === 0) return null;
  return rtrim($cfg['upload_url'], '/') . '/' . $name . '.jpg';
}

/** Estimation du nombre de pages d'un PDF (compte les objets /Type /Page). Repli sur 1 si indétectable. */
function reatm_pdf_page_count(string $absolutePath): int {
  $content = @file_get_contents($absolutePath);
  if ($content === false) return 1;
  $count = preg_match_all('/\/Type\s*\/Page(?!s)/', $content);
  return $count > 0 ? $count : 1;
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
