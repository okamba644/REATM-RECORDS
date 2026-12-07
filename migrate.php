<?php
/* Script de migration à usage unique : importe le catalogue Store et l'événement
   actuellement codés en dur dans store/index.html et events/index.html vers la base.
   À exécuter UNE SEULE FOIS après avoir créé les tables (db/schema.sql), puis à
   supprimer (ou au moins protéger) du serveur. Lancer via navigateur ou en CLI :
     php migrate.php
*/
require_once __DIR__ . '/inc/db.php';

$pdo = reatm_db();

$already = (int)$pdo->query('SELECT COUNT(*) FROM store_items')->fetchColumn();
if ($already > 0) {
  die("La table store_items contient déjà $already ligne(s) : migration annulée pour éviter les doublons.\n");
}

$storeItems = [
  ['achat', 'Clavier Casio CTK-2500', 'Claviers', '61 touches, 400 sonorités', false, [
    'assets/vue-casio-ctk2500-1.webp', 'assets/vue-casio-ctk2500-2.webp', 'assets/vue-casio-ctk2500-3.webp',
  ]],
  ['achat', 'Guitare électro-acoustique noire', 'Guitares', 'Pan coupé, préampli', false, [
    'assets/vue-guitare-noire-1.webp', 'assets/vue-guitare-noire-2.webp',
  ]],
  ['location', 'Batterie électronique Alesis', 'Batterie', 'Pads et cymbales, double pédale', false, [
    'assets/vue-batterie-alesis-1.webp', 'assets/vue-batterie-alesis-2.webp',
  ]],
  ['location', 'Guitare électro-acoustique', 'Guitares', 'Finition naturelle, pan coupé', false, [
    'assets/vue-guitare-naturelle-1.webp', 'assets/vue-guitare-naturelle-2.webp',
    'assets/vue-guitare-naturelle-3.webp', 'assets/vue-guitare-naturelle-4.webp',
  ]],
  ['location', 'Guitare Takamine', 'Guitares', 'Électro-acoustique, pan coupé', false, [
    'assets/vue-guitare-takamine-1.webp', 'assets/vue-guitare-takamine-2.webp', 'assets/vue-guitare-takamine-3.webp',
  ]],
  ['location', 'Clavier Yamaha argent', 'Claviers', '61 touches, sur pied', false, [
    'assets/vue-clavier-yamaha-1.webp', 'assets/vue-clavier-yamaha-2.webp', 'assets/vue-clavier-yamaha-3.webp',
  ]],
  ['location', 'Basse électrique', 'Basses', 'Quatre cordes, finition sunburst', false, [
    'assets/vue-basse-1.webp', 'assets/vue-basse-2.webp',
  ]],
  ['location', 'Clavier Yamaha noir', 'Claviers', '61 touches, sur pied', false, [
    'assets/vue-yamaha-noir-1.webp', 'assets/vue-yamaha-noir-2.webp', 'assets/vue-yamaha-noir-3.webp',
  ]],
  ['location', 'Piano Roland XPS-10x Red', 'Claviers', 'Synthétiseur arrangeur, 61 touches', true, [
    'assets/vue-roland-xps10-1.webp', 'assets/vue-roland-xps10-2.webp', 'assets/vue-roland-xps10-3.webp',
  ]],
];

$stmtItem = $pdo->prepare(
  'INSERT INTO store_items (section, nom, categorie, reference, affichage_entier, ordre) VALUES (?,?,?,?,?,?)'
);
$stmtPhoto = $pdo->prepare('INSERT INTO store_item_photos (store_item_id, chemin, position) VALUES (?,?,?)');

$n = 0;
foreach ($storeItems as $i => [$section, $nom, $cat, $ref, $entier, $photos]) {
  $stmtItem->execute([$section, $nom, $cat, $ref, $entier ? 1 : 0, $i]);
  $id = (int)$pdo->lastInsertId();
  foreach ($photos as $pos => $chemin) {
    $stmtPhoto->execute([$id, $chemin, $pos]);
  }
  $n++;
}
echo "store_items : $n ligne(s) importée(s).\n";

$alreadyEvt = (int)$pdo->query('SELECT COUNT(*) FROM events')->fetchColumn();
if ($alreadyEvt === 0) {
  $stmt = $pdo->prepare(
    'INSERT INTO events (nom, tagline, description, etat, bouton_texte, photo, inscription_active, ordre) VALUES (?,?,?,?,?,?,?,?)'
  );
  $stmt->execute([
    'Worship Night', 'REATM RECORDS présente',
    'Une soirée de louange portée par la maison, pensée pour rassembler.',
    'Coming soon : date, lieu et programme à venir.',
    'Être prévenu', 'assets/ev-worship-night.webp', 0, 0,
  ]);
  echo "events : 1 ligne importée.\n";
} else {
  echo "events contient déjà $alreadyEvt ligne(s) : non modifié.\n";
}

echo "Migration terminée.\n";
