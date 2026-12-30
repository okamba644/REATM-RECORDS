<?php
require_once __DIR__ . '/../inc/db.php';
$pdo = reatm_db();
$itemsBySection = ['achat' => [], 'location' => []];
$rows = $pdo->query('SELECT * FROM store_items ORDER BY section, ordre, id')->fetchAll();
$ids = array_column($rows, 'id');
$photosByItem = [];
if ($ids) {
  $ph = implode(',', array_fill(0, count($ids), '?'));
  $stmt = $pdo->prepare("SELECT * FROM store_item_photos WHERE store_item_id IN ($ph) ORDER BY position, id");
  $stmt->execute($ids);
  foreach ($stmt->fetchAll() as $p) $photosByItem[$p['store_item_id']][] = $p['chemin'];
}
foreach ($rows as $r) {
  $r['photos'] = $photosByItem[$r['id']] ?? [];
  $itemsBySection[$r['section']][] = $r;
}

function reatm_wa(string $message): string {
  return 'https://wa.me/212651475341?text=' . rawurlencode($message);
}

/* partage ouvert : pas de numéro précis, la personne choisit à qui l'envoyer */
function reatm_wa_partage(string $message): string {
  return 'https://wa.me/?text=' . rawurlencode($message);
}

function store_card(array $item, int $index): string {
  $nom = htmlspecialchars($item['nom'], ENT_QUOTES, 'UTF-8');
  $cat = htmlspecialchars($item['categorie'], ENT_QUOTES, 'UTF-8');
  $ref = htmlspecialchars($item['reference'], ENT_QUOTES, 'UTF-8');
  $photos = $item['photos'];
  $vuesAttr = htmlspecialchars(implode('|', array_map(fn($p) => '../' . $p, $photos)), ENT_QUOTES, 'UTF-8');
  $couverture = $item['couverture'] ?: ($photos[0] ?? null);
  $firstImg = $couverture ? htmlspecialchars('../' . $couverture, ENT_QUOTES, 'UTF-8') : '';
  $n = count($photos);
  $delay = ($index % 3) * 70;
  $idItem = (int)$item['id'];
  $lien = 'https://reatmrecords.com/store/#produit-' . $idItem;
  $waPartageHref = htmlspecialchars(reatm_wa_partage("Regarde ça sur REATM Store : {$item['nom']}\n{$lien}"), ENT_QUOTES, 'UTF-8');

  if ($item['section'] === 'achat') {
    $a1href = reatm_wa("Bonjour REATM Store, je suis intéressé(e) par : {$item['nom']} (en vente). Est-il encore disponible ?");
    $a1label = 'Acheter';
    $a2href = reatm_wa("Bonjour REATM Store, pouvez-vous me donner le prix de : {$item['nom']} ?");
    $a2label = 'Demander le prix';
  } else {
    $a1href = reatm_wa("Bonjour REATM Store, je souhaite louer : {$item['nom']}. Quelles sont vos disponibilités ?");
    $a1label = 'Louer';
    $a2href = reatm_wa("Bonjour REATM Store, je souhaite un devis pour la location de : {$item['nom']}.");
    $a2label = 'Demander un devis';
  }

  return '<article class="reveal" id="produit-' . $idItem . '" style="--d:' . $delay . 'ms"><div class="shot-wrap"><button class="shot" type="button" data-id="' . $idItem . '" data-nom="' . $nom . '" data-vues="' . $vuesAttr . '" aria-label="Voir les ' . $n . ' photos de ' . $nom . '">'
    . '<img class="im" src="' . $firstImg . '" alt="' . $nom . '" loading="lazy"/>'
    . '<span class="avail">Disponible</span></button>'
    . '<a class="wa-share" href="' . $waPartageHref . '" target="_blank" rel="noopener" aria-label="Partager ' . $nom . ' sur WhatsApp"><svg viewBox="0 0 448 512" aria-hidden="true"><path d="M380.9 97.1C339 55.1 283.2 32 223.9 32c-122.4 0-222 99.6-222 222 0 39.1 10.2 77.3 29.6 111L0 480l117.7-30.9c32.4 17.7 68.9 27 106.1 27h.1c122.3 0 224.1-99.6 224.1-222 0-59.3-25.2-115-67.1-157zm-157 341.6c-33.2 0-65.7-8.9-94-25.7l-6.7-4-69.8 18.3L72 359.2l-4.4-7c-18.5-29.4-28.2-63.3-28.2-98.2 0-101.7 82.8-184.5 184.6-184.5 49.3 0 95.6 19.2 130.4 54.1 34.8 34.9 56.2 81.2 56.1 130.5 0 101.8-84.9 184.6-186.6 184.6zm101.2-138.2c-5.5-2.8-32.8-16.2-37.9-18-5.1-1.9-8.8-2.8-12.5 2.8-3.7 5.6-14.3 18-17.6 21.8-3.2 3.7-6.5 4.2-12 1.4-32.6-16.3-54-29.1-75.5-66-5.7-9.8 5.7-9.1 16.3-30.3 1.8-3.7.9-6.9-.5-9.7-1.4-2.8-12.5-30.1-17.1-41.2-4.5-10.8-9.1-9.3-12.5-9.5-3.2-.2-6.9-.2-10.6-.2-3.7 0-9.7 1.4-14.8 6.9-5.1 5.6-19.4 19-19.4 46.3 0 27.3 19.9 53.7 22.6 57.4 2.8 3.7 39.1 59.7 94.8 83.8 35.2 15.2 49 16.5 66.6 13.9 10.7-1.6 32.8-13.4 37.4-26.4 4.6-13 4.6-24.1 3.2-26.4-1.3-2.5-5-3.9-10.5-6.6z"/></svg></a></div>'
    . '<div class="body"><span class="cat">' . $cat . '</span><h3>' . $nom . '</h3><div class="ref">' . $ref . '</div>'
    . '<div class="acts"><a href="' . htmlspecialchars($a1href, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener">' . $a1label . '</a>'
    . '<a href="' . htmlspecialchars($a2href, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener">' . $a2label . '</a></div></div></article>';
}
?>
<!DOCTYPE html>
<html data-theme="light" data-theme-lock="light" lang="fr">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0, viewport-fit=cover" name="viewport"/>
<meta name="theme-color" content="#ffffff" id="metaTheme"/>
<meta name="description" content="REATM Store : location, achat et vente d'instruments de musique et de matériel de sonorisation."/>
<meta name="keywords" content="achat instruments musique, location matériel sonorisation, vente guitares claviers, store musique Rabat"/>
<link rel="canonical" href="https://reatmrecords.com/store/"/>
<meta property="og:type" content="website"/>
<meta property="og:site_name" content="REATM RECORDS"/>
<meta property="og:title" content="REATM Store | REATM RECORDS"/>
<meta property="og:description" content="REATM Store : location, achat et vente d'instruments de musique et de matériel de sonorisation."/>
<meta property="og:url" content="https://reatmrecords.com/store/"/>
<meta property="og:image" content="https://reatmrecords.com/assets/logo.png"/>
<meta property="og:locale" content="fr_FR"/>
<meta name="twitter:card" content="summary_large_image"/>
<meta name="twitter:title" content="REATM Store | REATM RECORDS"/>
<meta name="twitter:description" content="REATM Store : location, achat et vente d'instruments de musique et de matériel de sonorisation."/>
<meta name="twitter:image" content="https://reatmrecords.com/assets/logo.png"/>
<title>REATM Store | REATM RECORDS</title>
<link rel="icon" href="../assets/mark-store.jpg"/>
<link rel="apple-touch-icon" href="../assets/mark-store.jpg"/>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet"/>
<link href="https://fonts.googleapis.com" rel="preconnect"/>
<link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect"/>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&amp;family=Caveat:wght@500;700&amp;display=swap" rel="stylesheet"/>
<script>document.documentElement.classList.add('js');try{var r=document.documentElement;if(!r.hasAttribute('data-theme-lock')){var t=localStorage.getItem('reatm-theme');if(t){r.setAttribute('data-theme',t);}}}catch(e){}</script>
<link rel="stylesheet" href="../css/reatm.css?v=90"/>
<style>
/* ===== STORE : showroom, blanc, noir, gris. Clean avant tout ===== */
.phero{background:#fff;color:#050505;border-bottom:1px solid #e6e6e6}
html[data-theme="dark"] .phero{background:#0a0a0a;color:#fff;border-bottom-color:#242424}
/* ----- le cadre se partage en deux -----
   La mécanique de la coupe vit dans la feuille partagée (« CADRE EN BIAIS ») ;
   la page n'en règle que les couleurs et l'image. */
.phero{
  --ph-h1:clamp(32px,4.9vw,72px);
  /* la coupe recule : les cinq repères tiennent alors sur une seule ligne */
  --coupe-haut:54vw;--coupe-bas:72vw;
  --ph-col:660px;
  --ph-trait:#111111;
  --ph-encre:#E8E8EA;
  --ph-lien:#E8E8EA;
  --ph-voile:linear-gradient(115deg,rgba(8,8,10,.62) 0%,rgba(8,8,10,.32) 46%,rgba(8,8,10,.58) 100%);
}
/* l'image est en portrait : on la cale sur le mur d'instruments */
.phero-bg{background-image:url('../assets/store-showroom.webp');background-position:center 42%}
@media(max-width:980px){.ph-side{background-image:url('../assets/store-showroom.webp');background-position:center 42%}}
/* sur fond sombre un filet noir disparaîtrait */
html[data-theme="dark"] .phero{--ph-trait:#FFFFFF}
.phero h1{letter-spacing:-3.5px;font-weight:800}
/* serré en grand, desserré en petit : sinon le crénage mange l'espace entre les mots */
@media(max-width:700px){.phero h1{letter-spacing:-1.6px}}
.phero h1 em{color:#8A8A8A}
.phero .sub{color:#5b5b5b}
html[data-theme="dark"] .phero .sub{color:#b4b4b4}
/* les trois rubriques, depuis le cadre */
.st-filters{display:flex;flex-wrap:wrap;gap:8px;margin-top:32px}
.st-filters a{
  font-size:11px;font-weight:700;letter-spacing:1.6px;text-transform:uppercase;
  padding:10px 18px;border-radius:8px;border:1px solid var(--border);color:var(--muted);
  transition:border-color .35s ease,color .35s ease,background-color .35s ease;
}
.st-filters a:hover{background:#111;border-color:#111;color:#fff}
html[data-theme="dark"] .st-filters a:hover{background:#fff;border-color:#fff;color:#050505}
.st-filters a:focus-visible{outline:2px solid var(--text);outline-offset:3px}
/* l'en-tête est fixe : sans cela, le titre visé passerait dessous */
#vente,#location,#achat{scroll-margin-top:86px}

/* ----- le rachat : ce que l'on reprend, et la marche à suivre ----- */
.st-rachat{display:grid;grid-template-columns:1fr 1fr;gap:1px;background:var(--border);
  border:1px solid var(--border);border-radius:18px;overflow:hidden}
.st-rachat article{background:var(--bg);padding:clamp(24px,3vw,38px)}
.st-rachat h3{font-size:clamp(17px,2vw,22px);font-weight:800;letter-spacing:-.6px;margin-bottom:20px}
.rc-liste ul{list-style:none;display:grid;gap:14px}
.rc-liste li{display:flex;align-items:center;gap:14px;font-size:13.6px;line-height:1.6}
.rc-liste li i{
  flex:0 0 38px;width:38px;height:38px;display:grid;place-items:center;border-radius:11px;
  background:var(--bg-alt);color:var(--text);font-size:15px;
}
.rc-pas ol{list-style:none;display:grid;gap:16px;margin-bottom:26px}
.rc-pas li{display:flex;gap:14px;font-size:13.6px;line-height:1.7;color:var(--muted)}
.rc-pas li b{
  flex:0 0 auto;font-size:11px;font-weight:800;letter-spacing:1.4px;color:var(--text);
  padding-top:3px;
}
.rc-pas .btn-acc{background:#111;color:#fff}
html[data-theme="dark"] .rc-pas .btn-acc{background:#fff;color:#050505}
.rc-pas .btn-acc:hover{box-shadow:0 16px 34px rgba(0,0,0,.18)}

/* fiches produit */
.prod{display:grid;grid-template-columns:repeat(4,1fr);gap:clamp(12px,1.4vw,20px)}
/* la grille suit le nombre de fiches : trois en vente, cinq en location */
/* deux fiches seulement : sans plafond elles s'étireraient sur toute la
   largeur, deux fois plus larges que celles de la location */
#achat .prod{grid-template-columns:repeat(2,minmax(240px,436px));justify-content:start}
#location .prod{grid-template-columns:repeat(3,1fr)}
.prod article{
  border:1px solid var(--border);border-radius:16px;overflow:hidden;background:var(--card);
  display:flex;flex-direction:column;
  transition:transform .5s cubic-bezier(.16,1,.3,1),border-color .4s ease,box-shadow .5s ease;
}
.prod article:hover{transform:translateY(-8px);border-color:var(--text);box-shadow:0 22px 46px rgba(0,0,0,.1)}
html[data-theme="dark"] .prod article:hover{box-shadow:0 22px 46px rgba(0,0,0,.6)}
/* la photo garde ses proportions naturelles : la carte s'adapte à elle,
   jamais l'inverse, pour qu'on voie toujours le contenu en entier */
.prod .shot-wrap{position:relative}
.prod .shot{position:relative;overflow:hidden;background:var(--bg-alt);
  display:block;width:100%;padding:0;border:0;font:inherit;color:inherit;text-align:left}
.prod .shot .im{display:block;width:100%;height:auto;
  transition:transform .9s cubic-bezier(.16,1,.3,1)}
.prod article:hover .shot .im{transform:scale(1.09) rotate(-1.2deg)}
.prod .avail{
  position:absolute;left:12px;top:12px;z-index:2;font-size:9.5px;font-weight:700;letter-spacing:1.4px;text-transform:uppercase;
  padding:6px 11px;border-radius:6px;background:rgba(255,255,255,.94);color:#050505;
}
.prod .avail.soon{background:#111;color:#fff}
.prod .wa-share{
  position:absolute;right:12px;top:12px;z-index:2;width:32px;height:32px;border-radius:50%;
  display:flex;align-items:center;justify-content:center;background:#25D366;
  box-shadow:0 4px 10px rgba(0,0,0,.25);transition:transform .25s ease;
}
.prod .wa-share:hover{transform:scale(1.1)}
.prod .wa-share svg{width:16px;height:16px;fill:#fff}
.prod .body{padding:18px 18px 20px;display:flex;flex-direction:column;flex:1}
.prod .cat{font-size:10px;font-weight:700;letter-spacing:1.8px;text-transform:uppercase;color:var(--muted);margin-bottom:9px}
.prod h3{font-size:15.5px;font-weight:700;line-height:1.35;margin-bottom:6px}
.prod .ref{font-size:12px;color:var(--muted);margin-bottom:14px}
/* les actions n'apparaissent qu'au survol : le catalogue reste calme */
.prod .acts{display:flex;gap:8px;margin-top:auto;opacity:0;transform:translateY(8px);
  transition:opacity .4s ease,transform .5s cubic-bezier(.16,1,.3,1)}
.prod article:hover .acts{opacity:1;transform:none}
.prod .acts a{
  flex:1;text-align:center;font-size:11px;font-weight:700;letter-spacing:1.2px;text-transform:uppercase;
  padding:10px 8px;border-radius:8px;border:1px solid var(--border);
  transition:background-color .3s ease,color .3s ease,border-color .3s ease;
}
.prod .acts a:first-child{background:#111;border-color:#111;color:#fff}
html[data-theme="dark"] .prod .acts a:first-child{background:#fff;border-color:#fff;color:#050505}
.prod .acts a:last-child:hover{border-color:var(--text)}
@media(hover:none){.prod .acts{opacity:1;transform:none}}

.st-cta{background:#111;color:#fff}
html[data-theme="dark"] .st-cta{background:#fff;color:#050505}
.st-cta .btn-acc{background:#fff;color:#111}
html[data-theme="dark"] .st-cta .btn-acc{background:#111;color:#fff}
@media(max-width:1080px){.prod,#achat .prod,#location .prod{grid-template-columns:repeat(2,1fr)}}
@media(max-width:860px){.st-rachat{grid-template-columns:1fr}}
@media(max-width:700px){.prod,#achat .prod,#location .prod{grid-template-columns:1fr}}
</style>
</head>
<body data-entity="store" style="--veil-in:#111111">
<div class="veil-in" aria-hidden="true"></div>
<div class="veil" aria-hidden="true"></div>
<svg xmlns="http://www.w3.org/2000/svg" style="position:absolute;width:0;height:0;overflow:hidden" aria-hidden="true" focusable="false">
<symbol id="ic-ig" viewBox="0 0 24 24"><path d="M12 0C8.74 0 8.333.015 7.053.072 5.775.132 4.905.333 4.14.63c-.789.306-1.459.717-2.126 1.384S.935 3.35.63 4.14C.333 4.905.131 5.775.072 7.053.012 8.333 0 8.74 0 12s.015 3.667.072 4.947c.06 1.277.261 2.148.558 2.913.306.788.717 1.459 1.384 2.126.667.666 1.336 1.079 2.126 1.384.766.296 1.636.499 2.913.558C8.333 23.988 8.74 24 12 24s3.667-.015 4.947-.072c1.277-.06 2.148-.262 2.913-.558.788-.306 1.459-.718 2.126-1.384.666-.667 1.079-1.335 1.384-2.126.296-.765.499-1.636.558-2.913.06-1.28.072-1.687.072-4.947s-.015-3.667-.072-4.947c-.06-1.277-.262-2.149-.558-2.913-.306-.789-.718-1.459-1.384-2.126C21.319 1.347 20.651.935 19.86.63c-.765-.297-1.636-.499-2.913-.558C15.667.012 15.26 0 12 0zm0 2.16c3.203 0 3.585.016 4.85.071 1.17.055 1.805.249 2.227.415.562.217.96.477 1.382.896.419.42.679.819.896 1.381.164.422.36 1.057.413 2.227.057 1.266.07 1.646.07 4.85s-.015 3.585-.074 4.85c-.061 1.17-.256 1.805-.421 2.227-.224.562-.479.96-.899 1.382-.419.419-.824.679-1.38.896-.42.164-1.065.36-2.235.413-1.274.057-1.649.07-4.859.07-3.211 0-3.586-.015-4.859-.074-1.171-.061-1.816-.256-2.236-.421-.569-.224-.96-.479-1.379-.899-.421-.419-.69-.824-.9-1.38-.165-.42-.359-1.065-.42-2.235-.045-1.26-.061-1.649-.061-4.844 0-3.196.016-3.586.061-4.861.061-1.17.255-1.814.42-2.234.21-.57.479-.96.9-1.381.419-.419.81-.689 1.379-.898.42-.166 1.051-.361 2.221-.421 1.275-.045 1.65-.06 4.859-.06z"/><path d="M12 5.838a6.162 6.162 0 1 0 0 12.324 6.162 6.162 0 0 0 0-12.324zM12 16a4 4 0 1 1 0-8 4 4 0 0 1 0 8z"/><circle cx="18.406" cy="5.594" r="1.44"/></symbol>
<symbol id="ic-wa" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 0 0-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/><path d="M20.463 3.488A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413zm-8.412 18.297h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884z"/></symbol><symbol id="ic-yt" viewBox="0 0 24 24"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.546 15.568V8.432L15.818 12l-6.272 3.568z"/></symbol><symbol id="ic-fb" viewBox="0 0 24 24"><path d="M22.675 0H1.325C.593 0 0 .593 0 1.325v21.351C0 23.407.593 24 1.325 24h11.495v-9.294H9.692v-3.622h3.128V8.413c0-3.1 1.893-4.788 4.659-4.788 1.325 0 2.464.099 2.796.143v3.24h-1.92c-1.504 0-1.795.715-1.795 1.763v2.313h3.587l-.467 3.622h-3.12V24h6.116c.73 0 1.323-.593 1.323-1.325V1.325C24 .593 23.407 0 22.675 0z"/></symbol>
<symbol id="ic-moon" viewBox="0 0 24 24"><path d="M21.64 13a1 1 0 0 0-1.05-.14 8.05 8.05 0 0 1-3.37.73 8.15 8.15 0 0 1-8.14-8.1 8.6 8.6 0 0 1 .25-2A1 1 0 0 0 8 2.36a10.14 10.14 0 1 0 14 11.69 1 1 0 0 0-.36-1.05z"/></symbol>
<symbol id="ic-sun" viewBox="0 0 24 24"><path d="M12 17a5 5 0 1 1 0-10 5 5 0 0 1 0 10zm0-2a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM11 1h2v3h-2V1zm0 19h2v3h-2v-3zM3.5 4.9l1.4-1.4 2.1 2.1-1.4 1.4-2.1-2.1zM17 18.4l1.4-1.4 2.1 2.1-1.4 1.4-2.1-2.1zM1 11h3v2H1v-2zm19 0h3v2h-3v-2zM4.9 20.5l-1.4-1.4 2.1-2.1 1.4 1.4-2.1 2.1zM18.4 7l-1.4-1.4 2.1-2.1 1.4 1.4L18.4 7z"/></symbol>
</svg>

<!-- ======================= HEADER ======================= -->
<header id="header">
<div class="wrap nav">
<a class="brand" href="../" aria-label="REATM RECORDS, accueil" style="--lm:46px">
<span class="brand-mark"></span>
<span class="brand-txt"><span class="n1">REATM</span><span class="n2">STORE</span></span>
</a>
<ul class="menu">
<li><a href="../">Accueil</a></li>
<li><a href="../maison/">Nos services</a></li>
<li><a href="../academy/">Academy</a></li>
<li><a href="../studio/">Studio</a></li>
<li><a href="../production/">Production</a></li>
<li><a class="active" aria-current="page" href="../store/">Store</a></li>
<li><a href="../events/">Events</a></li>
<li><a href="../#contact">Contact</a></li>
</ul>
<div class="hdr-actions">
<button class="icon-btn" id="themeToggle" title="Changer de thème" aria-label="Changer de thème"><svg class="ic" id="themeIcon"><use href="#ic-moon"></use></svg></button>
<a class="icon-btn hide-md" href="https://www.instagram.com/r_e_a_t_m/" target="_blank" rel="noopener noreferrer" aria-label="Instagram"><svg class="ic"><use href="#ic-ig"></use></svg></a>
<a class="icon-btn hide-md" href="https://wa.me/212651475341" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp"><svg class="ic"><use href="#ic-wa"></use></svg></a>
<a class="icon-btn hide-md" href="https://youtube.com/@reatm?si=OtFXyGuiB8lfTav0" target="_blank" rel="noopener noreferrer" aria-label="YouTube"><svg class="ic"><use href="#ic-yt"></use></svg></a>
<a class="icon-btn hide-md" href="https://www.facebook.com/share/1E8rqPA6BC/" target="_blank" rel="noopener noreferrer" aria-label="Facebook"><svg class="ic"><use href="#ic-fb"></use></svg></a>
<a class="hdr-cta hide-md" href="../#contact">Nous contacter <i class="fas fa-arrow-right"></i></a>
<button class="burger" id="burger" aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="mobileNav">
<span class="burger-box"><span class="burger-line"></span><span class="burger-line"></span><span class="burger-line"></span></span>
</button>
</div>
</div>
</header>


<!-- ======================= MENU MOBILE (plein écran) ======================= -->
<aside class="mobile-nav" id="mobileNav" aria-hidden="true" aria-label="Menu principal">
<div class="mnav-inner">
<span class="mnav-label">Menu</span>
<ul class="mnav-list">
<li style="--i:0"><a href="../"><span>Accueil</span><span class="num">01</span></a></li>
<li style="--i:1"><a href="../maison/"><span>Nos services</span><span class="num">02</span></a></li>
<li style="--i:2"><a href="../academy/"><span>Academy</span><span class="num">03</span></a></li>
<li style="--i:3"><a href="../studio/"><span>Studio</span><span class="num">04</span></a></li>
<li style="--i:4"><a href="../production/"><span>Production</span><span class="num">05</span></a></li>
<li style="--i:5"><a class="active" aria-current="page" href="../store/"><span>Store</span><span class="num">06</span></a></li>
<li style="--i:6"><a href="../events/"><span>Events</span><span class="num">07</span></a></li>
<li style="--i:7"><a href="../#contact"><span>Contact</span><span class="num">08</span></a></li>
</ul>
<div class="mnav-foot">
<div class="mnav-soc">
<a href="https://www.instagram.com/r_e_a_t_m/" target="_blank" rel="noopener noreferrer" aria-label="Instagram"><svg class="ic"><use href="#ic-ig"></use></svg></a>
<a href="https://wa.me/212651475341" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp"><svg class="ic"><use href="#ic-wa"></use></svg></a>
<a href="https://youtube.com/@reatm?si=OtFXyGuiB8lfTav0" target="_blank" rel="noopener noreferrer" aria-label="YouTube"><svg class="ic"><use href="#ic-yt"></use></svg></a>
<a href="https://www.facebook.com/share/1E8rqPA6BC/" target="_blank" rel="noopener noreferrer" aria-label="Facebook"><svg class="ic"><use href="#ic-fb"></use></svg></a>
</div>
<a class="btn btn-red" href="../#contact">Nous contacter <i class="fas fa-arrow-right"></i></a>
<div class="mnav-contact">
<div><i class="fas fa-phone-alt"></i><a href="tel:+212651475341">+212 06 51 47 53 41</a></div>
<div><i class="fas fa-envelope"></i><a href="mailto:Contact.reatm@gmail.com">Contact.reatm@gmail.com</a></div>
</div>
</div>
</div>
</aside>


<section class="phero ph-coupe">
<div class="phero-bg"></div><div class="phero-veil"></div>
<div class="ph-cut" aria-hidden="true"></div>
<div class="wrap ph-fil">
<a class="crumbs" href="../"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 12H5M11 18l-6-6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>Retour à l'accueil</a>
</div>
<div class="wrap phero-inner">
<h1 class="reveal">Equip your<br/><em>sound.</em></h1>
<p class="sub reveal" style="--d:100ms">Les instruments et les équipements pour donner vie à votre musique. Amateur ou professionnel, pour vous, en groupe ou pour couvrir un événement.</p>
<nav class="st-filters reveal" style="--d:180ms" aria-label="Les rubriques du Store"><a href="#achat">Achat</a><a href="#location">Location</a><a href="#vente">Vente</a></nav>
</div>
<div class="ph-side">
<div class="ph-nom reveal-raw"><b>REATM</b><em>Store</em></div>
</div>
</section>

<section class="sec" id="achat">
<div class="wrap">
<div class="sec-head reveal"><span class="sec-num">01</span><div><h2 class="sec-title">Achat</h2><p class="sec-lead">Là où le Store vend ses matos, <b>neufs comme d'occasion</b>. Vous repartez avec l'instrument et le conseil qui va avec.</p></div></div>
<div class="prod"><?php foreach ($itemsBySection['achat'] as $i => $item) echo store_card($item, $i); ?></div>
</div>
</section>

<section class="sec" id="location" style="background:var(--bg-alt)">
<div class="wrap">
<div class="sec-head reveal"><span class="sec-num">02</span><div><h2 class="sec-title">Location</h2><p class="sec-lead">Pour louer : à la séance, à la journée ou pour la durée de votre événement. Le matériel part réglé et testé.</p></div></div>
<div class="prod"><?php foreach ($itemsBySection['location'] as $i => $item) echo store_card($item, $i); ?></div>
</div>
</section>

<section class="sec" id="vente">
<div class="wrap">
<div class="sec-head reveal"><span class="sec-num">03</span><div><h2 class="sec-title">Vente</h2><p class="sec-lead">Vous voulez vendre ? Là où les autres viennent nous proposer ce qu'ils ont, <b>neuf comme d'occasion</b>. Dites-nous ce que c'est, nous revenons vers vous avec une proposition.</p></div></div>
<div class="st-rachat">
<article class="rc-liste reveal">
<h3>Ce que nous reprenons</h3>
<ul>
<li><i class="fas fa-guitar" aria-hidden="true"></i>Guitares, basses et ukulélés</li>
<li><i class="fas fa-keyboard" aria-hidden="true"></i>Claviers, pianos numériques et synthés</li>
<li><i class="fas fa-drum" aria-hidden="true"></i>Batteries, percussions et cymbales</li>
<li><i class="fas fa-sliders-h" aria-hidden="true"></i>Sonorisation : tables, enceintes, micros</li><li><i class="fas fa-headphones" aria-hidden="true"></i>Matériel de studio : casques, interfaces, câbles</li>
</ul>
</article>
<article class="rc-pas reveal" style="--d:90ms">
<h3>Comment ça se passe</h3>
<ol>
<li><b>01</b><span>Vous nous écrivez : marque, modèle, état, et quelques photos.</span></li>
<li><b>02</b><span>Nous revenons vers vous avec une proposition de prix.</span></li>
<li><b>03</b><span>Vous passez au showroom, on vérifie ensemble, et c'est réglé.</span></li>
</ol>
<a class="btn btn-acc" href="https://wa.me/212651475341?text=Bonjour%20REATM%20Store%2C%20je%20souhaite%20vous%20proposer%20du%20mat%C3%A9riel%20au%20rachat." target="_blank" rel="noopener">Proposer mon matériel <i class="fas fa-arrow-right"></i></a>
</article>
</div>
</div>
</section>

<section class="pcta st-cta">
<div class="wrap">
<h2 class="reveal">Découvrir<br/>le Store</h2>
<a class="btn btn-acc reveal" style="--d:100ms" href="../#contact">Demander un devis <i class="fas fa-arrow-right"></i></a>
</div>
</section>
<!-- ======================= FOOTER ======================= -->
<footer id="contact" class="f-tinted">
<div class="f-aura" aria-hidden="true"><span class="a1"></span><span class="a2"></span><span class="a3"></span></div>
<div class="f-grid-lines" aria-hidden="true"></div>

<div class="wrap">
<div class="f-top">
<div class="f-brandblock">
<a class="brand-full on-dark reveal" href="../" style="--lm:120px" aria-label="REATM RECORDS, accueil"></a>
</div>
<div class="f-news reveal" style="--d:120ms">
<h4>Restez dans la boucle</h4>
<p>Nouveautés de l'académie, sessions studio, sorties et offres du store : recevez tout en avant-première.</p>
<form class="f-form" id="newsForm" novalidate>
<input type="email" id="newsEmail" placeholder="Votre adresse e-mail" aria-label="Votre adresse e-mail" required/>
<button class="btn btn-red" type="submit">S'abonner <i class="fas fa-paper-plane"></i></button>
</form>
<div class="f-note" id="newsNote"><i class="fas fa-lock"></i> Pas de spam. Désinscription en un clic.</div>
</div>
</div>

<div class="f-cols">
<div>
<h4>Nous trouver</h4>
<div class="f-line"><span class="fi"><i class="fas fa-map-marker-alt"></i></span><span>RCEANNAIM DOHATABRIQUET 11000 SALE<br/>106 AV LALLAL BEN ABDELLAH RABAT VILLE</span></div>
<div class="f-line y"><span class="fi"><i class="fas fa-envelope"></i></span><span><a href="mailto:Contact.reatm@gmail.com">Contact.reatm@gmail.com</a></span></div>
<div class="f-line"><span class="fi"><i class="fas fa-phone-alt"></i></span><span><a href="tel:+212651475341">+212 06 51 47 53 41</a></span></div>
</div>
<div>
<h4>Navigation</h4>
<ul class="f-nav">
<li><a href="../">Accueil</a></li>
<li><a href="../maison/">Nos services</a></li>
<li><a href="../academy/">Academy</a></li>
<li><a href="../production/">Production</a></li>
<li><a href="../#contact">Contact</a></li>
</ul>
</div>
<div>
<h4>Nos pôles</h4>
<ul class="f-nav">
<li><a href="../studio/">REATM Studio</a></li>
<li><a href="../academy/">REATM Academy</a></li>
<li><a href="../production/">REATM Prod</a></li>
<li><a href="../store/">REATM Store</a></li>
<li><a href="../events/">REATM Events</a></li>
</ul>
</div>
<div>
<h4>Suivez-nous</h4>
<div class="f-soc">
<a href="https://www.instagram.com/r_e_a_t_m/" target="_blank" rel="noopener noreferrer" aria-label="Instagram"><svg class="ic"><use href="#ic-ig"></use></svg></a>
<a href="https://wa.me/212651475341" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp"><svg class="ic"><use href="#ic-wa"></use></svg></a>
<a href="https://youtube.com/@reatm?si=OtFXyGuiB8lfTav0" target="_blank" rel="noopener noreferrer" aria-label="YouTube"><svg class="ic"><use href="#ic-yt"></use></svg></a>
<a href="https://www.facebook.com/share/1E8rqPA6BC/" target="_blank" rel="noopener noreferrer" aria-label="Facebook"><svg class="ic"><use href="#ic-fb"></use></svg></a>
</div>
<div class="f-handle"><i class="fas fa-hashtag"></i>@REATMRECORDS</div>
<div class="f-handle" style="margin-top:10px"><i class="fas fa-music"></i>Plus qu'un studio, une famille !</div>
</div>
</div>
</div>

<div class="wrap">
<div class="f-bottom">
<span>© <span id="year">2025</span> REATM RECORDS. Tous droits réservés.</span>
<div class="f-bottom-links">
<a href="#">Mentions légales</a>
<a href="#">Confidentialité</a>
<a href="../#contact">Contact</a>
</div>

</div>
</div>
</footer>

<button class="fab" id="fab" aria-label="Revenir en haut"><i class="fas fa-arrow-up"></i></button>
<script src="../js/reatm.js?v=82"></script>
<script>
/* ---------- Compteur de vues : un clic sur une fiche compte pour une vue ---------- */
(function(){
  document.querySelectorAll('.shot[data-id]').forEach(function(btn){
    btn.addEventListener('click', function(){
      var fd = new FormData();
      fd.append('action', 'incrementer_vue');
      fd.append('id', btn.getAttribute('data-id'));
      fetch('../api/store_items.php', { method: 'POST', body: fd }).catch(function(){});
      var compteur = btn.querySelector('.vues-n');
      if (compteur) {
        var n = (parseInt(compteur.textContent, 10) || 0) + 1;
        compteur.textContent = n + ' vue' + (n > 1 ? 's' : '');
      }
    });
  });
})();
</script>

</body>
</html>
