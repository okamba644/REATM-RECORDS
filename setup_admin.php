<?php
/* Page à usage unique : crée le premier compte admin. Se désactive toute seule
   dès qu'un compte existe déjà. À supprimer du serveur une fois utilisée. */
require_once __DIR__ . '/inc/db.php';

$pdo = reatm_db();
$already = (int)$pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();

$error = '';
$done = false;

if ($already > 0) {
  $error = 'Un compte admin existe déjà. Pour des raisons de sécurité, cette page refuse d’en créer un second. Supprime ce fichier du serveur.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = trim((string)($_POST['email'] ?? ''));
  $pass = (string)($_POST['password'] ?? '');
  $pass2 = (string)($_POST['password2'] ?? '');
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $error = 'Adresse e-mail invalide.';
  } elseif (strlen($pass) < 8) {
    $error = 'Le mot de passe doit faire au moins 8 caractères.';
  } elseif ($pass !== $pass2) {
    $error = 'Les deux mots de passe ne correspondent pas.';
  } else {
    $stmt = $pdo->prepare('INSERT INTO admin_users (email, password_hash) VALUES (?,?)');
    $stmt->execute([$email, password_hash($pass, PASSWORD_DEFAULT)]);
    $done = true;
  }
}
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8"/>
<meta name="robots" content="noindex, nofollow"/>
<title>Créer le compte admin — REATM</title>
<style>
  body{font-family:Arial,sans-serif;background:#0d0d0d;color:#fff;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}
  .card{background:#1a1a1a;padding:36px;border-radius:14px;max-width:380px;width:92vw}
  h1{font-size:20px;margin:0 0 18px}
  label{display:block;font-size:13px;margin:14px 0 6px;color:#bbb}
  input{width:100%;box-sizing:border-box;padding:10px;border-radius:8px;border:1px solid #333;background:#111;color:#fff}
  button{margin-top:20px;width:100%;padding:12px;border:0;border-radius:8px;background:#e11b22;color:#fff;font-weight:700;cursor:pointer}
  .msg{padding:12px;border-radius:8px;margin-bottom:14px;font-size:14px}
  .err{background:rgba(225,27,34,.15);color:#ff8a8f}
  .ok{background:rgba(74,222,128,.15);color:#4ade80}
</style>
</head>
<body>
<div class="card">
  <h1>Créer le compte admin</h1>
  <?php if ($error): ?><div class="msg err"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
  <?php if ($done): ?>
    <div class="msg ok">Compte créé. Tu peux te connecter sur <a style="color:#4ade80" href="admin/index.html">admin/</a>. Supprime maintenant ce fichier (setup_admin.php) du serveur.</div>
  <?php elseif ($already === 0): ?>
  <form method="post">
    <label for="email">E-mail</label>
    <input type="email" id="email" name="email" required/>
    <label for="password">Mot de passe (8 caractères min.)</label>
    <input type="password" id="password" name="password" required minlength="8"/>
    <label for="password2">Confirmer le mot de passe</label>
    <input type="password" id="password2" name="password2" required minlength="8"/>
    <button type="submit">Créer le compte</button>
  </form>
  <?php endif; ?>
</div>
</body>
</html>
