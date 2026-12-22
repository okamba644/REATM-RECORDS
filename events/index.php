<?php
require_once __DIR__ . '/../inc/db.php';
$pdo = reatm_db();
$events = $pdo->query('SELECT * FROM events ORDER BY ordre, id')->fetchAll();

function reatm_wa(string $message): string {
  return 'https://wa.me/212651475341?text=' . rawurlencode($message);
}

function event_block(array $e): string {
  $nom = htmlspecialchars($e['nom'], ENT_QUOTES, 'UTF-8');
  $tagline = htmlspecialchars($e['tagline'], ENT_QUOTES, 'UTF-8');
  $desc = htmlspecialchars($e['description'], ENT_QUOTES, 'UTF-8');
  $etat = htmlspecialchars($e['etat'], ENT_QUOTES, 'UTF-8');
  $boutonTexte = htmlspecialchars($e['bouton_texte'], ENT_QUOTES, 'UTF-8');
  $photo = $e['photo'] ? htmlspecialchars('../' . $e['photo'], ENT_QUOTES, 'UTF-8') : '';

  if (!empty($e['inscription_active'])) {
    $cta = '<button type="button" class="btn btn-acc" data-open-register="' . (int)$e['id'] . '" data-event-nom="' . $nom . '">' . $boutonTexte . ' <i class="fas fa-arrow-right"></i></button>';
  } else {
    $waHref = htmlspecialchars(reatm_wa("Bonjour REATM Events, prévenez-moi dès que la date de {$e['nom']} est fixée."), ENT_QUOTES, 'UTF-8');
    $cta = '<a class="btn btn-acc" href="' . $waHref . '" target="_blank" rel="noopener">' . $boutonTexte . ' <i class="fas fa-arrow-right"></i></a>';
  }

  return '<div class="ev-affiche"><figure class="aff-vue reveal"><img src="' . $photo . '" alt="' . $nom . '" loading="lazy" decoding="async"/></figure>'
    . '<div class="aff-texte reveal" style="--d:90ms"><span class="tagline">' . $tagline . '</span><h3>' . $nom . '</h3><p>' . $desc . '</p>'
    . '<p class="aff-etat"><span class="pt" aria-hidden="true"></span>' . $etat . '</p>'
    . $cta . '</div></div>';
}
?>
<!DOCTYPE html>
<html data-theme="light" lang="fr">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0, viewport-fit=cover" name="viewport"/>
<meta name="theme-color" content="#ffffff" id="metaTheme"/>
<meta name="description" content="REATM Events : concerts, conférences, séminaires, mariages, anniversaires et soirées. Nous donnons vie à vos événements."/>
<meta name="keywords" content="organisation événements Rabat, concerts, conférences, mariages, anniversaires, Worship Night"/>
<link rel="canonical" href="https://reatmrecords.com/events/"/>
<meta property="og:type" content="website"/>
<meta property="og:site_name" content="REATM RECORDS"/>
<meta property="og:title" content="REATM Events | REATM RECORDS"/>
<meta property="og:description" content="REATM Events : concerts, conférences, séminaires, mariages, anniversaires et soirées. Nous donnons vie à vos événements."/>
<meta property="og:url" content="https://reatmrecords.com/events/"/>
<meta property="og:image" content="https://reatmrecords.com/assets/logo.png"/>
<meta property="og:locale" content="fr_FR"/>
<meta name="twitter:card" content="summary_large_image"/>
<meta name="twitter:title" content="REATM Events | REATM RECORDS"/>
<meta name="twitter:description" content="REATM Events : concerts, conférences, séminaires, mariages, anniversaires et soirées. Nous donnons vie à vos événements."/>
<meta name="twitter:image" content="https://reatmrecords.com/assets/logo.png"/>
<title>REATM Events | REATM RECORDS</title>
<link rel="icon" href="../assets/mark-events.jpg"/>
<link rel="apple-touch-icon" href="../assets/mark-events.jpg"/>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet"/>
<link href="https://fonts.googleapis.com" rel="preconnect"/>
<link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect"/>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&amp;family=Caveat:wght@500;700&amp;display=swap" rel="stylesheet"/>
<script>document.documentElement.classList.add('js');try{var r=document.documentElement;if(!r.hasAttribute('data-theme-lock')){var t=localStorage.getItem('reatm-theme');if(t){r.setAttribute('data-theme',t);}}}catch(e){}</script>
<link rel="stylesheet" href="../css/reatm.css?v=89"/>
<style>
/* ===== EVENTS : la scène, noir, blanc, lumière ===== */
/* Deux enfants dans le fil désormais, le fil d'Ariane et la colonne de
   texte : en ligne ils se partageraient la largeur. */
.phero{background:#050505;color:#fff;min-height:82vh;
  display:flex;flex-direction:column;justify-content:flex-end;align-items:stretch}
/* Le nom posé sur la photo est calé à 26 % de la hauteur du héros (.ph-side,
   top:26%). Le bloc de gauche partait du bas et retombait donc plus bas que lui :
   on l'accroche au même repère, calculé sur la même hauteur de référence. */
@media(min-width:981px){
  .phero{justify-content:flex-start}
  /* line-height:0 supprime la demi-interligne de la ligne qui porte le fil
     d'Ariane ; sans elle il retomberait 3 px sous le repère. Le lien garde
     la sienne, son texte n'est pas touché. */
  .ph-fil{padding-top:calc(82vh * .26);line-height:0}
}
/* ----- le cadre se partage en deux -----
   La mécanique de la coupe vit dans la feuille partagée (« CADRE EN BIAIS ») ;
   la page n'en règle que les couleurs et l'image. */
.phero{
  --ph-h1:clamp(32px,4.9vw,72px);
  --ph-col:560px;
  --ph-trait:#FFE3B8;
  --ph-encre:#FFE3B8;
  --ph-lien:#FFE3B8;
  --ph-voile:linear-gradient(115deg,rgba(5,5,5,.60) 0%,rgba(5,5,5,.28) 46%,rgba(5,5,5,.54) 100%),
             radial-gradient(760px circle at 78% 24%,rgba(255,227,184,.16),transparent 68%);
}
.phero-bg{background-image:url('../assets/production.png');background-position:center 45%;animation:evKen 26s ease-in-out infinite alternate}
@media(max-width:980px){.ph-side{background-image:url('../assets/production.png');background-position:center 45%}}
/* Le zoom portait sur la boîte elle-même : sa transformation emportait la
   coupe avec elle. Le balayage se fait désormais sur l'image. */
@keyframes evKen{from{background-position:center 38%}to{background-position:center 54%}}
/* faisceaux et particules restent du côté photo : sur le côté uni ils
   brouillaient la coupe */
.ev-spots,.ev-parts{clip-path:polygon(var(--coupe-haut) 0,100% 0,100% 100%,var(--coupe-bas) 100%)}
/* Le cadre est une boîte flexible alignée en bas : sur petit écran la bande
   photo y devenait une colonne voisine du texte, large d'un demi-écran. */
@media(max-width:980px){.phero{display:flex;flex-direction:column;align-items:stretch;min-height:0}}
.phero h1{letter-spacing:-3.5px}
/* serré en grand, desserré en petit : sinon le crénage mange l'espace entre les mots */
@media(max-width:700px){.phero h1{letter-spacing:-1.6px}}
.phero h1 em{color:#FFE3B8;font-style:italic}
.phero .sub{color:rgba(255,255,255,.76)}
.phero .crumbs{color:rgba(255,255,255,.6)}
/* projecteurs croisés */
.ev-spots{position:absolute;inset:0;z-index:2;pointer-events:none;overflow:hidden}
.ev-spots i{position:absolute;top:-70%;width:16%;height:220%;transform-origin:top center;
  background:linear-gradient(180deg,rgba(255,235,205,.30),transparent 72%);filter:blur(2px)}
.ev-spots i:nth-child(1){left:12%;animation:evSwing 8s ease-in-out infinite}
.ev-spots i:nth-child(2){left:44%;animation:evSwing 11s ease-in-out infinite reverse}
.ev-spots i:nth-child(3){left:74%;animation:evSwing 9.5s ease-in-out infinite .6s}
@keyframes evSwing{0%,100%{transform:rotate(-13deg)}50%{transform:rotate(13deg)}}
/* particules de scène */
.ev-parts{position:absolute;inset:0;z-index:2;pointer-events:none;overflow:hidden}
.ev-parts i{position:absolute;bottom:-10px;width:3px;height:3px;border-radius:50%;background:rgba(255,231,196,.9);
  animation:evRise 9s linear infinite}
@keyframes evRise{0%{transform:translateY(0) scale(.5);opacity:0}12%{opacity:1}100%{transform:translateY(-92vh) scale(1.2);opacity:0}}

/* affiche : la liste des formats en très gros */
/* ----- l'affiche de la prestation interne -----
   L'affiche est le sujet : elle occupe la plus grande colonne, le texte
   l'accompagne. Sous 900 px elles s'empilent, l'affiche d'abord. */
.ev-affiche{display:grid;grid-template-columns:1.3fr .85fr;gap:clamp(22px,3.2vw,48px);align-items:center}
.aff-vue{margin:0;border-radius:20px;overflow:hidden;border:1px solid rgba(255,255,255,.14);
  background:#0a0a0a;box-shadow:0 26px 60px rgba(0,0,0,.5)}
.aff-vue img{display:block;width:100%;height:auto;
  transition:transform 1s cubic-bezier(.16,1,.3,1)}
.aff-vue:hover img{transform:scale(1.03)}
.aff-texte .tagline{
  display:block;margin-bottom:14px;font-size:10.5px;font-weight:700;
  letter-spacing:1.8px;text-transform:uppercase;color:#FFE3B8;
}
.aff-texte .tagline sup{font-size:.72em;vertical-align:super}
.aff-texte h3{font-size:clamp(26px,3.6vw,46px);font-weight:800;letter-spacing:-1.6px;line-height:1.05;margin-bottom:14px}
.aff-texte p{font-size:14px;line-height:1.8;color:rgba(255,255,255,.74);margin-bottom:12px}
.aff-etat{display:flex;align-items:center;gap:11px;font-weight:600;color:#FFE3B8!important;margin-bottom:26px!important}
.aff-etat .pt{width:9px;height:9px;border-radius:50%;background:#FFE3B8;flex:0 0 9px;
  animation:affPouls 2s ease-in-out infinite}
@keyframes affPouls{0%,100%{transform:scale(1);opacity:1}50%{transform:scale(1.4);opacity:.45}}
.aff-texte .btn-acc{background:#FFE3B8;color:#111}
.aff-texte .btn-acc:hover{box-shadow:0 16px 34px rgba(255,227,184,.26)}
@media(max-width:900px){.ev-affiche{grid-template-columns:1fr}}
/* plusieurs événements peuvent maintenant s'empiler ici (voir l'admin) :
   un filet les sépare, le premier n'en a pas besoin. */
.ev-affiche + .ev-affiche{margin-top:48px;padding-top:48px;border-top:1px solid rgba(255,255,255,.12)}
.ev-list{border-top:1px solid rgba(255,255,255,.12)}
#internes,#externes{scroll-margin-top:86px}
.ev-list a{
  display:flex;align-items:center;gap:clamp(14px,2.6vw,40px);position:relative;overflow:hidden;
  padding:clamp(20px,3.2vw,38px) 6px;border-bottom:1px solid rgba(255,255,255,.12);
  transition:padding-left .55s cubic-bezier(.16,1,.3,1),color .4s ease;
}
.ev-list b{flex:0 0 auto;font-size:12px;font-weight:700;letter-spacing:2px;color:rgba(255,255,255,.4);min-width:34px;transition:color .4s ease}
.ev-list h3{font-size:clamp(24px,5.2vw,64px);font-weight:800;letter-spacing:-2.4px;text-transform:uppercase;line-height:1;
  color:transparent;-webkit-text-stroke:1.2px rgba(255,255,255,.7);transition:color .45s ease,-webkit-text-stroke-color .45s ease}
.ev-list a:hover{padding-left:clamp(10px,2vw,28px)}
.ev-list a:hover h3{color:#fff;-webkit-text-stroke-color:#fff}
.ev-list a:hover b{color:#FFE3B8}
.ev-list .thumb{
  position:absolute;right:clamp(10px,3vw,50px);top:50%;width:clamp(120px,16vw,210px);height:76%;
  border-radius:12px;background-size:cover;background-position:center;
  transform:translateY(-50%) scale(.82) rotate(-3deg);opacity:0;
  transition:opacity .5s ease,transform .7s cubic-bezier(.16,1,.3,1);
}
.ev-list a:hover .thumb{opacity:.9;transform:translateY(-50%) scale(1) rotate(0deg)}
/* un dessin, pas une photo : on le montre en entier plutôt que de le recadrer */
.ev-list .thumb--entier{background-size:contain;background-repeat:no-repeat;background-color:#fff}
.ev-dark{background:#050505;color:#fff}
.ev-dark .sec-title{color:#fff}
.ev-dark .sec-lead{color:rgba(255,255,255,.68)}
.ev-dark .sec-num{-webkit-text-stroke-color:#FFE3B8}
.ev-dark .pcard{background:rgba(255,255,255,.04);border-color:rgba(255,255,255,.14)}
.ev-dark .pcard p{color:rgba(255,255,255,.7)}
.ev-dark .pcard:hover{border-color:#FFE3B8;box-shadow:0 26px 54px rgba(255,205,140,.18)}
.ev-cta{background:#050505;color:#fff;border-top:1px solid rgba(255,255,255,.1)}
.ev-cta h2 em{font-style:normal;color:#FFE3B8}
.ev-cta .btn-acc{background:#FFE3B8;color:#050505}
@media(max-width:700px){.ev-list .thumb{display:none}.phero{min-height:auto}}

.sec-sur{display:block;font-size:11px;font-weight:700;letter-spacing:1.8px;text-transform:uppercase;
  color:var(--acc);margin-bottom:10px}
.ev-meta{display:flex;flex-wrap:wrap;gap:10px;margin-top:28px}
.ev-meta a{font-size:11px;font-weight:700;letter-spacing:1.6px;text-transform:uppercase;
  padding:9px 16px;border-radius:999px;border:1px solid rgba(255,227,184,.5);color:#fff;
  transition:background-color .35s ease,border-color .35s ease,color .35s ease}
/* l'accent Events est un crème pâle : il appelle de l'encre sombre, pas du blanc */
.ev-meta a:first-child{background:var(--acc);border-color:var(--acc);color:#120d08}
.ev-meta a:hover,.ev-meta a:focus-visible{background:var(--acc);border-color:var(--acc);color:#120d08}
#internes,#externes{scroll-margin-top:86px}
</style>
</head>
<body data-entity="events" style="--veil-in:#050505">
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
<span class="brand-txt"><span class="n1">REATM</span><span class="n2">EVENTS</span></span>
</a>
<ul class="menu">
<li><a href="../">Accueil</a></li>
<li><a href="../maison/">Nos services</a></li>
<li><a href="../academy/">Academy</a></li>
<li><a href="../studio/">Studio</a></li>
<li><a href="../production/">Production</a></li>
<li><a href="../store/">Store</a></li>
<li><a class="active" aria-current="page" href="../events/">Events</a></li>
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
<li style="--i:5"><a href="../store/"><span>Store</span><span class="num">06</span></a></li>
<li style="--i:6"><a class="active" aria-current="page" href="../events/"><span>Events</span><span class="num">07</span></a></li>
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
<div class="phero-bg"></div>
<div class="ev-spots" aria-hidden="true"><i></i><i></i><i></i></div>
<div class="phero-veil"></div>
<div class="ev-parts" aria-hidden="true"><i style="left:7%;animation-delay:0.0s"></i><i style="left:15%;animation-delay:0.7s"></i><i style="left:23%;animation-delay:1.4s"></i><i style="left:31%;animation-delay:2.1s"></i><i style="left:39%;animation-delay:2.8s"></i><i style="left:47%;animation-delay:3.5s"></i><i style="left:55%;animation-delay:4.2s"></i><i style="left:63%;animation-delay:4.9s"></i><i style="left:71%;animation-delay:5.6s"></i><i style="left:79%;animation-delay:6.3s"></i><i style="left:87%;animation-delay:7.0s"></i><i style="left:95%;animation-delay:7.7s"></i></div>
<div class="ph-cut" aria-hidden="true"></div>
<div class="wrap ph-fil">
<a class="crumbs" href="../"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 12H5M11 18l-6-6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>Retour à l'accueil</a>
</div>
<div class="wrap phero-inner">
<h1 class="reveal"><em>L'événementiel</em></h1>
<p class="sub reveal" style="--d:100ms">Nous donnons vie à vos événements. Organisation interne et prestations externes : REATM Events s'occupe de tout, de la première idée à la dernière lumière.</p>
<nav class="ev-meta reveal" style="--d:180ms" aria-label="Les prestations d'Events"><a href="#internes">Organisation &amp; mise en place</a><a href="#externes">Accompagnement et couverture</a></nav>
</div>
<div class="ph-side">
<div class="ph-nom reveal-raw"><b>REATM</b><em>Events</em></div>
</div>
</section>

<section class="sec ev-dark" id="internes">
<div class="wrap">
<div class="sec-head reveal"><span class="sec-num">01</span><div><span class="sec-sur">Prestations internes</span><h2 class="sec-title">Organisation &amp; mise en place des événements</h2><p class="sec-lead">Les rendez-vous que la maison porte elle-même : nous écrivons la programmation, nous montons la scène, nous accueillons le public.</p></div></div>
<?php foreach ($events as $e) echo event_block($e); ?>
</div>
</section>

<section class="sec ev-dark" id="externes" style="padding-top:0">
<div class="wrap">
<div class="sec-head reveal"><span class="sec-num">02</span><div><span class="sec-sur">Prestations externes</span><h2 class="sec-title">Accompagnement et couverture de vos événements</h2><p class="sec-lead">Vos événements, couverts de bout en bout : six formats, une même exigence : que la salle s'en souvienne.</p></div></div>
<div class="ev-list"><a class="reveal" style="--d:0ms" href="../#contact"><b>01</b><h3>Concerts</h3><span class="thumb" style="background-image:url('../assets/production.png')" aria-hidden="true"></span></a><a class="reveal" style="--d:70ms" href="../#contact"><b>02</b><h3>Conférences</h3><span class="thumb" style="background-image:url('../assets/ev-conference.webp')" aria-hidden="true"></span></a><a class="reveal" style="--d:140ms" href="../#contact"><b>03</b><h3>Séminaires</h3><span class="thumb" style="background-image:url('../assets/ev-seminaire.webp')" aria-hidden="true"></span></a><a class="reveal" style="--d:210ms" href="../#contact"><b>04</b><h3>Mariages</h3><span class="thumb" style="background-image:url('../assets/ev-mariage.webp')" aria-hidden="true"></span></a><a class="reveal" style="--d:280ms" href="../#contact"><b>05</b><h3>Anniversaires</h3><span class="thumb thumb--entier" style="background-image:url('../assets/ev-anniversaire.png')" aria-hidden="true"></span></a><a class="reveal" style="--d:350ms" href="../#contact"><b>06</b><h3>Soirées</h3><span class="thumb" style="background-image:url('../assets/ev-soiree.webp')" aria-hidden="true"></span></a></div>
</div>
</section>

<section class="sec ev-dark" style="padding-top:0">
<div class="wrap">
<div class="sec-head reveal"><span class="sec-num">03</span><div><h2 class="sec-title">Nos prestations</h2><p class="sec-lead">Deux façons de travailler avec Events, que l'événement soit le nôtre ou le vôtre.</p></div></div>
<div class="pgrid pgrid--2">
<div class="pcard reveal"><span class="tagline">01</span><h3>Organisation &amp; mise en place</h3><p>De la première idée au montage de la scène : programmation, logistique, décor, son et lumière. Le Store fournit le matériel, le Studio le son, la Production les images, Events assemble le tout.</p></div>
<div class="pcard reveal" style="--d:90ms"><span class="tagline">02</span><h3>Accompagnement et couverture</h3><p>Le jour J, l'équipe est là : sonorisation, lumière, captation photo et vidéo. Vous recevez vos invités, nous tenons l'événement de bout en bout.</p></div>
</div>
</div>
</section>

<section class="pcta ev-cta">
<div class="wrap">
<h2 class="reveal">Organiser<br/>mon <em>événement</em></h2>
<a class="btn btn-acc reveal" style="--d:100ms" href="https://wa.me/212651475341?text=Bonjour%20REATM%20Events%2C%20je%20souhaite%20organiser%20un%20%C3%A9v%C3%A9nement." target="_blank" rel="noopener">Organiser mon événement <i class="fas fa-arrow-right"></i></a>
</div>
</section>
<!-- ======================= FOOTER ======================= -->
<footer id="contact">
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
<script src="../js/reatm.js?v=80"></script>

<dialog id="registerDialog" class="reg-dialog">
  <form id="registerForm" method="dialog">
    <button type="button" class="reg-close" id="registerClose" aria-label="Fermer">&times;</button>
    <span class="reg-accent" aria-hidden="true"></span>
    <h3 id="registerTitle">S'inscrire</h3>
    <p class="reg-sub">On te recontacte pour confirmer ta présence.</p>
    <input type="hidden" name="event_id" id="registerEventId" value=""/>
    <input type="text" name="site_web" class="reg-trap" tabindex="-1" autocomplete="off"/>
    <label>Nom complet<input type="text" name="nom" required/></label>
    <label>E-mail<input type="email" name="email" required/></label>
    <label>Téléphone<input type="tel" name="telephone"/></label>
    <label>Message (optionnel)<textarea name="message" rows="3"></textarea></label>
    <div class="reg-feedback" id="registerFeedback" hidden></div>
    <button type="submit" class="btn btn-acc" id="registerSubmit">Envoyer <i class="fas fa-arrow-right"></i></button>
  </form>
</dialog>
<style>
.reg-dialog{
  margin:auto;border:none;border-radius:22px;padding:0;max-width:560px;width:92vw;
  background:#0d0d0d;color:#fff;box-shadow:0 30px 80px rgba(0,0,0,.55);
  animation:regIn .25s cubic-bezier(.16,1,.3,1);
}
@keyframes regIn{from{opacity:0;transform:scale(.96) translateY(8px)}to{opacity:1;transform:none}}
.reg-dialog::backdrop{background:rgba(0,0,0,.62);backdrop-filter:blur(4px)}
.reg-dialog form{padding:38px;display:flex;flex-direction:column;gap:18px;position:relative;max-height:86vh;overflow-y:auto;overflow-x:hidden}
.reg-accent{display:block;width:42px;height:4px;border-radius:3px;background:var(--acc);margin-bottom:2px}
.reg-dialog h3{margin:0;font-size:25px;font-weight:800;letter-spacing:-.4px}
.reg-dialog .reg-sub{margin:0;font-size:13.5px;color:rgba(255,255,255,.55)}
.reg-dialog label{display:flex;flex-direction:column;gap:8px;font-size:12px;font-weight:700;letter-spacing:.3px;text-transform:uppercase;color:rgba(255,255,255,.6)}
.reg-dialog input,.reg-dialog textarea{
  width:100%;min-width:0;box-sizing:border-box;font:inherit;font-size:15px;font-weight:500;text-transform:none;letter-spacing:normal;padding:14px 16px;
  border-radius:12px;border:1px solid rgba(255,255,255,.16);background:rgba(255,255,255,.05);color:#fff;
  transition:border-color .25s ease,background-color .25s ease,box-shadow .25s ease;
}
.reg-dialog textarea{resize:vertical;min-height:64px}
.reg-dialog input::placeholder,.reg-dialog textarea::placeholder{color:rgba(255,255,255,.3)}
.reg-dialog input:focus,.reg-dialog textarea:focus{
  outline:none;border-color:var(--acc);background:rgba(255,255,255,.07);
  box-shadow:0 0 0 3px color-mix(in srgb, var(--acc) 25%, transparent);
}
.reg-dialog .reg-trap{position:absolute;left:-9999px;width:1px;height:1px}
.reg-close{position:absolute;top:16px;right:16px;width:30px;height:30px;border-radius:50%;background:rgba(255,255,255,.06);
  border:0;color:#fff;font-size:19px;line-height:1;cursor:pointer;display:grid;place-items:center;
  transition:background-color .2s ease,transform .2s ease}
.reg-close:hover{background:rgba(255,255,255,.14);transform:rotate(90deg)}
.reg-feedback{font-size:13px;padding:11px 13px;border-radius:9px}
.reg-feedback.ok{background:rgba(74,222,128,.15);color:#4ade80}
.reg-feedback.err{background:rgba(225,27,34,.15);color:#e11b22}
.reg-dialog .btn-acc{margin-top:4px;transition:transform .2s ease,box-shadow .2s ease}
.reg-dialog .btn-acc:hover{transform:translateY(-2px)}
</style>
<script>
(function(){
  var dialog = document.getElementById('registerDialog');
  var form = document.getElementById('registerForm');
  var title = document.getElementById('registerTitle');
  var eventIdInput = document.getElementById('registerEventId');
  var feedback = document.getElementById('registerFeedback');
  var submitBtn = document.getElementById('registerSubmit');

  document.querySelectorAll('[data-open-register]').forEach(function(btn){
    btn.addEventListener('click', function(){
      eventIdInput.value = btn.getAttribute('data-open-register') || '';
      title.textContent = 'S\'inscrire — ' + (btn.getAttribute('data-event-nom') || '');
      feedback.hidden = true;
      feedback.className = 'reg-feedback';
      form.reset();
      eventIdInput.value = btn.getAttribute('data-open-register') || '';
      dialog.showModal();
    });
  });
  document.getElementById('registerClose').addEventListener('click', function(){ dialog.close(); });
  dialog.addEventListener('click', function(e){ if (e.target === dialog) dialog.close(); });

  form.addEventListener('submit', function(e){
    e.preventDefault();
    submitBtn.disabled = true;
    var data = new FormData(form);
    data.append('action', 'create');
    fetch('../api/registrations.php', { method: 'POST', body: data })
      .then(function(r){ return r.json().then(function(j){ return { ok: r.ok, body: j }; }); })
      .then(function(res){
        submitBtn.disabled = false;
        feedback.hidden = false;
        if (res.ok && res.body.ok) {
          feedback.className = 'reg-feedback ok';
          feedback.textContent = 'Merci ! Votre inscription est bien prise en compte.';
          form.reset();
          setTimeout(function(){ dialog.close(); }, 1600);
        } else {
          feedback.className = 'reg-feedback err';
          feedback.textContent = res.body.error || 'Une erreur est survenue, merci de réessayer.';
        }
      })
      .catch(function(){
        submitBtn.disabled = false;
        feedback.hidden = false;
        feedback.className = 'reg-feedback err';
        feedback.textContent = 'Connexion impossible, merci de réessayer.';
      });
  });
})();
</script>

</body>
</html>
