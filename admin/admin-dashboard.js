(function () {
  'use strict';

  var gate = document.getElementById('gate'); // n'existe plus dans le markup, gardé pour sécurité
  var dash = document.getElementById('dash');

  // ===================== session =====================
  fetch('../api/me.php').then(function (r) { return r.json(); }).then(function (j) {
    if (!j.authenticated) { location.replace('index.html'); return; }
    dash.hidden = false;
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

  function logRow(kind, titre, detail) {
    var log = document.getElementById('log');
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

  var SVG_TRASH = '<svg viewBox="0 0 24 24" fill="none"><path d="M4 7h16M9 7V5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2m-7 0 1 13a2 2 0 0 0 2 2h4a2 2 0 0 0 2-2l1-13" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';

  function iconeBouton(titre) {
    return '<button type="button" class="edit" title="Modifier ' + titre + '" aria-label="Modifier ' + titre + '">' +
      '<svg viewBox="0 0 24 24" fill="none"><path d="M4 20h4L18.5 9.5a2.1 2.1 0 0 0-3-3L5 17v3Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg></button>' +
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

  // ===================== onglets =====================
  document.querySelectorAll('.side-link').forEach(function (link) {
    link.addEventListener('click', function () {
      document.querySelectorAll('.side-link').forEach(function (l) { l.classList.remove('active'); });
      document.querySelectorAll('.panel').forEach(function (p) { p.classList.remove('active'); });
      link.classList.add('active');
      var tab = link.getAttribute('data-tab');
      document.getElementById('panel-' + tab).classList.add('active');
      var titles = { instruments: 'Instruments', events: 'Événements', registrations: 'Inscrits', settings: 'Paramètres' };
      var leads = {
        instruments: 'Chaque publication part directement sur <b>REATM RECORDS</b> — visible sur le site en quelques minutes.',
        events: 'Chaque publication part directement sur <b>REATM RECORDS</b> — visible sur le site en quelques minutes.',
        registrations: 'Les personnes inscrites depuis le site, les plus récentes en premier.',
        settings: 'Ton mot de passe et les comptes qui ont accès à ce tableau de bord.',
      };
      document.getElementById('mainTitle').textContent = titles[tab] || '';
      document.getElementById('mainLead').innerHTML = leads[tab] || '';
      if (tab === 'registrations') loadRegistrations();
      if (tab === 'settings') loadAdmins();
    });
  });

  // ===================== zones de dépôt de fichiers =====================
  function wireDrop(dropId, inputId, previewsId, multiple) {
    var drop = document.getElementById(dropId), input = document.getElementById(inputId), previews = document.getElementById(previewsId);
    var files = [];
    function render() {
      previews.innerHTML = '';
      files.forEach(function (f, i) {
        var url = URL.createObjectURL(f);
        var chip = document.createElement('div'); chip.className = 'preview-chip';
        chip.innerHTML = '<img src="' + url + '"/><button type="button" aria-label="Retirer">&times;</button>';
        chip.querySelector('button').addEventListener('click', function () { files.splice(i, 1); render(); });
        previews.appendChild(chip);
      });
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
      var arr = Array.prototype.slice.call(list).filter(function (f) { return /^image\//.test(f.type); });
      if (!multiple) { files = arr.slice(0, 1); } else { files = files.concat(arr); }
      render();
    }
    return {
      getFiles: function () { return files; },
      reset: function () { files = []; render(); },
    };
  }

  var instDrop = wireDrop('instDrop', 'instFiles', 'instPreviews', true);
  var evtDrop = wireDrop('evtDrop', 'evtFiles', 'evtPreviews', false);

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

  function resetInstForm() {
    document.getElementById('instForm').reset();
    instEditId = null;
    instRemovePhotoIds = [];
    instDrop.reset();
    renderExistingChips('instExisting', [], function () {});
    document.getElementById('instEditBanner').hidden = true;
    document.getElementById('instTitle').textContent = 'Ajouter un instrument';
    document.getElementById('instSubmitLabel').textContent = 'Publier sur le site';
    document.querySelectorAll('#instSeg button').forEach(function (x) { x.classList.toggle('on', x.getAttribute('data-val') === 'achat'); });
    instSection = 'achat';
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
    if (instRemovePhotoIds.length) fd.append('remove_photo_ids', JSON.stringify(instRemovePhotoIds));
    instDrop.getFiles().forEach(function (f) { fd.append('photos[]', f); });

    btn.classList.add('is-loading'); btn.disabled = true;
    fetch('../api/store_items.php', { method: 'POST', body: fd })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, body: j }; }); })
      .then(function (res) {
        btn.classList.remove('is-loading'); btn.disabled = false;
        if (!res.ok) { toast('err', res.body.error || 'Échec de la publication.'); return; }
        toast('ok', instEditId ? 'Instrument mis à jour.' : 'Instrument publié.');
        logRow('ok', nom, instEditId ? 'Modifié' : 'Ajouté au catalogue');
        resetInstForm();
        loadCatalogue();
      })
      .catch(function () { btn.classList.remove('is-loading'); btn.disabled = false; toast('err', 'Connexion impossible.'); });
  });

  function entrerEditionFiche(item) {
    instEditId = item.id;
    instRemovePhotoIds = [];
    document.getElementById('instEditBanner').hidden = false;
    document.getElementById('instEditNom').textContent = item.nom;
    document.getElementById('instTitle').textContent = 'Modifier un instrument';
    document.getElementById('instSubmitLabel').textContent = 'Enregistrer les modifications';
    document.getElementById('instNom').value = item.nom;
    document.getElementById('instCat').value = item.categorie;
    document.getElementById('instRef').value = item.reference;
    document.querySelectorAll('#instSeg button').forEach(function (x) { x.classList.toggle('on', x.getAttribute('data-val') === item.section); });
    instSection = item.section;
    instDrop.reset();
    renderExistingChips('instExisting', item.photos, function (removedPath) {
      var idx = item.photos.indexOf(removedPath);
      if (item.photo_ids && item.photo_ids[idx] != null) instRemovePhotoIds.push(item.photo_ids[idx]);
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
        logRow('del', item.nom, 'Retiré du catalogue');
        loadCatalogue();
      });
  }

  function loadCatalogue() {
    var list = document.getElementById('instList');
    fetch('../api/store_items.php?action=list')
      .then(function (r) { return r.json(); })
      .then(function (j) {
        var items = j.items || [];
        list.innerHTML = '';
        if (!items.length) { list.innerHTML = '<div class="cat-loading">Catalogue vide.</div>'; return; }
        items.forEach(function (it) {
          var row = document.createElement('div'); row.className = 'cat-item';
          var vignette = it.photos && it.photos[0]
            ? '<span class="th" style="background-image:url(\'../' + it.photos[0] + '\')"></span>'
            : '<span class="th th-icon"><i class="fas fa-music"></i></span>';
          row.innerHTML = vignette + '<span class="tx"><b></b><span></span></span><span class="tag"></span><span class="acts2"></span>';
          row.querySelector('.tx b').textContent = it.nom;
          row.querySelector('.tx span').textContent = it.categorie;
          row.querySelector('.tag').textContent = it.section === 'achat' ? 'Achat' : 'Location';
          row.querySelector('.acts2').innerHTML = iconeBouton(it.nom);
          row.querySelector('.acts2 .edit').addEventListener('click', function () { entrerEditionFiche(it); });
          row.querySelector('.acts2 .del').addEventListener('click', function (e) {
            armerConfirmation(e.currentTarget, function () { row.classList.add('is-busy'); return supprimerFiche(it); });
          });
          list.appendChild(row);
        });
      })
      .catch(function (err) { list.innerHTML = '<div class="cat-loading">Lecture impossible : ' + escHtml(err.message) + '</div>'; });
  }

  // ===================== formulaire Événements =====================
  var evtEditId = null;

  function resetEvtForm() {
    document.getElementById('evtForm').reset();
    evtEditId = null;
    evtDrop.reset();
    renderExistingChips('evtExisting', [], function () {});
    document.getElementById('evtEditBanner').hidden = true;
    document.getElementById('evtTitleLabel').textContent = 'Annoncer un événement';
    document.getElementById('evtSubmitLabel').textContent = 'Publier sur le site';
    document.getElementById('evtBouton').value = 'Être prévenu';
    document.getElementById('evtInscriptionActive').checked = false;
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
        logRow('ok', nom, evtEditId ? 'Modifié' : 'Ajouté aux prestations internes');
        resetEvtForm();
        loadEvents();
      })
      .catch(function () { btn.classList.remove('is-loading'); btn.disabled = false; toast('err', 'Connexion impossible.'); });
  });

  function entrerEditionEvt(item) {
    evtEditId = item.id;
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
    renderExistingChips('evtExisting', item.photo ? [item.photo] : [], function () {});
    document.getElementById('evtForm').scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  function supprimerEvt(item) {
    var fd = new FormData(); fd.append('action', 'delete'); fd.append('id', item.id);
    return fetch('../api/events.php', { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (j.error) throw new Error(j.error);
        toast('ok', 'Événement supprimé.');
        logRow('del', item.nom, 'Retiré des prestations internes');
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

  // ===================== Inscrits =====================
  function supprimerInscrit(item, row) {
    var fd = new FormData(); fd.append('action', 'delete'); fd.append('id', item.id);
    return fetch('../api/registrations.php', { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (j.error) throw new Error(j.error);
        toast('ok', 'Inscription supprimée.');
        row.remove();
      });
  }

  function loadRegistrations() {
    var list = document.getElementById('regList');
    list.innerHTML = '<div class="cat-loading">Chargement…</div>';
    fetch('../api/registrations.php?action=list')
      .then(function (r) { return r.json(); })
      .then(function (j) {
        var items = j.items || [];
        list.innerHTML = '';
        if (!items.length) { list.innerHTML = '<div class="cat-loading">Aucune inscription pour l’instant.</div>'; return; }
        items.forEach(function (it) {
          var row = document.createElement('div'); row.className = 'cat-item';
          var sousTitre = [it.email, it.telephone].filter(Boolean).join(' · ') + (it.event_nom ? ' — ' + it.event_nom : '');
          row.innerHTML = '<span class="th th-icon"><i class="fas fa-user"></i></span>' +
            '<span class="tx"><b></b><span></span></span><span class="acts2"></span>';
          row.querySelector('.tx b').textContent = it.nom;
          row.querySelector('.tx span').textContent = sousTitre;
          row.querySelector('.acts2').innerHTML = '<button type="button" class="del" title="Supprimer" aria-label="Supprimer">' + SVG_TRASH + '</button>';
          row.querySelector('.acts2 .del').addEventListener('click', function (e) {
            armerConfirmation(e.currentTarget, function () { row.classList.add('is-busy'); return supprimerInscrit(it, row); });
          });
          list.appendChild(row);
        });
      })
      .catch(function (err) { list.innerHTML = '<div class="cat-loading">Lecture impossible : ' + escHtml(err.message) + '</div>'; });
  }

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
