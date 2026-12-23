(function () {
  'use strict';

  var dash = document.getElementById('dash');

  // ===================== session =====================
  fetch('../api/me.php').then(function (r) { return r.json(); }).then(function (j) {
    if (!j.authenticated) { location.replace('index.html'); return; }
    dash.hidden = false;
    var emailEl = document.getElementById('tbProfileEmail');
    if (emailEl && j.email) emailEl.textContent = '— ' + j.email;
    loadCatalogue();
    loadEvents();
  }).catch(function () { location.replace('index.html'); });

  document.getElementById('logoutBtn').addEventListener('click', function () {
    fetch('../api/logout.php', { method: 'POST' }).finally(function () { location.href = 'index.html'; });
  });

  // ===================== petits outils =====================

  function toast(kind, msg) {
    var wrap = document.getElementById('toastWrap');
    var el = document.createElement('div');
    el.className = 'toast ' + kind;
    el.textContent = msg;
    wrap.appendChild(el);
    requestAnimationFrame(function () { el.classList.add('show'); });
    setTimeout(function () {
      el.classList.remove('show');
      setTimeout(function () { el.remove(); }, 300);
    }, 4200);
  }

  function logRow(targetId, kind, titre, detail) {
    var log = document.getElementById(targetId);
    if (!log) return;
    var empty = log.querySelector('.log-empty');
    if (empty) empty.remove();
    var row = document.createElement('div');
    row.className = 'log-row ' + kind;
    row.innerHTML = '<b></b><span></span>';
    row.querySelector('b').textContent = titre;
    row.querySelector('span').textContent = detail;
    log.insertBefore(row, log.firstChild);
  }

  function escHtml(s) {
    return String(s || '').replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function fmtDate(s) {
    if (!s) return '—';
    var d = new Date(s.replace(' ', 'T'));
    if (isNaN(d.getTime())) return s;
    return d.toLocaleDateString('fr-FR');
  }
  function fmtDateTime(s) {
    if (!s) return '—';
    var d = new Date(s.replace(' ', 'T'));
    if (isNaN(d.getTime())) return s;
    return d.toLocaleDateString('fr-FR') + ' à ' + d.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
  }

  var SVG_TRASH = '<svg viewBox="0 0 24 24" fill="none"><path d="M4 7h16M9 7V5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2m-7 0 1 13a2 2 0 0 0 2 2h4a2 2 0 0 0 2-2l1-13" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
  var SVG_EDIT = '<svg viewBox="0 0 24 24" fill="none"><path d="M4 20h4L18.5 9.5a2.1 2.1 0 0 0-3-3L5 17v3Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>';
  var SVG_EYE = '<svg viewBox="0 0 24 24" fill="none"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/><circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.5"/></svg>';

  function iconeBouton(titre) {
    return '<button type="button" class="edit" title="Modifier ' + titre + '" aria-label="Modifier ' + titre + '">' + SVG_EDIT + '</button>' +
      '<button type="button" class="del" title="Supprimer ' + titre + '" aria-label="Supprimer ' + titre + '">' + SVG_TRASH + '</button>';
  }

  function iconesInscrit(titre) {
    return '<button type="button" class="view" title="Voir ' + titre + '" aria-label="Voir ' + titre + '">' + SVG_EYE + '</button>' +
      '<button type="button" class="edit" title="Modifier ' + titre + '" aria-label="Modifier ' + titre + '">' + SVG_EDIT + '</button>' +
      '<button type="button" class="del" title="Supprimer ' + titre + '" aria-label="Supprimer ' + titre + '">' + SVG_TRASH + '</button>';
  }

  function armerConfirmation(btn, onConfirm) {
    if (btn.classList.contains('confirm')) {
      btn.disabled = true;
      Promise.resolve(onConfirm()).catch(function (e) { toast('err', e.message); btn.disabled = false; });
      return;
    }
    btn.classList.add('confirm');
    var prev = btn.innerHTML;
    btn.innerHTML = 'Confirmer ?';
    setTimeout(function () { btn.classList.remove('confirm'); btn.innerHTML = prev; }, 2600);
  }

  var ETAT_LABELS = { disponible: 'Disponible', reserve: 'Réservé', maintenance: 'Maintenance' };
  var STATUT_LABELS = { en_attente: 'En attente', confirme: 'Confirmé', annule: 'Annulé' };

  function buildEtatSelect(cssClass, value, labels) {
    var opts = Object.keys(labels).map(function (k) {
      return '<option value="' + k + '"' + (k === value ? ' selected' : '') + '>' + labels[k] + '</option>';
    }).join('');
    return '<select class="etat-select ' + cssClass + ' v-' + value + '">' + opts + '</select>';
  }

  // ===================== CSV =====================
  function csvField(v) {
    v = String(v == null ? '' : v);
    if (/[",\n;]/.test(v)) return '"' + v.replace(/"/g, '""') + '"';
    return v;
  }
  function downloadCsv(filename, headers, rows) {
    var lines = [headers.map(csvField).join(',')];
    rows.forEach(function (r) { lines.push(r.map(csvField).join(',')); });
    var blob = new Blob(['﻿' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
    var url = URL.createObjectURL(blob);
    var a = document.createElement('a');
    a.href = url; a.download = filename;
    document.body.appendChild(a); a.click(); a.remove();
    setTimeout(function () { URL.revokeObjectURL(url); }, 2000);
  }

  // ===================== détail (lecture) =====================
  var detailDialog = document.getElementById('detailDialog');
  document.getElementById('detailClose').addEventListener('click', function () { detailDialog.close(); });
  detailDialog.addEventListener('click', function (e) { if (e.target === detailDialog) detailDialog.close(); });
  function openDetail(title, rows) {
    document.getElementById('detailTitle').textContent = title;
    var el = document.getElementById('detailRows');
    el.innerHTML = '';
    rows.forEach(function (pair) {
      var row = document.createElement('div'); row.className = 'dd-row';
      row.innerHTML = '<span></span><span></span>';
      row.children[0].textContent = pair[0];
      row.children[1].textContent = pair[1] || '—';
      el.appendChild(row);
    });
    detailDialog.showModal();
  }

  // ===================== onglets =====================
  document.querySelectorAll('.tb-tab').forEach(function (link) {
    link.addEventListener('click', function () {
      document.querySelectorAll('.tb-tab').forEach(function (l) { l.classList.remove('active'); });
      document.querySelectorAll('.panel').forEach(function (p) { p.classList.remove('active'); });
      link.classList.add('active');
      var tab = link.getAttribute('data-tab');
      document.getElementById('panel-' + tab).classList.add('active');
      var titles = { instruments: 'Instruments', events: 'Événements', gallery: 'Galerie', bibliotheque: 'Bibliothèque', 'formation-media': 'Formation Média', registrations: 'Inscrits', settings: 'Paramètres' };
      var leads = {
        instruments: 'Gestion et publication des instruments et équipements sur <b>REATM RECORDS</b>.',
        events: 'Chaque publication part directement sur <b>REATM RECORDS</b> — visible sur le site en quelques minutes.',
        gallery: 'Le mur « Aperçu en images » de la page Production.',
        bibliotheque: 'Les documents PDF (accords, paroles) de la bibliothèque Academy.',
        'formation-media': 'Les modules « Nos formations en images » de la page Formation Média.',
        registrations: 'Suivi des participants et demandes d\'inscription, événements et Academy confondus.',
        settings: 'Ton mot de passe et les comptes qui ont accès à ce tableau de bord.',
      };
      document.getElementById('mainTitle').textContent = titles[tab] || '';
      document.getElementById('mainLead').innerHTML = leads[tab] || '';
      if (tab === 'gallery') loadGallery();
      if (tab === 'bibliotheque') loadBiblio();
      if (tab === 'formation-media') loadFormationMedia();
      if (tab === 'registrations') loadInscrits();
      if (tab === 'settings') loadAdmins();
    });
  });

  // ===================== zones de dépôt de fichiers =====================
  function wireDrop(dropId, inputId, previewsId, multiple, onChange, acceptRegex) {
    var drop = document.getElementById(dropId), input = document.getElementById(inputId), previews = document.getElementById(previewsId);
    var accept = acceptRegex || /^image\//;
    var files = [];
    function render() {
      previews.innerHTML = '';
      files.forEach(function (f, i) {
        var chip = document.createElement('div'); chip.className = 'preview-chip';
        if (/^image\//.test(f.type)) {
          chip.innerHTML = '<img src="' + URL.createObjectURL(f) + '"/><button type="button" aria-label="Retirer">&times;</button>';
        } else {
          chip.innerHTML = '<span class="preview-file" title="' + escHtml(f.name) + '"><i class="fas fa-file-pdf"></i>' + escHtml(f.name) + '</span><button type="button" aria-label="Retirer">&times;</button>';
        }
        chip.querySelector('button').addEventListener('click', function () { files.splice(i, 1); render(); });
        previews.appendChild(chip);
      });
      if (onChange) onChange();
    }
    drop.addEventListener('click', function () { input.click(); });
    drop.addEventListener('dragover', function (e) { e.preventDefault(); drop.classList.add('over'); });
    drop.addEventListener('dragleave', function () { drop.classList.remove('over'); });
    drop.addEventListener('drop', function (e) {
      e.preventDefault(); drop.classList.remove('over');
      addFiles(e.dataTransfer.files);
    });
    input.addEventListener('change', function () { addFiles(input.files); input.value = ''; });
    function addFiles(list) {
      var arr = Array.prototype.slice.call(list).filter(function (f) { return accept.test(f.type); });
      if (!multiple) { files = arr.slice(0, 1); } else { files = files.concat(arr); }
      render();
    }
    return {
      getFiles: function () { return files; },
      reset: function () { files = []; render(); },
    };
  }

  var instDrop = wireDrop('instDrop', 'instFiles', 'instPreviews', true);
  var instCouvDrop = wireDrop('instCouvDrop', 'instCouvFile', 'instCouvPreview', false);
  var evtDrop = wireDrop('evtDrop', 'evtFiles', 'evtPreviews', false, function () { updateEvtPreview(); });
  var galDrop = wireDrop('galDrop', 'galFiles', 'galPreviews', true);
  var bkPdfDrop = wireDrop('bkPdfDrop', 'bkPdfFile', 'bkPdfPreview', false, null, /^application\/pdf$/);
  var bkVigDrop = wireDrop('bkVigDrop', 'bkVigFile', 'bkVigPreview', false);
  var fmDrop = wireDrop('fmDrop', 'fmFiles', 'fmPreviews', false);

  // Capture de la 1ʳᵉ page d'un PDF dans le navigateur (évite toute dépendance à un
  // binaire serveur comme pdftoppm/Ghostscript, absent ou peu fiable sur certains
  // hébergements mutualisés) : utilisée comme couverture quand l'admin n'en fournit pas.
  if (typeof pdfjsLib !== 'undefined') {
    pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
  }
  function genererCouverturePdf(file) {
    if (typeof pdfjsLib === 'undefined') return Promise.resolve(null);
    return file.arrayBuffer().then(function (buf) {
      return pdfjsLib.getDocument({ data: buf }).promise;
    }).then(function (pdf) {
      return pdf.getPage(1);
    }).then(function (page) {
      var base = page.getViewport({ scale: 1 });
      var scale = Math.min(3, 1400 / base.width);
      var viewport = page.getViewport({ scale: scale });
      var canvas = document.createElement('canvas');
      canvas.width = Math.max(1, Math.round(viewport.width));
      canvas.height = Math.max(1, Math.round(viewport.height));
      var ctx = canvas.getContext('2d');
      ctx.fillStyle = '#ffffff';
      ctx.fillRect(0, 0, canvas.width, canvas.height);
      return page.render({ canvasContext: ctx, viewport: viewport }).promise.then(function () {
        return new Promise(function (resolve) {
          canvas.toBlob(function (blob) {
            resolve(blob ? new File([blob], 'couverture-auto.jpg', { type: 'image/jpeg' }) : null);
          }, 'image/jpeg', 0.86);
        });
      });
    }).catch(function (err) {
      console.error('Génération de couverture automatique impossible :', err);
      return null;
    });
  }

  function renderExistingChips(containerId, photos, onRemove) {
    var el = document.getElementById(containerId);
    el.innerHTML = '';
    (photos || []).forEach(function (p) {
      var chip = document.createElement('div'); chip.className = 'preview-chip existing';
      chip.innerHTML = '<img src="../' + p + '"/><button type="button" aria-label="Retirer">&times;</button>';
      chip.querySelector('button').addEventListener('click', function () { chip.remove(); onRemove(p); });
      el.appendChild(chip);
    });
  }

  // ===================== segment achat / location =====================
  var instSection = 'achat';
  document.querySelectorAll('#instSeg button').forEach(function (b) {
    b.addEventListener('click', function () {
      document.querySelectorAll('#instSeg button').forEach(function (x) { x.classList.remove('on'); });
      b.classList.add('on');
      instSection = b.getAttribute('data-val');
      document.getElementById('segHint').textContent = instSection === 'achat'
        ? 'Le Store vend cet instrument — neuf ou d’occasion.'
        : 'Le Store loue cet instrument à la séance, à la journée ou pour un événement.';
    });
  });

  // ===================== formulaire Instruments =====================
  var instEditId = null;
  var instRemovePhotoIds = [];
  var instRemoveCouverture = false;
  var instItemsAll = [];

  function resetInstForm() {
    document.getElementById('instForm').reset();
    instEditId = null;
    instRemovePhotoIds = [];
    instRemoveCouverture = false;
    instDrop.reset();
    instCouvDrop.reset();
    renderExistingChips('instExisting', [], function () {});
    renderExistingChips('instCouvExisting', [], function () {});
    document.getElementById('instEditBanner').hidden = true;
    document.getElementById('instTitle').textContent = 'Ajouter un instrument';
    document.getElementById('instSubmitLabel').textContent = 'Publier sur le site';
    document.querySelectorAll('#instSeg button').forEach(function (x) { x.classList.toggle('on', x.getAttribute('data-val') === 'achat'); });
    instSection = 'achat';
    document.getElementById('instEtat').value = 'disponible';
    document.getElementById('instAffichageEntier').checked = false;
  }

  document.getElementById('instCancelEdit').addEventListener('click', resetInstForm);

  document.getElementById('instForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var btn = document.getElementById('instSubmit');
    var nom = document.getElementById('instNom').value.trim();
    if (!nom) { toast('err', 'Le nom est requis.'); return; }

    var fd = new FormData();
    fd.append('action', instEditId ? 'update' : 'create');
    if (instEditId) fd.append('id', instEditId);
    fd.append('section', instSection);
    fd.append('nom', nom);
    fd.append('categorie', document.getElementById('instCat').value.trim());
    fd.append('reference', document.getElementById('instRef').value.trim());
    fd.append('etat', document.getElementById('instEtat').value);
    fd.append('affichage_entier', document.getElementById('instAffichageEntier').checked ? '1' : '0');
    if (instRemovePhotoIds.length) fd.append('remove_photo_ids', JSON.stringify(instRemovePhotoIds));
    instDrop.getFiles().forEach(function (f) { fd.append('photos[]', f); });
    var couvFile = instCouvDrop.getFiles()[0];
    if (couvFile) fd.append('couverture', couvFile);
    else if (instRemoveCouverture) fd.append('remove_couverture', '1');

    btn.classList.add('is-loading'); btn.disabled = true;
    fetch('../api/store_items.php', { method: 'POST', body: fd })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, body: j }; }); })
      .then(function (res) {
        btn.classList.remove('is-loading'); btn.disabled = false;
        if (!res.ok) { toast('err', res.body.error || 'Échec de la publication.'); return; }
        toast('ok', instEditId ? 'Instrument mis à jour.' : 'Instrument publié.');
        logRow('instLog', 'ok', nom, instEditId ? 'Modifié' : 'Ajouté au catalogue');
        resetInstForm();
        loadCatalogue();
      })
      .catch(function () { btn.classList.remove('is-loading'); btn.disabled = false; toast('err', 'Connexion impossible.'); });
  });

  function entrerEditionFiche(item) {
    instEditId = item.id;
    instRemovePhotoIds = [];
    instRemoveCouverture = false;
    document.getElementById('instEditBanner').hidden = false;
    document.getElementById('instEditNom').textContent = item.nom;
    document.getElementById('instTitle').textContent = 'Modifier un instrument';
    document.getElementById('instSubmitLabel').textContent = 'Enregistrer les modifications';
    document.getElementById('instNom').value = item.nom;
    document.getElementById('instCat').value = item.categorie;
    document.getElementById('instRef').value = item.reference;
    document.getElementById('instEtat').value = item.etat || 'disponible';
    document.getElementById('instAffichageEntier').checked = !!(item.affichage_entier && item.affichage_entier != '0');
    document.querySelectorAll('#instSeg button').forEach(function (x) { x.classList.toggle('on', x.getAttribute('data-val') === item.section); });
    instSection = item.section;
    instDrop.reset();
    instCouvDrop.reset();
    renderExistingChips('instExisting', item.photos, function (removedPath) {
      var idx = item.photos.indexOf(removedPath);
      if (item.photo_ids && item.photo_ids[idx] != null) instRemovePhotoIds.push(item.photo_ids[idx]);
    });
    renderExistingChips('instCouvExisting', item.couverture ? [item.couverture] : [], function () {
      instRemoveCouverture = true;
    });
    document.getElementById('instForm').scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  function supprimerFiche(item) {
    var fd = new FormData(); fd.append('action', 'delete'); fd.append('id', item.id);
    return fetch('../api/store_items.php', { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (j.error) throw new Error(j.error);
        toast('ok', 'Instrument supprimé.');
        logRow('instLog', 'del', item.nom, 'Retiré du catalogue');
        loadCatalogue();
      });
  }

  function changerEtatFiche(item, nouvelEtat) {
    var fd = new FormData(); fd.append('action', 'set_etat'); fd.append('id', item.id); fd.append('etat', nouvelEtat);
    return fetch('../api/store_items.php', { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (j.error) throw new Error(j.error);
        toast('ok', 'État mis à jour.');
        logRow('instLog', 'ok', item.nom, 'État → ' + (ETAT_LABELS[nouvelEtat] || nouvelEtat));
        loadCatalogue();
      });
  }

  function renderInstGrid() {
    var list = document.getElementById('instList');
    var q = document.getElementById('instSearch').value.trim().toLowerCase();
    var fEtat = document.getElementById('instFilterEtat').value;
    var fSection = document.getElementById('instFilterSection').value;

    var filtered = instItemsAll.filter(function (it) {
      if (fEtat && (it.etat || 'disponible') !== fEtat) return false;
      if (fSection && it.section !== fSection) return false;
      if (q && (it.nom + ' ' + it.categorie).toLowerCase().indexOf(q) === -1) return false;
      return true;
    });

    list.innerHTML = '';
    if (!filtered.length) { list.innerHTML = '<div class="cat-loading">Aucun instrument ne correspond.</div>'; return; }
    filtered.forEach(function (it) {
      var card = document.createElement('div'); card.className = 'inst-card'; card.draggable = true;
      card.dataset.id = it.id;
      var couvAffichee = it.couverture || (it.photos && it.photos[0]);
      var vignette = couvAffichee
        ? '<div class="ic-th" style="background-image:url(\'../' + couvAffichee + '\')"></div>'
        : '<div class="ic-th"><i class="fas fa-music"></i></div>';
      card.innerHTML = vignette +
        '<span class="ic-drag" title="Glisser pour réordonner" aria-hidden="true"><i class="fas fa-grip-vertical"></i></span>' +
        '<div class="ic-body"><div class="ic-top"><span class="ic-nom"></span></div><span class="ic-cat"></span>' +
        '<div class="ic-foot"><span class="ic-tag"></span><span class="ic-etat"></span></div>' +
        '<div class="ic-foot" style="margin-top:10px"><span class="acts2"></span></div></div>';
      card.querySelector('.ic-nom').textContent = it.nom;
      card.querySelector('.ic-cat').textContent = it.categorie || '—';
      card.querySelector('.ic-tag').textContent = it.section === 'achat' ? 'Achat' : 'Location';
      card.querySelector('.ic-etat').innerHTML = buildEtatSelect('inst-etat', it.etat || 'disponible', ETAT_LABELS);
      card.querySelector('.acts2').innerHTML = iconeBouton(it.nom);
      card.querySelector('.etat-select').addEventListener('change', function (ev) {
        var val = ev.target.value;
        card.classList.add('is-busy');
        changerEtatFiche(it, val).catch(function (e) { toast('err', e.message); }).finally(function () { card.classList.remove('is-busy'); });
      });
      card.querySelector('.acts2 .edit').addEventListener('click', function () { entrerEditionFiche(it); });
      card.querySelector('.acts2 .del').addEventListener('click', function (e) {
        armerConfirmation(e.currentTarget, function () { card.classList.add('is-busy'); return supprimerFiche(it); });
      });
      card.addEventListener('dragstart', function (e) {
        instDragId = it.id;
        card.classList.add('dragging');
        e.dataTransfer.effectAllowed = 'move';
      });
      card.addEventListener('dragend', function () {
        card.classList.remove('dragging');
        document.querySelectorAll('.inst-card.drag-over').forEach(function (c) { c.classList.remove('drag-over'); });
      });
      card.addEventListener('dragover', function (e) {
        if (instDragId == null || instDragId === it.id) return;
        e.preventDefault();
        e.dataTransfer.dropEffect = 'move';
        card.classList.add('drag-over');
      });
      card.addEventListener('dragleave', function () { card.classList.remove('drag-over'); });
      card.addEventListener('drop', function (e) {
        e.preventDefault();
        card.classList.remove('drag-over');
        if (instDragId == null || instDragId === it.id) return;
        deplacerInstrument(instDragId, it.id);
        instDragId = null;
      });
      list.appendChild(card);
    });
  }

  var instDragId = null;

  function deplacerInstrument(idDeplace, idCible) {
    var fromIdx = instItemsAll.findIndex(function (x) { return x.id === idDeplace; });
    var toIdx = instItemsAll.findIndex(function (x) { return x.id === idCible; });
    if (fromIdx === -1 || toIdx === -1) return;
    if (instItemsAll[fromIdx].section !== instItemsAll[toIdx].section) {
      toast('err', 'Impossible de mélanger achat et location.');
      return;
    }
    var moved = instItemsAll.splice(fromIdx, 1)[0];
    var newToIdx = instItemsAll.findIndex(function (x) { return x.id === idCible; });
    instItemsAll.splice(newToIdx, 0, moved);
    renderInstGrid();

    var section = moved.section;
    var ids = instItemsAll.filter(function (x) { return x.section === section; }).map(function (x) { return x.id; });
    var fd = new FormData();
    fd.append('action', 'reorder');
    fd.append('ids', JSON.stringify(ids));
    fetch('../api/store_items.php', { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (j) { if (j.error) throw new Error(j.error); })
      .catch(function (e) { toast('err', e.message || 'Échec de la réorganisation.'); loadCatalogue(); });
  }

  function updateInstStats() {
    var total = instItemsAll.length;
    var dispo = instItemsAll.filter(function (it) { return (it.etat || 'disponible') === 'disponible'; }).length;
    var reserve = instItemsAll.filter(function (it) { return it.etat === 'reserve'; }).length;
    var maint = instItemsAll.filter(function (it) { return it.etat === 'maintenance'; }).length;
    document.getElementById('instStatTotal').textContent = total;
    document.getElementById('instStatDispo').textContent = dispo;
    document.getElementById('instStatReserve').textContent = reserve;
    document.getElementById('instStatMaint').textContent = maint;
  }

  function loadCatalogue() {
    var list = document.getElementById('instList');
    fetch('../api/store_items.php?action=list')
      .then(function (r) { return r.json(); })
      .then(function (j) {
        instItemsAll = j.items || [];
        updateInstStats();
        renderInstGrid();
      })
      .catch(function (err) { list.innerHTML = '<div class="cat-loading">Lecture impossible : ' + escHtml(err.message) + '</div>'; });
  }

  ['instSearch', 'instFilterEtat', 'instFilterSection'].forEach(function (id) {
    document.getElementById(id).addEventListener('input', renderInstGrid);
    document.getElementById(id).addEventListener('change', renderInstGrid);
  });

  // ===================== formulaire Événements =====================
  var evtEditId = null;
  var evtCurrentPhoto = '';

  function updateEvtPreview() {
    var titre = document.getElementById('evtTitre').value.trim();
    var tag = document.getElementById('evtTag').value.trim();
    var etat = document.getElementById('evtEtat').value.trim();
    var desc = document.getElementById('evtDesc').value.trim();
    var bouton = document.getElementById('evtBouton').value.trim();
    document.getElementById('evtPvTitle').textContent = titre || 'Nom de l’événement';
    document.getElementById('evtPvTag').textContent = tag || 'À venir';
    document.getElementById('evtPvEtat').textContent = etat || 'Coming soon — date à venir';
    document.getElementById('evtPvDesc').textContent = desc || 'La description apparaîtra ici.';
    document.getElementById('evtPvBtn').textContent = bouton || 'Être prévenu';

    var photoEl = document.getElementById('evtPvPhoto');
    var files = evtDrop.getFiles();
    if (files[0]) {
      photoEl.style.backgroundImage = "url('" + URL.createObjectURL(files[0]) + "')";
      photoEl.textContent = '';
    } else if (evtCurrentPhoto) {
      photoEl.style.backgroundImage = "url('../" + evtCurrentPhoto + "')";
      photoEl.textContent = '';
    } else {
      photoEl.style.backgroundImage = '';
      photoEl.textContent = "Pas d'affiche";
    }
  }
  document.getElementById('evtForm').addEventListener('input', updateEvtPreview);

  function resetEvtForm() {
    document.getElementById('evtForm').reset();
    evtEditId = null;
    evtCurrentPhoto = '';
    evtDrop.reset();
    renderExistingChips('evtExisting', [], function () {});
    document.getElementById('evtEditBanner').hidden = true;
    document.getElementById('evtTitleLabel').textContent = 'Annoncer un événement';
    document.getElementById('evtSubmitLabel').textContent = 'Publier sur le site';
    document.getElementById('evtBouton').value = 'Être prévenu';
    document.getElementById('evtInscriptionActive').checked = false;
    updateEvtPreview();
  }

  document.getElementById('evtCancelEdit').addEventListener('click', resetEvtForm);

  document.getElementById('evtForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var btn = document.getElementById('evtSubmit');
    var nom = document.getElementById('evtTitre').value.trim();
    if (!nom) { toast('err', 'Le titre est requis.'); return; }

    var fd = new FormData();
    fd.append('action', evtEditId ? 'update' : 'create');
    if (evtEditId) fd.append('id', evtEditId);
    fd.append('nom', nom);
    fd.append('tagline', document.getElementById('evtTag').value.trim());
    fd.append('etat', document.getElementById('evtEtat').value.trim());
    fd.append('description', document.getElementById('evtDesc').value.trim());
    fd.append('bouton_texte', document.getElementById('evtBouton').value.trim());
    fd.append('inscription_active', document.getElementById('evtInscriptionActive').checked ? '1' : '');
    var files = evtDrop.getFiles();
    if (files[0]) fd.append('photo', files[0]);

    btn.classList.add('is-loading'); btn.disabled = true;
    fetch('../api/events.php', { method: 'POST', body: fd })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, body: j }; }); })
      .then(function (res) {
        btn.classList.remove('is-loading'); btn.disabled = false;
        if (!res.ok) { toast('err', res.body.error || 'Échec de la publication.'); return; }
        toast('ok', evtEditId ? 'Événement mis à jour.' : 'Événement publié.');
        logRow('evtLog', 'ok', nom, evtEditId ? 'Modifié' : 'Ajouté aux prestations internes');
        resetEvtForm();
        loadEvents();
      })
      .catch(function () { btn.classList.remove('is-loading'); btn.disabled = false; toast('err', 'Connexion impossible.'); });
  });

  function entrerEditionEvt(item) {
    evtEditId = item.id;
    evtCurrentPhoto = item.photo || '';
    document.getElementById('evtEditBanner').hidden = false;
    document.getElementById('evtEditNom').textContent = item.nom;
    document.getElementById('evtTitleLabel').textContent = 'Modifier un événement';
    document.getElementById('evtSubmitLabel').textContent = 'Enregistrer les modifications';
    document.getElementById('evtTitre').value = item.nom;
    document.getElementById('evtTag').value = item.tagline;
    document.getElementById('evtEtat').value = item.etat;
    document.getElementById('evtDesc').value = item.description;
    document.getElementById('evtBouton').value = item.bouton_texte;
    document.getElementById('evtInscriptionActive').checked = !!(item.inscription_active | 0);
    evtDrop.reset();
    renderExistingChips('evtExisting', item.photo ? [item.photo] : [], function () { evtCurrentPhoto = ''; updateEvtPreview(); });
    updateEvtPreview();
    document.getElementById('evtForm').scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  function supprimerEvt(item) {
    var fd = new FormData(); fd.append('action', 'delete'); fd.append('id', item.id);
    return fetch('../api/events.php', { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (j.error) throw new Error(j.error);
        toast('ok', 'Événement supprimé.');
        logRow('evtLog', 'del', item.nom, 'Retiré des prestations internes');
        loadEvents();
      });
  }

  function loadEvents() {
    var list = document.getElementById('evtList');
    fetch('../api/events.php?action=list')
      .then(function (r) { return r.json(); })
      .then(function (j) {
        var items = j.items || [];
        list.innerHTML = '';
        if (!items.length) { list.innerHTML = '<div class="cat-loading">Aucun événement.</div>'; return; }
        items.forEach(function (it) {
          var row = document.createElement('div'); row.className = 'cat-item';
          row.innerHTML = '<span class="th" style="background-image:url(\'../' + it.photo + '\')"></span>' +
            '<span class="tx"><b></b><span></span></span><span class="acts2"></span>';
          row.querySelector('.tx b').textContent = it.nom;
          row.querySelector('.tx span').textContent = it.tagline;
          row.querySelector('.acts2').innerHTML = iconeBouton(it.nom);
          row.querySelector('.acts2 .edit').addEventListener('click', function () { entrerEditionEvt(it); });
          row.querySelector('.acts2 .del').addEventListener('click', function (e) {
            armerConfirmation(e.currentTarget, function () { row.classList.add('is-busy'); return supprimerEvt(it); });
          });
          list.appendChild(row);
        });
      })
      .catch(function (err) { list.innerHTML = '<div class="cat-loading">Lecture impossible : ' + escHtml(err.message) + '</div>'; });
  }

  // ===================== Galerie (mur « Aperçu en images », page Production) =====================
  document.getElementById('galSubmit').addEventListener('click', function () {
    var btn = document.getElementById('galSubmit');
    var files = galDrop.getFiles();
    if (!files.length) { toast('err', 'Ajoutez au moins une photo.'); return; }

    var fd = new FormData();
    fd.append('action', 'create');
    files.forEach(function (f) { fd.append('photos[]', f); });

    btn.classList.add('is-loading'); btn.disabled = true;
    fetch('../api/production_gallery.php', { method: 'POST', body: fd })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, body: j }; }); })
      .then(function (res) {
        btn.classList.remove('is-loading'); btn.disabled = false;
        if (!res.ok) { toast('err', res.body.error || 'Échec de la publication.'); return; }
        toast('ok', (res.body.items.length > 1 ? 'Photos ajoutées.' : 'Photo ajoutée.'));
        logRow('galLog', 'ok', 'Galerie', res.body.items.length + ' photo(s) ajoutée(s)');
        galDrop.reset();
        loadGallery();
      })
      .catch(function () { btn.classList.remove('is-loading'); btn.disabled = false; toast('err', 'Connexion impossible.'); });
  });

  function supprimerPhotoGalerie(item) {
    var fd = new FormData(); fd.append('action', 'delete'); fd.append('id', item.id);
    return fetch('../api/production_gallery.php', { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (j.error) throw new Error(j.error);
        toast('ok', 'Photo supprimée.');
        logRow('galLog', 'del', 'Galerie', 'Photo retirée du mur');
        loadGallery();
      });
  }

  function loadGallery() {
    var grid = document.getElementById('galGrid');
    fetch('../api/production_gallery.php?action=list')
      .then(function (r) { return r.json(); })
      .then(function (j) {
        var items = j.items || [];
        grid.innerHTML = '';
        if (!items.length) { grid.innerHTML = '<div class="cat-loading">Aucune photo pour l’instant.</div>'; return; }
        items.forEach(function (it) {
          var card = document.createElement('div'); card.className = 'gal-card';
          card.style.backgroundImage = "url('../" + it.chemin + "')";
          card.innerHTML = '<button type="button" class="gal-del" title="Supprimer" aria-label="Supprimer cette photo">' + SVG_TRASH + '</button>';
          card.querySelector('.gal-del').addEventListener('click', function (e) {
            armerConfirmation(e.currentTarget, function () { card.classList.add('is-busy'); return supprimerPhotoGalerie(it); });
          });
          grid.appendChild(card);
        });
      })
      .catch(function (err) { grid.innerHTML = '<div class="cat-loading">Lecture impossible : ' + escHtml(err.message) + '</div>'; });
  }

  // ===================== Bibliothèque (documents PDF) =====================
  var bkType = 'accords';
  document.querySelectorAll('#bkSeg button').forEach(function (b) {
    b.addEventListener('click', function () {
      document.querySelectorAll('#bkSeg button').forEach(function (x) { x.classList.remove('on'); });
      b.classList.add('on');
      bkType = b.getAttribute('data-val');
    });
  });

  var bkEditId = null;

  function resetBkForm() {
    document.getElementById('bkForm').reset();
    bkEditId = null;
    bkPdfDrop.reset();
    bkVigDrop.reset();
    renderExistingChips('bkVigExisting', [], function () {});
    document.getElementById('bkEditBanner').hidden = true;
    document.getElementById('bkFormTitle').textContent = 'Ajouter un document';
    document.getElementById('bkSubmitLabel').textContent = 'Publier sur le site';
    document.getElementById('bkPdfRequis').textContent = '— requis';
    document.getElementById('bkVigRequis').textContent = '— optionnelle : sans image, une capture de la 1ʳᵉ page du PDF est utilisée automatiquement';
    document.querySelectorAll('#bkSeg button').forEach(function (x) { x.classList.toggle('on', x.getAttribute('data-val') === 'accords'); });
    bkType = 'accords';
  }

  document.getElementById('bkCancelEdit').addEventListener('click', resetBkForm);

  document.getElementById('bkForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var btn = document.getElementById('bkSubmit');
    var titre = document.getElementById('bkTitre').value.trim();
    if (!titre) { toast('err', 'Le titre est requis.'); return; }

    var pdfFile = bkPdfDrop.getFiles()[0];
    var vigFile = bkVigDrop.getFiles()[0];

    btn.classList.add('is-loading'); btn.disabled = true;
    Promise.resolve(!vigFile && pdfFile ? genererCouverturePdf(pdfFile) : vigFile || null)
      .then(function (finalVigFile) {
        var fd = new FormData();
        fd.append('action', bkEditId ? 'update' : 'create');
        if (bkEditId) fd.append('id', bkEditId);
        fd.append('titre', titre);
        fd.append('auteur', document.getElementById('bkAuteur').value.trim());
        fd.append('type', bkType);
        fd.append('gamme', document.getElementById('bkGamme').value.trim());
        if (pdfFile) fd.append('pdf', pdfFile);
        if (finalVigFile) fd.append('vignette', finalVigFile);
        return fetch('../api/bibliotheque.php', { method: 'POST', body: fd })
          .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, body: j }; }); });
      })
      .then(function (res) {
        btn.classList.remove('is-loading'); btn.disabled = false;
        if (!res.ok) { toast('err', res.body.error || 'Échec de la publication.'); return; }
        toast('ok', bkEditId ? 'Document mis à jour.' : 'Document publié.');
        logRow('bkLog', 'ok', titre, bkEditId ? 'Modifié' : 'Ajouté à la bibliothèque');
        resetBkForm();
        loadBiblio();
      })
      .catch(function () { btn.classList.remove('is-loading'); btn.disabled = false; toast('err', 'Connexion impossible.'); });
  });

  function entrerEditionBk(item) {
    bkEditId = item.id;
    document.getElementById('bkEditBanner').hidden = false;
    document.getElementById('bkEditTitre').textContent = item.titre;
    document.getElementById('bkFormTitle').textContent = 'Modifier un document';
    document.getElementById('bkSubmitLabel').textContent = 'Enregistrer les modifications';
    document.getElementById('bkPdfRequis').textContent = '— laissez vide pour garder le PDF actuel';
    document.getElementById('bkVigRequis').textContent = '— laissez vide pour garder la vignette actuelle';
    document.getElementById('bkTitre').value = item.titre;
    document.getElementById('bkAuteur').value = item.auteur;
    document.getElementById('bkGamme').value = item.gamme;
    document.querySelectorAll('#bkSeg button').forEach(function (x) { x.classList.toggle('on', x.getAttribute('data-val') === item.type); });
    bkType = item.type;
    bkPdfDrop.reset();
    bkVigDrop.reset();
    renderExistingChips('bkVigExisting', [item.vignette], function () {});
    document.getElementById('bkForm').scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  function supprimerBk(item) {
    var fd = new FormData(); fd.append('action', 'delete'); fd.append('id', item.id);
    return fetch('../api/bibliotheque.php', { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (j.error) throw new Error(j.error);
        toast('ok', 'Document supprimé.');
        logRow('bkLog', 'del', item.titre, 'Retiré de la bibliothèque');
        loadBiblio();
      });
  }

  function loadBiblio() {
    var list = document.getElementById('bkList');
    fetch('../api/bibliotheque.php?action=list')
      .then(function (r) { return r.json(); })
      .then(function (j) {
        var items = j.items || [];
        list.innerHTML = '';
        if (!items.length) { list.innerHTML = '<div class="cat-loading">Bibliothèque vide.</div>'; return; }
        items.forEach(function (it) {
          var row = document.createElement('div'); row.className = 'cat-item';
          row.innerHTML = '<span class="th" style="background-image:url(\'../' + it.vignette + '\')"></span>' +
            '<span class="tx"><b></b><span></span></span><span class="tag"></span><span class="acts2"></span>';
          row.querySelector('.tx b').textContent = it.titre;
          row.querySelector('.tx span').textContent = it.auteur;
          row.querySelector('.tag').textContent = it.type === 'paroles' ? 'Paroles' : 'Accords';
          row.querySelector('.acts2').innerHTML = iconeBouton(it.titre);
          row.querySelector('.acts2 .edit').addEventListener('click', function () { entrerEditionBk(it); });
          row.querySelector('.acts2 .del').addEventListener('click', function (e) {
            armerConfirmation(e.currentTarget, function () { row.classList.add('is-busy'); return supprimerBk(it); });
          });
          list.appendChild(row);
        });
      })
      .catch(function (err) { list.innerHTML = '<div class="cat-loading">Lecture impossible : ' + escHtml(err.message) + '</div>'; });
  }

  // ===================== Formation Média (modules « Nos formations en images ») =====================
  var fmEditId = null;

  function resetFmForm() {
    document.getElementById('fmForm').reset();
    fmEditId = null;
    fmDrop.reset();
    renderExistingChips('fmExisting', [], function () {});
    document.getElementById('fmEditBanner').hidden = true;
    document.getElementById('fmFormTitle').textContent = 'Ajouter une formation';
    document.getElementById('fmSubmitLabel').textContent = 'Publier sur le site';
    document.getElementById('fmPhotoRequis').textContent = '— requise';
  }

  document.getElementById('fmCancelEdit').addEventListener('click', resetFmForm);

  document.getElementById('fmForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var btn = document.getElementById('fmSubmit');
    var titre = document.getElementById('fmTitre').value.trim();
    if (!titre) { toast('err', 'Le titre est requis.'); return; }

    var fd = new FormData();
    fd.append('action', fmEditId ? 'update' : 'create');
    if (fmEditId) fd.append('id', fmEditId);
    fd.append('titre', titre);
    fd.append('description', document.getElementById('fmDesc').value.trim());
    var files = fmDrop.getFiles();
    if (files[0]) fd.append('photo', files[0]);

    btn.classList.add('is-loading'); btn.disabled = true;
    fetch('../api/formation_media.php', { method: 'POST', body: fd })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, body: j }; }); })
      .then(function (res) {
        btn.classList.remove('is-loading'); btn.disabled = false;
        if (!res.ok) { toast('err', res.body.error || 'Échec de la publication.'); return; }
        toast('ok', fmEditId ? 'Formation mise à jour.' : 'Formation publiée.');
        logRow('fmLog', 'ok', titre, fmEditId ? 'Modifiée' : 'Ajoutée à la page');
        resetFmForm();
        loadFormationMedia();
      })
      .catch(function () { btn.classList.remove('is-loading'); btn.disabled = false; toast('err', 'Connexion impossible.'); });
  });

  function entrerEditionFm(item) {
    fmEditId = item.id;
    document.getElementById('fmEditBanner').hidden = false;
    document.getElementById('fmEditTitre').textContent = item.titre;
    document.getElementById('fmFormTitle').textContent = 'Modifier une formation';
    document.getElementById('fmSubmitLabel').textContent = 'Enregistrer les modifications';
    document.getElementById('fmPhotoRequis').textContent = '— laissez vide pour garder l\'affiche actuelle';
    document.getElementById('fmTitre').value = item.titre;
    document.getElementById('fmDesc').value = item.description;
    fmDrop.reset();
    renderExistingChips('fmExisting', item.photo ? [item.photo] : [], function () {});
    document.getElementById('fmForm').scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  function supprimerFm(item) {
    var fd = new FormData(); fd.append('action', 'delete'); fd.append('id', item.id);
    return fetch('../api/formation_media.php', { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (j.error) throw new Error(j.error);
        toast('ok', 'Formation supprimée.');
        logRow('fmLog', 'del', item.titre, 'Retirée de la page');
        loadFormationMedia();
      });
  }

  function loadFormationMedia() {
    var list = document.getElementById('fmList');
    fetch('../api/formation_media.php?action=list')
      .then(function (r) { return r.json(); })
      .then(function (j) {
        var items = j.items || [];
        list.innerHTML = '';
        if (!items.length) { list.innerHTML = '<div class="cat-loading">Aucune formation.</div>'; return; }
        items.forEach(function (it) {
          var row = document.createElement('div'); row.className = 'cat-item';
          row.innerHTML = '<span class="th" style="background-image:url(\'../' + it.photo + '\')"></span>' +
            '<span class="tx"><b></b><span></span></span><span class="acts2"></span>';
          row.querySelector('.tx b').textContent = it.titre;
          row.querySelector('.tx span').textContent = it.description;
          row.querySelector('.acts2').innerHTML = iconeBouton(it.titre);
          row.querySelector('.acts2 .edit').addEventListener('click', function () { entrerEditionFm(it); });
          row.querySelector('.acts2 .del').addEventListener('click', function (e) {
            armerConfirmation(e.currentTarget, function () { row.classList.add('is-busy'); return supprimerFm(it); });
          });
          list.appendChild(row);
        });
      })
      .catch(function (err) { list.innerHTML = '<div class="cat-loading">Lecture impossible : ' + escHtml(err.message) + '</div>'; });
  }

  // ===================== Inscrits : Événements + Academy =====================
  var regItemsAll = [];
  var acaItemsAll = [];
  var regFiltered = [];
  var acaFiltered = [];

  function populateDistinct(selectId, values) {
    var sel = document.getElementById(selectId);
    var current = sel.value;
    var distinct = Array.from(new Set(values.filter(Boolean)));
    sel.innerHTML = '<option value="">' + sel.options[0].textContent + '</option>' +
      distinct.map(function (v) { return '<option value="' + escHtml(v) + '">' + escHtml(v) + '</option>'; }).join('');
    if (distinct.indexOf(current) !== -1) sel.value = current;
  }

  function supprimerInscrit(api, item, reload) {
    var fd = new FormData(); fd.append('action', 'delete'); fd.append('id', item.id);
    return fetch(api, { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (j.error) throw new Error(j.error);
        toast('ok', 'Inscription supprimée.');
        reload();
      });
  }

  function changerStatutInscrit(api, item, statut, reload) {
    var fd = new FormData(); fd.append('action', 'set_statut'); fd.append('id', item.id); fd.append('statut', statut);
    return fetch(api, { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (j.error) throw new Error(j.error);
        toast('ok', 'Statut mis à jour.');
        reload();
      });
  }

  function renderRegTable() {
    var tbody = document.getElementById('regTableBody');
    var q = document.getElementById('regSearch').value.trim().toLowerCase();
    var fEvent = document.getElementById('regFilterEvent').value;
    var fStatut = document.getElementById('regFilterStatut').value;

    regFiltered = regItemsAll.filter(function (it) {
      if (fEvent && it.event_nom !== fEvent) return false;
      if (fStatut && (it.statut || 'en_attente') !== fStatut) return false;
      if (q && (it.nom + ' ' + it.email + ' ' + (it.telephone || '')).toLowerCase().indexOf(q) === -1) return false;
      return true;
    });

    tbody.innerHTML = '';
    if (!regFiltered.length) { tbody.innerHTML = '<tr><td colspan="6" class="table-empty">Aucune inscription ne correspond.</td></tr>'; return; }
    regFiltered.forEach(function (it) {
      var tr = document.createElement('tr');
      tr.innerHTML = '<td class="td-part"><b></b></td><td class="td-part"><b></b><span></span></td><td></td><td></td><td class="td-statut"></td><td><div class="td-acts"></div></td>';
      tr.children[0].querySelector('b').textContent = it.nom;
      tr.children[1].querySelector('b').textContent = it.email;
      tr.children[1].querySelector('span').textContent = it.telephone || '';
      tr.children[2].textContent = it.event_nom || '—';
      tr.children[3].textContent = fmtDate(it.created_at);
      tr.children[4].innerHTML = buildEtatSelect('reg-statut', it.statut || 'en_attente', STATUT_LABELS);
      tr.querySelector('.td-acts').innerHTML = iconesInscrit(it.nom);

      tr.querySelector('.etat-select').addEventListener('change', function (ev) {
        tr.classList.add('is-busy');
        changerStatutInscrit('../api/registrations.php', it, ev.target.value, loadInscrits).catch(function (e) { toast('err', e.message); tr.classList.remove('is-busy'); });
      });
      tr.querySelector('.view').addEventListener('click', function () {
        openDetail('Inscription — ' + it.nom, [
          ['Nom complet', it.nom], ['E-mail', it.email], ['Téléphone', it.telephone],
          ['Événement', it.event_nom], ['Message', it.message], ['Statut', STATUT_LABELS[it.statut || 'en_attente']],
          ['Inscrit le', fmtDateTime(it.created_at)],
        ]);
      });
      tr.querySelector('.edit').addEventListener('click', function () { ouvrirEditionReg(it); });
      tr.querySelector('.del').addEventListener('click', function (e) {
        armerConfirmation(e.currentTarget, function () { tr.classList.add('is-busy'); return supprimerInscrit('../api/registrations.php', it, loadInscrits); });
      });
      tbody.appendChild(tr);
    });
  }

  function renderAcaTable() {
    var tbody = document.getElementById('acaTableBody');
    var q = document.getElementById('acaSearch').value.trim().toLowerCase();
    var fFormation = document.getElementById('acaFilterFormation').value;
    var fStatut = document.getElementById('acaFilterStatut').value;

    acaFiltered = acaItemsAll.filter(function (it) {
      if (fFormation && it.formation !== fFormation) return false;
      if (fStatut && (it.statut || 'en_attente') !== fStatut) return false;
      if (q && (it.prenom + ' ' + it.nom + ' ' + it.email + ' ' + (it.telephone || '')).toLowerCase().indexOf(q) === -1) return false;
      return true;
    });

    tbody.innerHTML = '';
    if (!acaFiltered.length) { tbody.innerHTML = '<tr><td colspan="6" class="table-empty">Aucune inscription ne correspond.</td></tr>'; return; }
    acaFiltered.forEach(function (it) {
      var nomComplet = it.prenom + ' ' + it.nom;
      var tr = document.createElement('tr');
      tr.innerHTML = '<td class="td-part"><b></b></td><td class="td-part"><b></b><span></span></td><td></td><td></td><td class="td-statut"></td><td><div class="td-acts"></div></td>';
      tr.children[0].querySelector('b').textContent = nomComplet;
      tr.children[1].querySelector('b').textContent = it.email;
      tr.children[1].querySelector('span').textContent = it.telephone || '';
      tr.children[2].textContent = (it.formation || '—') + (it.duree ? ' · ' + it.duree : '');
      tr.children[3].textContent = fmtDate(it.created_at);
      tr.children[4].innerHTML = buildEtatSelect('aca-statut', it.statut || 'en_attente', STATUT_LABELS);
      tr.querySelector('.td-acts').innerHTML = iconesInscrit(nomComplet);

      tr.querySelector('.etat-select').addEventListener('change', function (ev) {
        tr.classList.add('is-busy');
        changerStatutInscrit('../api/academy_enrollments.php', it, ev.target.value, loadInscrits).catch(function (e) { toast('err', e.message); tr.classList.remove('is-busy'); });
      });
      tr.querySelector('.view').addEventListener('click', function () {
        openDetail('Inscription Academy — ' + nomComplet, [
          ['Prénom', it.prenom], ['Nom', it.nom], ['E-mail', it.email], ['Téléphone', it.telephone],
          ['Formation souhaitée', it.formation], ['Durée souhaitée', it.duree], ['Statut', STATUT_LABELS[it.statut || 'en_attente']],
          ['Inscrit le', fmtDateTime(it.created_at)],
        ]);
      });
      tr.querySelector('.edit').addEventListener('click', function () { ouvrirEditionAca(it); });
      tr.querySelector('.del').addEventListener('click', function (e) {
        armerConfirmation(e.currentTarget, function () { tr.classList.add('is-busy'); return supprimerInscrit('../api/academy_enrollments.php', it, loadInscrits); });
      });
      tbody.appendChild(tr);
    });
  }

  function updateInscritsStats() {
    var total = regItemsAll.length + acaItemsAll.length;
    var confirme = regItemsAll.filter(function (it) { return it.statut === 'confirme'; }).length +
      acaItemsAll.filter(function (it) { return it.statut === 'confirme'; }).length;
    var attente = regItemsAll.filter(function (it) { return (it.statut || 'en_attente') === 'en_attente'; }).length +
      acaItemsAll.filter(function (it) { return (it.statut || 'en_attente') === 'en_attente'; }).length;

    var counts = {};
    regItemsAll.forEach(function (it) { if (it.event_nom) counts[it.event_nom] = (counts[it.event_nom] || 0) + 1; });
    acaItemsAll.forEach(function (it) { if (it.formation) counts[it.formation] = (counts[it.formation] || 0) + 1; });
    var top = '—', topN = 0;
    Object.keys(counts).forEach(function (k) { if (counts[k] > topN) { top = k; topN = counts[k]; } });

    document.getElementById('regStatTotal').textContent = total;
    document.getElementById('regStatConfirme').textContent = confirme;
    document.getElementById('regStatAttente').textContent = attente;
    document.getElementById('regStatTop').textContent = top;
  }

  function loadInscrits() {
    document.getElementById('regTableBody').innerHTML = '<tr><td colspan="6" class="table-empty">Chargement…</td></tr>';
    document.getElementById('acaTableBody').innerHTML = '<tr><td colspan="6" class="table-empty">Chargement…</td></tr>';
    Promise.all([
      fetch('../api/registrations.php?action=list').then(function (r) { return r.json(); }),
      fetch('../api/academy_enrollments.php?action=list').then(function (r) { return r.json(); }),
    ]).then(function (res) {
      regItemsAll = res[0].items || [];
      acaItemsAll = res[1].items || [];
      populateDistinct('regFilterEvent', regItemsAll.map(function (it) { return it.event_nom; }));
      populateDistinct('acaFilterFormation', acaItemsAll.map(function (it) { return it.formation; }));
      updateInscritsStats();
      renderRegTable();
      renderAcaTable();
    }).catch(function (err) {
      document.getElementById('regTableBody').innerHTML = '<tr><td colspan="6" class="table-empty">Lecture impossible : ' + escHtml(err.message) + '</td></tr>';
      document.getElementById('acaTableBody').innerHTML = '<tr><td colspan="6" class="table-empty">Lecture impossible : ' + escHtml(err.message) + '</td></tr>';
    });
  }

  ['regSearch', 'regFilterEvent', 'regFilterStatut'].forEach(function (id) {
    document.getElementById(id).addEventListener('input', renderRegTable);
    document.getElementById(id).addEventListener('change', renderRegTable);
  });
  ['acaSearch', 'acaFilterFormation', 'acaFilterStatut'].forEach(function (id) {
    document.getElementById(id).addEventListener('input', renderAcaTable);
    document.getElementById(id).addEventListener('change', renderAcaTable);
  });

  document.getElementById('regExport').addEventListener('click', function () {
    downloadCsv('inscriptions-evenements.csv',
      ['Nom', 'E-mail', 'Téléphone', 'Événement', 'Message', 'Statut', 'Date d’inscription'],
      regFiltered.map(function (it) { return [it.nom, it.email, it.telephone, it.event_nom, it.message, STATUT_LABELS[it.statut || 'en_attente'], fmtDateTime(it.created_at)]; }));
  });
  document.getElementById('acaExport').addEventListener('click', function () {
    downloadCsv('inscriptions-academy.csv',
      ['Prénom', 'Nom', 'E-mail', 'Téléphone', 'Formation', 'Durée', 'Statut', 'Date d’inscription'],
      acaFiltered.map(function (it) { return [it.prenom, it.nom, it.email, it.telephone, it.formation, it.duree, STATUT_LABELS[it.statut || 'en_attente'], fmtDateTime(it.created_at)]; }));
  });

  // ----- édition d'un inscrit (événement) -----
  var regEditDialog = document.getElementById('regEditDialog');
  document.getElementById('regEditClose').addEventListener('click', function () { regEditDialog.close(); });
  regEditDialog.addEventListener('click', function (e) { if (e.target === regEditDialog) regEditDialog.close(); });
  function ouvrirEditionReg(it) {
    document.getElementById('regEditId').value = it.id;
    document.getElementById('regEditNom').value = it.nom;
    document.getElementById('regEditEmail').value = it.email;
    document.getElementById('regEditTel').value = it.telephone || '';
    document.getElementById('regEditMsg').value = it.message || '';
    document.getElementById('regEditStatut').value = it.statut || 'en_attente';
    regEditDialog.showModal();
  }
  document.getElementById('regEditForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var btn = document.getElementById('regEditSubmit');
    var fd = new FormData();
    fd.append('action', 'update');
    fd.append('id', document.getElementById('regEditId').value);
    fd.append('nom', document.getElementById('regEditNom').value.trim());
    fd.append('email', document.getElementById('regEditEmail').value.trim());
    fd.append('telephone', document.getElementById('regEditTel').value.trim());
    fd.append('message', document.getElementById('regEditMsg').value.trim());
    fd.append('statut', document.getElementById('regEditStatut').value);
    btn.classList.add('is-loading'); btn.disabled = true;
    fetch('../api/registrations.php', { method: 'POST', body: fd })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, body: j }; }); })
      .then(function (res) {
        btn.classList.remove('is-loading'); btn.disabled = false;
        if (!res.ok) { toast('err', res.body.error || 'Échec.'); return; }
        toast('ok', 'Inscription mise à jour.');
        regEditDialog.close();
        loadInscrits();
      })
      .catch(function () { btn.classList.remove('is-loading'); btn.disabled = false; toast('err', 'Connexion impossible.'); });
  });

  // ----- édition d'un inscrit (academy) -----
  var acaEditDialog = document.getElementById('acaEditDialog');
  document.getElementById('acaEditClose').addEventListener('click', function () { acaEditDialog.close(); });
  acaEditDialog.addEventListener('click', function (e) { if (e.target === acaEditDialog) acaEditDialog.close(); });
  function ouvrirEditionAca(it) {
    document.getElementById('acaEditId').value = it.id;
    document.getElementById('acaEditPrenom').value = it.prenom;
    document.getElementById('acaEditNom').value = it.nom;
    document.getElementById('acaEditEmail').value = it.email;
    document.getElementById('acaEditTel').value = it.telephone || '';
    document.getElementById('acaEditFormation').value = it.formation || '';
    document.getElementById('acaEditDuree').value = it.duree || '';
    document.getElementById('acaEditStatut').value = it.statut || 'en_attente';
    acaEditDialog.showModal();
  }
  document.getElementById('acaEditForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var btn = document.getElementById('acaEditSubmit');
    var fd = new FormData();
    fd.append('action', 'update');
    fd.append('id', document.getElementById('acaEditId').value);
    fd.append('prenom', document.getElementById('acaEditPrenom').value.trim());
    fd.append('nom', document.getElementById('acaEditNom').value.trim());
    fd.append('email', document.getElementById('acaEditEmail').value.trim());
    fd.append('telephone', document.getElementById('acaEditTel').value.trim());
    fd.append('formation', document.getElementById('acaEditFormation').value.trim());
    fd.append('duree', document.getElementById('acaEditDuree').value.trim());
    fd.append('statut', document.getElementById('acaEditStatut').value);
    btn.classList.add('is-loading'); btn.disabled = true;
    fetch('../api/academy_enrollments.php', { method: 'POST', body: fd })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, body: j }; }); })
      .then(function (res) {
        btn.classList.remove('is-loading'); btn.disabled = false;
        if (!res.ok) { toast('err', res.body.error || 'Échec.'); return; }
        toast('ok', 'Inscription mise à jour.');
        acaEditDialog.close();
        loadInscrits();
      })
      .catch(function () { btn.classList.remove('is-loading'); btn.disabled = false; toast('err', 'Connexion impossible.'); });
  });

  // ===================== Paramètres =====================
  document.getElementById('pwForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var btn = document.getElementById('pwSubmit');
    var cur = document.getElementById('pwCurrent').value;
    var n1 = document.getElementById('pwNew').value;
    var n2 = document.getElementById('pwNew2').value;
    if (n1.length < 8) { toast('err', 'Le nouveau mot de passe doit faire au moins 8 caractères.'); return; }
    if (n1 !== n2) { toast('err', 'Les deux mots de passe ne correspondent pas.'); return; }

    var fd = new FormData();
    fd.append('action', 'change_password');
    fd.append('current_password', cur);
    fd.append('new_password', n1);
    btn.classList.add('is-loading'); btn.disabled = true;
    fetch('../api/account.php', { method: 'POST', body: fd })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, body: j }; }); })
      .then(function (res) {
        btn.classList.remove('is-loading'); btn.disabled = false;
        if (!res.ok) { toast('err', res.body.error || 'Échec.'); return; }
        toast('ok', 'Mot de passe changé.');
        document.getElementById('pwForm').reset();
      })
      .catch(function () { btn.classList.remove('is-loading'); btn.disabled = false; toast('err', 'Connexion impossible.'); });
  });

  document.getElementById('adminAddForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var btn = document.getElementById('adminAddSubmit');
    var email = document.getElementById('adminEmail').value.trim();
    var pass = document.getElementById('adminPass').value;
    if (!email || pass.length < 8) { toast('err', 'E-mail et mot de passe (8 caractères min.) requis.'); return; }

    var fd = new FormData();
    fd.append('action', 'create');
    fd.append('email', email);
    fd.append('password', pass);
    btn.classList.add('is-loading'); btn.disabled = true;
    fetch('../api/account.php', { method: 'POST', body: fd })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, body: j }; }); })
      .then(function (res) {
        btn.classList.remove('is-loading'); btn.disabled = false;
        if (!res.ok) { toast('err', res.body.error || 'Échec.'); return; }
        toast('ok', 'Administrateur ajouté.');
        document.getElementById('adminAddForm').reset();
        loadAdmins();
      })
      .catch(function () { btn.classList.remove('is-loading'); btn.disabled = false; toast('err', 'Connexion impossible.'); });
  });

  function loadAdmins() {
    var list = document.getElementById('adminList');
    fetch('../api/account.php?action=list')
      .then(function (r) { return r.json(); })
      .then(function (j) {
        var items = j.items || [];
        list.innerHTML = '';
        items.forEach(function (it) {
          var row = document.createElement('div'); row.className = 'cat-item';
          var isMe = it.id === j.me;
          row.innerHTML = '<span class="th th-icon"><i class="fas fa-user-shield"></i></span>' +
            '<span class="tx"><b></b><span></span></span><span class="acts2"></span>';
          row.querySelector('.tx b').textContent = it.email + (isMe ? ' (toi)' : '');
          row.querySelector('.tx span').textContent = 'Depuis le ' + new Date(it.created_at).toLocaleDateString('fr-FR');
          if (!isMe && items.length > 1) {
            row.querySelector('.acts2').innerHTML = '<button type="button" class="del" title="Supprimer" aria-label="Supprimer">' + SVG_TRASH + '</button>';
            row.querySelector('.acts2 .del').addEventListener('click', function (e) {
              armerConfirmation(e.currentTarget, function () {
                row.classList.add('is-busy');
                var fd = new FormData(); fd.append('action', 'delete'); fd.append('id', it.id);
                return fetch('../api/account.php', { method: 'POST', body: fd })
                  .then(function (r) { return r.json(); })
                  .then(function (res) {
                    if (res.error) throw new Error(res.error);
                    toast('ok', 'Administrateur supprimé.');
                    row.remove();
                  });
              });
            });
          }
          list.appendChild(row);
        });
      })
      .catch(function (err) { list.innerHTML = '<div class="cat-loading">Lecture impossible : ' + escHtml(err.message) + '</div>'; });
  }
})();
