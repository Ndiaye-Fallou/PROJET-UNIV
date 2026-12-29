/* ============================================================
   UnivManager — Logique frontend (API JSON, modales, tableaux)
   ============================================================ */
(() => {
  'use strict';

  const APP = window.APP || {};
  const API = `${APP.baseUrl || ''}/api/index.php`;
  const CSRF = APP.csrf || '';
  const ROLE = APP.role || 'etudiant';
  let OPTIONS = null;

  const $ = (sel, root = document) => root.querySelector(sel);
  const $$ = (sel, root = document) => [...root.querySelectorAll(sel)];
  const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
  }[c]));

  const ICONS = {
    edit: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>',
    trash: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v6M14 11v6"/></svg>',
    plus: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>',
    search: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>',
    refresh: '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>'
  };

  function toast(message, type = 'success') {
    const stack = $('#flashStack') || document.body;
    const el = document.createElement('div');
    el.className = `toast ${type === 'error' ? 'toast-error' : type === 'info' ? 'toast-info' : ''}`;
    el.textContent = message;
    stack.appendChild(el);
    setTimeout(() => { el.style.opacity = '0'; el.style.transition = 'opacity .3s'; setTimeout(() => el.remove(), 300); }, 3800);
  }

  async function api(method, resource, { data = {}, id = null, params = {} } = {}) {
    const url = new URL(API, window.location.href);
    url.searchParams.set('r', resource);
    if (id !== null && id !== undefined) url.searchParams.set('id', String(id));
    Object.entries(params).forEach(([k, v]) => {
      if (v !== '' && v !== null && v !== undefined) url.searchParams.set(k, String(v));
    });
    const opts = { method, credentials: 'same-origin', headers: { 'X-CSRF-Token': CSRF } };
    if (method !== 'GET') {
      opts.headers['Content-Type'] = 'application/json';
      opts.body = JSON.stringify(data);
    }
    let res, json;
    try {
      res = await fetch(url.toString(), opts);
      json = await res.json();
    } catch {
      throw new Error('Impossible de contacter le serveur.');
    }
    if (!res.ok || !json.ok) {
      const err = new Error(json.error || (json.errors && json.errors.join(' • ')) || 'Une erreur est survenue.');
      err.errors = json.errors || [];
      throw err;
    }
    return json;
  }

  async function getOptions(force = false) {
    if (OPTIONS && !force) return OPTIONS;
    const res = await api('GET', 'options');
    OPTIONS = res.data;
    return OPTIONS;
  }

  function debounce(fn, delay = 260) {
    let t;
    return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), delay); };
  }

  function formatDate(value, withTime = false) {
    if (!value) return '—';
    const d = new Date(value.replace(' ', 'T'));
    if (isNaN(d.getTime())) return esc(value);
    return d.toLocaleDateString('fr-FR', withTime
      ? { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' }
      : { day: '2-digit', month: '2-digit', year: 'numeric' });
  }

  function badge(value, map = {}) {
    const key = String(value ?? '');
    const cls = map[key] || 'badge-gray';
    return `<span class="badge ${cls}">${esc(key)}</span>`;
  }

  function scoreHtml(value) {
    if (value === null || value === undefined || value === '') return '—';
    const n = Number(value);
    const cls = n >= 14 ? 'score-good' : n >= 10 ? 'score-mid' : 'score-low';
    return `<span class="score ${cls}">${n.toFixed(2).replace(/\.00$/, '')}</span>`;
  }

  function avatarCell(prenom, nom, sub = '') {
    const full = `${prenom || ''} ${nom || ''}`.trim();
    const initials = ((prenom || '')[0] || '') + ((nom || '')[0] || '');
    const colors = ['indigo', 'emerald', 'amber', 'rose', 'sky', 'violet', 'teal', 'orange'];
    let sum = 0; for (const ch of full) sum += ch.charCodeAt(0);
    const color = colors[sum % colors.length];
    return `<div style="display:flex;align-items:center;gap:10px">
      <span class="avatar avatar-${color}">${esc(initials.toUpperCase())}</span>
      <div><div class="cell-main">${esc(full)}</div>${sub ? `<div class="cell-sub">${esc(sub)}</div>` : ''}</div>
    </div>`;
  }

  const STATUS_BADGES = {
    'actif': 'badge-green', 'validée': 'badge-green', 'en cours': 'badge-blue',
    'inactif': 'badge-gray', 'archivé': 'badge-gray', 'suspendu': 'badge-red',
    'abandonnée': 'badge-red', 'congé': 'badge-amber', 'diplômé': 'badge-indigo'
  };

  /* ======================= Modales ======================= */
  const modalOverlay = () => $('#modalOverlay');
  const modalForm = () => $('#modalForm');

  function closeModal() {
    modalOverlay()?.classList.remove('open');
    modalOverlay()?.setAttribute('aria-hidden', 'true');
    if (modalForm()) modalForm().reset();
  }

  function openModal(title, subtitle, fieldsHtml, onSubmit) {
    $('#modalTitle').textContent = title;
    $('#modalSubtitle').textContent = subtitle || '';
    $('#modalBody').innerHTML = fieldsHtml;
    $('#modalErrors').hidden = true;
    $('#modalErrors').innerHTML = '';
    modalOverlay().classList.add('open');
    modalOverlay().setAttribute('aria-hidden', 'false');
    const form = modalForm();
    form.onsubmit = async (ev) => {
      ev.preventDefault();
      const submit = $('#modalSubmit');
      submit.disabled = true;
      try {
        await onSubmit(form);
      } catch (err) {
        const box = $('#modalErrors');
        const list = (err.errors && err.errors.length > 1)
          ? `<ul style="margin:0;padding-left:18px">${err.errors.map(e => `<li>${esc(e)}</li>`).join('')}</ul>`
          : esc(err.message);
        box.innerHTML = list;
        box.hidden = false;
      } finally {
        submit.disabled = false;
      }
    };
    setTimeout(() => form.querySelector('input, select, textarea')?.focus(), 40);
  }

  function confirmDelete(message, onConfirm) {
    const overlay = $('#confirmOverlay');
    $('#confirmMessage').textContent = message;
    overlay.classList.add('open');
    overlay.setAttribute('aria-hidden', 'false');
    const finish = () => { overlay.classList.remove('open'); overlay.setAttribute('aria-hidden', 'true'); };
    $('#confirmOk').onclick = async () => {
      $('#confirmOk').disabled = true;
      try { await onConfirm(); finish(); } catch (err) { toast(err.message, 'error'); }
      finally { $('#confirmOk').disabled = false; }
    };
    $('#confirmCancel').onclick = finish;
    $('#confirmClose').onclick = finish;
  }

  /* ======================= Génération de formulaires ======================= */
  function optionList(source) {
    if (typeof source === 'function') return source(OPTIONS || {});
    return source || [];
  }

  function fieldHtml(field, row = {}) {
    const val = row[field.key] ?? field.default ?? '';
    const req = field.required ? ' <span class="req">*</span>' : '';
    const placeholder = field.placeholder ? ` placeholder="${esc(field.placeholder)}"` : '';
    let control = '';

    switch (field.type || 'text') {
      case 'select': {
        const opts = optionList(field.options);
        control = `<select class="select" name="${esc(field.key)}" id="f_${esc(field.key)}" ${field.required ? 'required' : ''}>
          ${field.emptyLabel !== false ? `<option value="">${esc(field.emptyLabel || '— Sélectionner —')}</option>` : ''}
          ${opts.map(o => `<option value="${esc(o.value)}" ${String(val) === String(o.value) ? 'selected' : ''}>${esc(o.label)}</option>`).join('')}
        </select>`;
        break;
      }
      case 'textarea':
        control = `<textarea class="textarea" name="${esc(field.key)}" id="f_${esc(field.key)}"${placeholder}>${esc(val)}</textarea>`;
        break;
      case 'checkbox':
        control = `<label style="display:flex;align-items:center;gap:8px;cursor:pointer;padding-top:6px">
          <input type="checkbox" name="${esc(field.key)}" id="f_${esc(field.key)}" value="1" ${Number(val) ? 'checked' : ''}>
          <span>${esc(field.checkLabel || 'Actif')}</span></label>`;
        break;
      default: {
        const type = ['email', 'date', 'time', 'password', 'number'].includes(field.type) ? field.type : 'text';
        const step = field.type === 'number' ? (field.step || '1') : '';
        const min = field.min !== undefined ? ` min="${field.min}"` : '';
        const max = field.max !== undefined ? ` max="${field.max}"` : '';
        control = `<input class="input" type="${type}" name="${esc(field.key)}" id="f_${esc(field.key)}"
          value="${esc(val)}"${placeholder}${step ? ` step="${step}"` : ''}${min}${max} ${field.required ? 'required' : ''}>`;
      }
    }
    return `<div class="form-field ${field.full ? 'full' : ''}">
      <label for="f_${esc(field.key)}">${esc(field.label)}${req}</label>
      ${control}
      ${field.hint ? `<small>${esc(field.hint)}</small>` : ''}
    </div>`;
  }

  function collectForm(form, fields) {
    const data = {};
    for (const f of fields) {
      const el = form.elements[f.key];
      if (!el) continue;
      if (f.type === 'checkbox') {
        data[f.key] = el.checked ? 1 : 0;
      } else if (f.type === 'number') {
        data[f.key] = el.value === '' ? '' : Number(el.value);
      } else {
        data[f.key] = el.value;
      }
    }
    return data;
  }

  /* ======================= Composant de liste CRUD ======================= */
  function initResourcePage(cfg) {
    const root = $('#resourceRoot');
    if (!root) return;

    const state = { q: '', page: 1, sort: cfg.sort || '', dir: cfg.dir || 'ASC', filters: {} };
    const canCreate = cfg.create !== false && (cfg.writeRoles || ['admin']).includes(ROLE);
    const canEdit = cfg.edit !== false && (cfg.writeRoles || ['admin']).includes(ROLE);
    const canDelete = cfg.delete !== false && (cfg.writeRoles || ['admin']).includes(ROLE);

    const columns = cfg.columns.filter(c => !c.hide);

    root.innerHTML = `
      <div class="card">
        <div class="toolbar" id="toolbar">
          <div class="search-box">${ICONS.search}
            <input class="input" type="search" id="q" placeholder="${esc(cfg.searchPlaceholder || 'Rechercher...')}">
          </div>
          ${(cfg.filters || []).map(f => `<select class="select" data-filter="${esc(f.key)}" aria-label="${esc(f.label)}">
            <option value="">${esc(f.label)}</option>
            ${optionList(f.options).map(o => `<option value="${esc(o.value)}">${esc(o.label)}</option>`).join('')}
          </select>`).join('')}
          <button class="btn btn-ghost btn-sm" id="refreshBtn" title="Actualiser">${ICONS.refresh}</button>
          ${canCreate ? `<button class="btn btn-primary" id="createBtn">${ICONS.plus} Nouveau</button>` : ''}
        </div>
        <div class="table-wrap">
          <table class="data-table">
            <thead><tr>
              ${columns.map(c => `<th class="${c.sortable !== false ? 'sortable' : ''}" data-sort="${esc(c.sortKey || '')}">${esc(c.label)}</th>`).join('')}
              ${(canEdit || canDelete) ? '<th style="text-align:right">Actions</th>' : ''}
            </tr></thead>
            <tbody id="rowsBody"><tr><td colspan="${columns.length + 1}" class="empty-state">Chargement...</td></tr></tbody>
          </table>
        </div>
        <div class="table-footer">
          <span id="tableInfo"></span>
          <div class="pagination" id="pagination"></div>
        </div>
      </div>`;

    async function refreshFilters() {
      for (const f of (cfg.filters || [])) {
        if (typeof f.options === 'function') {
          const sel = $(`[data-filter="${f.key}"]`, root);
          if (sel) {
            const current = sel.value;
            sel.innerHTML = `<option value="">${esc(f.label)}</option>` +
              optionList(f.options).map(o => `<option value="${esc(o.value)}">${esc(o.label)}</option>`).join('');
            sel.value = current;
          }
        }
      }
    }

    async function load() {
      try {
        const res = await api('GET', cfg.resource, {
          params: { q: state.q, page: state.page, per_page: cfg.perPage || 10, sort: state.sort, dir: state.dir, ...state.filters }
        });
        const rows = res.data;
        const meta = res.meta;
        const tbody = $('#rowsBody', root);

        if (!rows.length) {
          tbody.innerHTML = `<tr><td colspan="${columns.length + 1}" class="empty-state">
            <strong>Aucun résultat</strong>Aucun enregistrement ne correspond à votre recherche.
          </td></tr>`;
        } else {
          tbody.innerHTML = rows.map(row => `<tr>
            ${columns.map(c => `<td>${c.render ? c.render(row, OPTIONS || {}) : esc(row[c.key] ?? '—')}</td>`).join('')}
            ${(canEdit || canDelete) ? `<td><div class="cell-actions">
              ${canEdit ? `<button class="action-btn" data-edit="${row.id}" title="Modifier">${ICONS.edit}</button>` : ''}
              ${canDelete ? `<button class="action-btn delete" data-del="${row.id}" title="Supprimer">${ICONS.trash}</button>` : ''}
            </div></td>` : ''}
          </tr>`).join('');
        }

        const debut = meta.total ? (meta.page - 1) * meta.per_page + 1 : 0;
        const fin = Math.min(meta.page * meta.per_page, meta.total);
        $('#tableInfo', root).textContent = `${debut}–${fin} sur ${meta.total} enregistrement${meta.total > 1 ? 's' : ''}`;

        let pag = `<button class="page-btn" data-page="${meta.page - 1}" ${meta.page <= 1 ? 'disabled' : ''}>&lsaquo;</button>`;
        for (let p = 1; p <= meta.total_pages; p++) {
          if (p === 1 || p === meta.total_pages || Math.abs(p - meta.page) <= 1) {
            pag += `<button class="page-btn ${p === meta.page ? 'active' : ''}" data-page="${p}">${p}</button>`;
          } else if (Math.abs(p - meta.page) === 2) {
            pag += '<span style="padding:0 3px">…</span>';
          }
        }
        pag += `<button class="page-btn" data-page="${meta.page + 1}" ${meta.page >= meta.total_pages ? 'disabled' : ''}>&rsaquo;</button>`;
        $('#pagination', root).innerHTML = pag;

        $$('[data-edit]', root).forEach(btn => btn.onclick = () => openForm(rows.find(r => r.id === Number(btn.dataset.edit))));
        $$('[data-del]', root).forEach(btn => btn.onclick = () => {
          const row = rows.find(r => r.id === Number(btn.dataset.del));
          confirmDelete(`Voulez-vous vraiment supprimer « ${cfg.rowLabel ? cfg.rowLabel(row) : (row.nom || row.code || row.libelle || '#' + row.id)} » ? Cette action est irréversible.`, async () => {
            await api('DELETE', cfg.resource, { id: row.id });
            toast('Enregistrement supprimé.');
            await load();
          });
        });
        $$('[data-page]', root).forEach(btn => btn.onclick = () => {
          const p = Number(btn.dataset.page);
          if (p >= 1 && p <= meta.total_pages) { state.page = p; load(); }
        });
        $$('th.sortable', root).forEach(th => {
          if (!th.dataset.sort) return;
          th.onclick = () => {
            if (state.sort === th.dataset.sort) state.dir = state.dir === 'ASC' ? 'DESC' : 'ASC';
            else { state.sort = th.dataset.sort; state.dir = 'ASC'; }
            state.page = 1;
            load();
          };
        });
      } catch (err) {
        $('#rowsBody', root).innerHTML = `<tr><td colspan="${columns.length + 1}" class="empty-state" style="color:#b91c1c">${esc(err.message)}</td></tr>`;
      }
    }

    async function openForm(row = null) {
      try {
        const opts = await getOptions();
        const fields = cfg.fields.map(f => ({ ...f, options: typeof f.options === 'function' ? f.options(opts) : f.options }));
        const visibleFields = fields.filter(f => !f.createOnly || !row);
        const html = `<div class="form-grid">${visibleFields.map(f => fieldHtml(f, row || {})).join('')}</div>`;
        openModal(
          row ? `Modifier — ${cfg.title}` : `Nouveau — ${cfg.title}`,
          row ? 'Mettez à jour les informations ci-dessous.' : 'Renseignez les informations puis enregistrez.',
          html,
          async (form) => {
            const data = collectForm(form, visibleFields);
            const res = await api(row ? 'PUT' : 'POST', cfg.resource, { id: row?.id ?? null, data });
            toast(res.message || 'Enregistré.');
            closeModal();
            await getOptions(true);
            await refreshFilters();
            state.page = 1;
            await load();
          }
        );
      } catch (err) { toast(err.message, 'error'); }
    }

    $('#q', root).addEventListener('input', debounce((e) => { state.q = e.target.value.trim(); state.page = 1; load(); }));
    $$('[data-filter]', root).forEach(sel => sel.addEventListener('change', () => {
      state.filters[sel.dataset.filter] = sel.value;
      state.page = 1;
      load();
    }));
    $('#refreshBtn', root).onclick = () => { getOptions(true).then(refreshFilters).then(load); };
    if (canCreate) $('#createBtn', root).onclick = () => openForm();

    (async () => { await getOptions(); await refreshFilters(); await load(); })();
  }

  /* ======================= Options réutilisables ======================= */
  const optDepartements = (o) => (o.departements || []).map(d => ({ value: d.id, label: `${d.code} — ${d.nom}` }));
  const optAnnee = () => ['L1', 'L2', 'L3', 'M1', 'M2'].map(v => ({ value: v, label: v }));
  const optSemestre = (o) => (o.semestres || ['S1','S2','S3','S4','S5','S6']).map(v => ({ value: v, label: v }));
  const optJours = (o) => (o.jours || []).map(v => ({ value: v, label: v }));
  const optEnseignants = (o) => (o.enseignants || []).map(e => ({ value: e.id, label: `${e.nom} (${e.matricule})` }));
  const optEtudiants = (o) => (o.etudiants || []).map(e => ({ value: e.id, label: `${e.nom} · ${e.matricule}` }));
  const optCours = (o) => (o.cours || []).map(c => ({ value: c.id, label: `${c.code} — ${c.libelle} (${c.semestre})` }));
  const optInscriptions = (o) => (o.inscriptions || []).map(i => ({
    value: i.id, label: `${i.etudiant_nom} · ${i.cours_code} (${i.semestre})`
  }));
  const optEnsInline = (o) => (o.enseignants || []).map(e => ({ value: e.id, label: e.nom }));
  const optDeptInline = (o) => (o.departements || []).map(d => ({ value: d.id, label: d.code }));

  const cellName = (prenomKey, nomKey, subKey) => (r) =>
    avatarCell(r[prenomKey], r[nomKey], subKey ? r[subKey] : '');

  /* ======================= Configurations des pages ======================= */
  const PAGES = {
    etudiants: {
      title: 'Étudiants', resource: 'etudiants', searchPlaceholder: 'Nom, matricule, email...',
      writeRoles: ['admin'],
      filters: [
        { key: 'statut', label: 'Statut', options: ['actif','inactif','suspendu','diplômé'].map(v => ({ value: v, label: v })) },
        { key: 'annee', label: 'Année', options: optAnnee },
        { key: 'departement_id', label: 'Département', options: optDepartements }
      ],
      columns: [
        { label: 'Étudiant', sortable: false, render: r => avatarCell(r.prenom, r.nom, r.matricule) },
        { label: 'Département', sortable: false, render: r => esc(r.departement_code || '—') },
        { label: 'Année', sortKey: 'annee', render: r => `<span class="badge badge-indigo">${esc(r.annee)}</span>` },
        { label: 'Email', sortable: false, render: r => esc(r.email) },
        { label: 'Moyenne', sortKey: 'moyenne', render: r => scoreHtml(r.moyenne) },
        { label: 'Statut', sortKey: 'statut', render: r => badge(r.statut, STATUS_BADGES) }
      ],
      fields: [
        { key: 'matricule', label: 'Matricule', required: true, placeholder: 'ETU-2026-001' },
        { key: 'nom', label: 'Nom', required: true },
        { key: 'prenom', label: 'Prénom', required: true },
        { key: 'email', label: 'Email universitaire', type: 'email', required: true },
        { key: 'telephone', label: 'Téléphone', placeholder: '06 00 00 00 00' },
        { key: 'date_naissance', label: 'Date de naissance', type: 'date' },
        { key: 'sexe', label: 'Sexe', type: 'select', options: [{ value: 'M', label: 'Masculin' }, { value: 'F', label: 'Féminin' }] },
        { key: 'departement_id', label: 'Département', type: 'select', options: optDepartements },
        { key: 'annee', label: 'Année d\'étude', type: 'select', options: optAnnee, default: 'L1' },
        { key: 'statut', label: 'Statut', type: 'select', options: ['actif','inactif','suspendu','diplômé'].map(v => ({ value: v, label: v })), default: 'actif' }
      ],
      rowLabel: r => `${r.prenom} ${r.nom}`
    },

    enseignants: {
      title: 'Enseignants', resource: 'enseignants', searchPlaceholder: 'Nom, matricule, spécialité...',
      writeRoles: ['admin'],
      filters: [
        { key: 'statut', label: 'Statut', options: ['actif','inactif','congé'].map(v => ({ value: v, label: v })) },
        { key: 'grade', label: 'Grade', options: ['Professeur','Maître de conférences','Assistant','Chercheur','Vacataire'].map(v => ({ value: v, label: v })) },
        { key: 'departement_id', label: 'Département', options: optDepartements }
      ],
      columns: [
        { label: 'Enseignant', sortable: false, render: r => avatarCell(r.prenom, r.nom, r.matricule) },
        { label: 'Spécialité', sortable: false, render: r => esc(r.specialite || '—') },
        { label: 'Grade', sortKey: 'grade', render: r => esc(r.grade) },
        { label: 'Département', sortable: false, render: r => esc(r.departement_nom || '—') },
        { label: 'Cours', sortKey: 'nb_cours', render: r => `<span class="badge badge-blue">${r.nb_cours} cours</span>` },
        { label: 'Statut', sortKey: 'statut', render: r => badge(r.statut, STATUS_BADGES) }
      ],
      fields: [
        { key: 'matricule', label: 'Matricule', required: true, placeholder: 'ENS-2026-001' },
        { key: 'nom', label: 'Nom', required: true },
        { key: 'prenom', label: 'Prénom', required: true },
        { key: 'email', label: 'Email', type: 'email', required: true },
        { key: 'telephone', label: 'Téléphone' },
        { key: 'specialite', label: 'Spécialité' },
        { key: 'grade', label: 'Grade', type: 'select', options: ['Assistant','Maître de conférences','Professeur','Chercheur','Vacataire'].map(v => ({ value: v, label: v })), default: 'Maître de conférences' },
        { key: 'departement_id', label: 'Département', type: 'select', options: optDepartements },
        { key: 'statut', label: 'Statut', type: 'select', options: ['actif','inactif','congé'].map(v => ({ value: v, label: v })), default: 'actif' }
      ],
      rowLabel: r => `${r.prenom} ${r.nom}`
    },

    cours: {
      title: 'Cours & Modules', resource: 'cours', searchPlaceholder: 'Code, libellé, enseignant...',
      writeRoles: ['admin'],
      filters: [
        { key: 'semestre', label: 'Semestre', options: optSemestre },
        { key: 'departement_id', label: 'Département', options: optDepartements },
        { key: 'statut', label: 'Statut', options: [{ value: 'actif', label: 'Actif' }, { value: 'archivé', label: 'Archivé' }] }
      ],
      columns: [
        { label: 'Module', sortKey: 'code', render: r => `<div class="cell-main">${esc(r.code)}</div><div class="cell-sub">${esc(r.libelle)}</div>` },
        { label: 'Département', sortable: false, render: r => esc(r.departement_code || '—') },
        { label: 'Enseignant', sortable: false, render: r => esc(r.enseignant_nom || 'Non assigné') },
        { label: 'Semestre', sortKey: 'semestre', render: r => `<span class="badge badge-indigo">${esc(r.semestre)}</span>` },
        { label: 'Crédits', sortKey: 'credits', render: r => `${r.credits} ECTS` },
        { label: 'Inscrits', sortKey: 'nb_inscrits', render: r => `<span class="badge badge-blue">${r.nb_inscrits}</span>` },
        { label: 'Statut', sortKey: 'statut', render: r => badge(r.statut, STATUS_BADGES) }
      ],
      fields: [
        { key: 'code', label: 'Code du cours', required: true, placeholder: 'INFO101' },
        { key: 'libelle', label: 'Libellé', required: true, full: true },
        { key: 'credits', label: 'Crédits ECTS', type: 'number', min: 1, max: 12, default: 3 },
        { key: 'volume_horaire', label: 'Volume horaire (h)', type: 'number', min: 1, max: 300, default: 30 },
        { key: 'semestre', label: 'Semestre', type: 'select', options: optSemestre, default: 'S1' },
        { key: 'departement_id', label: 'Département', type: 'select', options: optDepartements },
        { key: 'enseignant_id', label: 'Enseignant titulaire', type: 'select', options: optEnseignants },
        { key: 'description', label: 'Description', type: 'textarea', full: true },
        { key: 'statut', label: 'Statut', type: 'select', options: [{ value: 'actif', label: 'Actif' }, { value: 'archivé', label: 'Archivé' }], default: 'actif' }
      ],
      rowLabel: r => `${r.code} — ${r.libelle}`
    },

    inscriptions: {
      title: 'Inscriptions', resource: 'inscriptions', searchPlaceholder: 'Étudiant, cours...',
      writeRoles: ['admin'],
      filters: [
        { key: 'semestre', label: 'Semestre', options: optSemestre },
        { key: 'statut', label: 'Statut', options: ['en cours','validée','abandonnée'].map(v => ({ value: v, label: v })) }
      ],
      columns: [
        { label: 'Étudiant', sortKey: 'etudiant_nom', render: r => `<div class="cell-main">${esc(r.etudiant_nom)}</div><div class="cell-sub">${esc(r.etudiant_matricule)}</div>` },
        { label: 'Cours', sortKey: 'cours_code', render: r => `<div class="cell-main">${esc(r.cours_code)}</div><div class="cell-sub">${esc(r.cours_libelle)}</div>` },
        { label: 'Semestre', sortKey: 'semestre', render: r => `<span class="badge badge-indigo">${esc(r.semestre)}</span>` },
        { label: 'Date', sortKey: 'date_inscription', render: r => formatDate(r.date_inscription) },
        { label: 'Moyenne', sortKey: 'moyenne', render: r => scoreHtml(r.moyenne) },
        { label: 'Statut', sortKey: 'statut', render: r => badge(r.statut, STATUS_BADGES) }
      ],
      fields: [
        { key: 'etudiant_id', label: 'Étudiant', type: 'select', options: optEtudiants, required: true },
        { key: 'cours_id', label: 'Cours', type: 'select', options: optCours, required: true },
        { key: 'semestre', label: 'Semestre', type: 'select', options: optSemestre, required: true, default: 'S1' },
        { key: 'date_inscription', label: 'Date d\'inscription', type: 'date' },
        { key: 'statut', label: 'Statut', type: 'select', options: ['en cours','validée','abandonnée'].map(v => ({ value: v, label: v })), default: 'en cours' }
      ],
      rowLabel: r => `${r.etudiant_nom} — ${r.cours_code}`
    },

    notes: {
      title: 'Notes & Moyennes', resource: 'notes', searchPlaceholder: 'Étudiant, cours, type...',
      writeRoles: ['admin', 'enseignant'],
      filters: [
        { key: 'type', label: 'Type', options: ['Devoir','Examen','Projet','TP','Quiz'].map(v => ({ value: v, label: v })) },
        { key: 'semestre', label: 'Semestre', options: optSemestre }
      ],
      columns: [
        { label: 'Étudiant', sortKey: 'etudiant_nom', render: r => `<div class="cell-main">${esc(r.etudiant_nom)}</div><div class="cell-sub">${esc(r.etudiant_matricule)}</div>` },
        { label: 'Cours', sortKey: 'cours_code', render: r => `<div class="cell-main">${esc(r.cours_code)}</div><div class="cell-sub">${esc(r.cours_libelle)}</div>` },
        { label: 'Type', sortKey: 'type', render: r => `<span class="badge badge-blue">${esc(r.type)}</span>` },
        { label: 'Note /20', sortKey: 'valeur', render: r => scoreHtml(r.valeur) },
        { label: 'Coef.', sortable: false, render: r => `×${r.coefficient}` },
        { label: 'Date', sortKey: 'created_at', render: r => formatDate(r.created_at) }
      ],
      fields: [
        { key: 'inscription_id', label: 'Inscription (étudiant · cours)', type: 'select', options: optInscriptions, required: true, full: true },
        { key: 'type', label: 'Type d\'évaluation', type: 'select', options: ['Devoir','Examen','Projet','TP','Quiz'].map(v => ({ value: v, label: v })), default: 'Devoir' },
        { key: 'valeur', label: 'Note sur 20', type: 'number', min: 0, max: 20, step: '0.25', required: true },
        { key: 'coefficient', label: 'Coefficient', type: 'number', min: 1, max: 10, default: 1 },
        { key: 'commentaire', label: 'Commentaire', type: 'textarea', full: true }
      ],
      rowLabel: r => `${r.etudiant_nom} — ${r.cours_code} (${r.valeur}/20)`
    },

    emploi: {
      title: 'Emploi du temps', resource: 'emploi', searchPlaceholder: 'Cours, salle, enseignant...',
      writeRoles: ['admin'],
      filters: [
        { key: 'jour', label: 'Jour', options: optJours },
        { key: 'semestre', label: 'Semestre', options: optSemestre }
      ],
      columns: [
        { label: 'Jour', sortKey: 'jour', render: r => `<span class="badge badge-indigo">${esc(r.jour)}</span>` },
        { label: 'Horaires', sortKey: 'heure_debut', render: r => `${esc((r.heure_debut || '').slice(0, 5))} – ${esc((r.heure_fin || '').slice(0, 5))}` },
        { label: 'Cours', sortable: false, render: r => `<div class="cell-main">${esc(r.cours_code)}</div><div class="cell-sub">${esc(r.cours_libelle)}</div>` },
        { label: 'Enseignant', sortable: false, render: r => esc(r.enseignant_nom || '—') },
        { label: 'Salle', sortKey: 'salle', render: r => `<span class="badge badge-gray">${esc(r.salle)}</span>` },
        { label: 'Semestre', sortKey: 'semestre', render: r => esc(r.semestre) }
      ],
      fields: [
        { key: 'cours_id', label: 'Cours', type: 'select', options: optCours, required: true },
        { key: 'enseignant_id', label: 'Enseignant', type: 'select', options: optEnseignants },
        { key: 'jour', label: 'Jour', type: 'select', options: optJours, required: true, default: 'Lundi' },
        { key: 'heure_debut', label: 'Heure de début', type: 'time', required: true },
        { key: 'heure_fin', label: 'Heure de fin', type: 'time', required: true },
        { key: 'salle', label: 'Salle', required: true, placeholder: 'A-101' },
        { key: 'semestre', label: 'Semestre', type: 'select', options: optSemestre, default: 'S1' }
      ],
      rowLabel: r => `${r.cours_code} — ${r.jour} ${(r.heure_debut || '').slice(0, 5)}`
    },

    departements: {
      title: 'Départements', resource: 'departements', searchPlaceholder: 'Code, nom...',
      writeRoles: ['admin'],
      columns: [
        { label: 'Code', sortKey: 'code', render: r => `<span class="badge badge-indigo">${esc(r.code)}</span>` },
        { label: 'Nom', sortKey: 'nom', render: r => `<div class="cell-main">${esc(r.nom)}</div><div class="cell-sub">${esc(r.description || '')}</div>` },
        { label: 'Étudiants', sortKey: 'nb_etudiants', render: r => r.nb_etudiants },
        { label: 'Enseignants', sortable: false, render: r => r.nb_enseignants },
        { label: 'Cours', sortable: false, render: r => r.nb_cours }
      ],
      fields: [
        { key: 'code', label: 'Code', required: true, placeholder: 'INFO' },
        { key: 'nom', label: 'Nom complet', required: true, full: true },
        { key: 'description', label: 'Description', type: 'textarea', full: true }
      ],
      rowLabel: r => r.nom
    },

    utilisateurs: {
      title: 'Utilisateurs', resource: 'utilisateurs', searchPlaceholder: 'Nom, email...',
      writeRoles: ['admin'],
      filters: [
        { key: 'role', label: 'Rôle', options: ['admin','enseignant','etudiant'].map(v => ({ value: v, label: v })) },
        { key: 'actif', label: 'Statut', options: [{ value: '1', label: 'Actif' }, { value: '0', label: 'Désactivé' }] }
      ],
      columns: [
        { label: 'Utilisateur', sortKey: 'nom', render: r => avatarCell(r.prenom, r.nom, r.email) },
        { label: 'Rôle', sortKey: 'role', render: r => badge(r.role, { admin: 'badge-indigo', enseignant: 'badge-blue', etudiant: 'badge-green' }) },
        { label: 'Rattachement', sortable: false, render: r => esc(r.etudiant_nom || r.enseignant_nom || '—') },
        { label: 'Actif', sortable: false, render: r => Number(r.actif) ? badge('actif', STATUS_BADGES) : badge('inactif', STATUS_BADGES) },
        { label: 'Dernière connexion', sortKey: 'dernier_login', render: r => formatDate(r.dernier_login, true) }
      ],
      fields: [
        { key: 'nom', label: 'Nom', required: true },
        { key: 'prenom', label: 'Prénom', required: true },
        { key: 'email', label: 'Email', type: 'email', required: true, full: true },
        { key: 'mot_de_passe', label: 'Mot de passe', type: 'password', createOnly: true, hint: '6 caractères minimum (généré si vide à la création)' },
        { key: 'role', label: 'Rôle', type: 'select', options: ['admin','enseignant','etudiant'].map(v => ({ value: v, label: v })), default: 'etudiant' },
        { key: 'etudiant_id', label: 'Rattacher à un étudiant', type: 'select', options: optEtudiants },
        { key: 'enseignant_id', label: 'Rattacher à un enseignant', type: 'select', options: optEnseignants },
        { key: 'actif', label: 'Compte actif', type: 'checkbox', default: 1, full: true }
      ],
      rowLabel: r => `${r.prenom} ${r.nom}`
    }
  };

  /* ======================= Tableau de bord ======================= */
  async function initDashboard() {
    const root = $('#dashboardRoot');
    if (!root) return;
    try {
      const res = await api('GET', 'stats');
      const s = res.data;
      const isStudent = ROLE === 'etudiant';

      const kpiIcons = ['indigo', 'green', 'amber', 'rose'];
      root.innerHTML = `
        <div class="kpi-grid">
          ${Object.entries(s.kpis).map(([label, value], i) => `
            <div class="kpi-card">
              <div><div class="kpi-label">${esc(label)}</div><div class="kpi-value">${esc(value)}</div></div>
              <div class="kpi-icon ${kpiIcons[i % 4]}">${ICONS.refresh}</div>
            </div>`).join('')}
        </div>
        ${isStudent ? studentDashboard(s) : adminDashboard(s)}
      `;
    } catch (err) {
      root.innerHTML = `<div class="alert-box">${esc(err.message)}</div>`;
    }
  }

  function studentDashboard(s) {
    return `<div class="grid-2">
      <div class="card">
        <div class="card-header"><div><h2 class="card-title">Mes dernières notes</h2><p class="card-subtitle">Évaluations récentes</p></div>
          <a class="btn btn-ghost btn-sm" href="${APP.baseUrl}/index.php?page=notes">Voir tout</a></div>
        <div class="card-body"><ul class="list-clean">
          ${(s.recent_notes || []).map(n => `<li>
            <div><strong>${esc(n.code)}</strong> · ${esc(n.type)} <div class="cell-sub">${esc(n.libelle)}</div></div>
            ${scoreHtml(n.valeur)}
          </li>`).join('') || '<li>Aucune note enregistrée.</li>'}
        </ul></div>
      </div>
      <div class="card">
        <div class="card-header"><div><h2 class="card-title">Mon emploi du temps</h2><p class="card-subtitle">Prochaines séances</p></div>
          <a class="btn btn-ghost btn-sm" href="${APP.baseUrl}/index.php?page=emploi">Voir tout</a></div>
        <div class="card-body"><ul class="list-clean">
          ${(s.schedule || []).map(c => `<li>
            <div><strong>${esc(c.code)}</strong> <div class="cell-sub">${esc(c.salle)} · ${esc(c.jour)}</div></div>
            <span class="badge badge-blue">${esc((c.heure_debut || '').slice(0,5))}–${esc((c.heure_fin || '').slice(0,5))}</span>
          </li>`).join('') || '<li>Aucune séance planifiée.</li>'}
        </ul></div>
      </div>
    </div>`;
  }

  function adminDashboard(s) {
    const maxDept = Math.max(1, ...(s.par_departement || []).map(d => Number(d.etudiants) || 0));
    const dist = s.distribution || {};
    const distEntries = Object.entries(dist).filter(([, v]) => v !== null);
    const maxDist = Math.max(1, ...distEntries.map(([, v]) => Number(v) || 0));
    const semesterMax = Math.max(1, ...(s.par_semestre || []).map(x => Number(x.total) || 0));

    return `
      <div class="grid-2">
        <div class="card">
          <div class="card-header">
            <div><h2 class="card-title">Étudiants par département</h2><p class="card-subtitle">Répartition des effectifs</p></div>
            <span class="badge badge-green">Moyenne générale : ${Number(s.moyenne_generale || 0).toFixed(2)}/20</span>
          </div>
          <div class="card-body">
            ${(s.par_departement || []).map(d => `
              <div class="bar-row">
                <span class="bar-label" title="${esc(d.nom)}">${esc(d.code)}</span>
                <div class="bar-track"><div class="bar-fill" style="width:${Math.round((Number(d.etudiants) || 0) / maxDept * 100)}%"></div></div>
                <span class="bar-value">${d.etudiants} ét.</span>
              </div>`).join('')}
          </div>
        </div>
        <div class="card">
          <div class="card-header"><div><h2 class="card-title">Distribution des notes</h2><p class="card-subtitle">Tranches de notation sur 20</p></div>
            <span class="badge badge-blue">${s.reussite}% ≥ 10</span></div>
          <div class="card-body">
            <div class="chart-bars">
              ${distEntries.map(([label, value]) => `
                <div class="chart-col">
                  <span class="chart-count">${value}</span>
                  <div class="chart-bar" style="height:${Math.max(4, Math.round((Number(value) || 0) / maxDist * 145))}px"></div>
                  <span class="chart-label">${esc(label)}</span>
                </div>`).join('')}
            </div>
          </div>
        </div>
      </div>
      <div class="grid-2">
        <div class="card">
          <div class="card-header"><div><h2 class="card-title">Séances du jour — ${esc(s.jour)}</h2><p class="card-subtitle">Emploi du temps actif</p></div>
            <a class="btn btn-ghost btn-sm" href="${APP.baseUrl}/index.php?page=emploi">Emploi du temps</a></div>
          <div class="card-body"><ul class="list-clean">
            ${(s.seances_du_jour || []).map(c => `<li>
              <div><strong>${esc(c.code)}</strong> · ${esc(c.libelle)} <div class="cell-sub">${esc(c.enseignant_nom || '—')} · ${esc(c.salle)}</div></div>
              <span class="badge badge-blue">${esc((c.heure_debut || '').slice(0,5))}–${esc((c.heure_fin || '').slice(0,5))}</span>
            </li>`).join('') || '<li>Aucune séance aujourd\'hui.</li>'}
          </ul></div>
        </div>
        <div class="card">
          <div class="card-header"><div><h2 class="card-title">Inscriptions par semestre</h2><p class="card-subtitle">Volume d'inscriptions</p></div></div>
          <div class="card-body">
            ${(s.par_semestre || []).map(x => `
              <div class="bar-row">
                <span class="bar-label">${esc(x.semestre)}</span>
                <div class="bar-track"><div class="bar-fill green" style="width:${Math.round((Number(x.total) || 0) / semesterMax * 100)}%"></div></div>
                <span class="bar-value">${x.total}</span>
              </div>`).join('')}
            <hr style="border:0;border-top:1px solid var(--border);margin:18px 0 12px">
            <div class="card-subtitle" style="margin-bottom:10px">Activité récente</div>
            <ul class="list-clean">
              ${(s.activites || []).slice(0, 4).map(a => `<li>
                <div><strong>${esc(a.action)}</strong> <div class="cell-sub">${esc(a.details || '')} · ${esc(a.utilisateur_nom || 'Système')}</div></div>
                <span class="cell-sub">${formatDate(a.created_at, true)}</span>
              </li>`).join('')}
            </ul>
          </div>
        </div>
      </div>`;
  }

  /* ======================= Journal d'activité ======================= */
  async function initJournal() {
    const root = $('#journalRoot');
    if (!root) return;
    try {
      const res = await api('GET', 'journal');
      root.innerHTML = `<div class="card"><div class="card-header">
        <div><h2 class="card-title">Journal d'activité</h2><p class="card-subtitle">15 dernières opérations</p></div></div>
        <div class="table-wrap"><table class="data-table"><thead><tr>
          <th>Date</th><th>Utilisateur</th><th>Action</th><th>Détails</th></tr></thead>
          <tbody>${res.data.map(r => `<tr>
            <td>${formatDate(r.created_at, true)}</td>
            <td class="cell-main">${esc(r.utilisateur_nom || 'Système')}</td>
            <td><span class="badge badge-indigo">${esc(r.action)}</span></td>
            <td>${esc(r.details || '—')}</td>
          </tr>`).join('') || '<tr><td colspan="4" class="empty-state">Aucune activité.</td></tr>'}</tbody>
        </table></div></div>`;
    } catch (err) { root.innerHTML = `<div class="alert-box">${esc(err.message)}</div>`; }
  }

  /* ======================= Profil ======================= */
  async function initProfil() {
    const root = $('#profilRoot');
    if (!root) return;
    try {
      const res = await api('GET', 'profil');
      const p = res.data;
      const linked = p.etudiant || p.enseignant;
      root.innerHTML = `<div class="grid-equal">
        <div class="card">
          <div class="card-header"><div><h2 class="card-title">Mes informations</h2><p class="card-subtitle">Modifiez vos coordonnées</p></div></div>
          <div class="card-body">
            <form id="profilForm" class="form-grid">
              <div class="form-field"><label>Nom</label><input class="input" name="nom" value="${esc(p.nom)}" required></div>
              <div class="form-field"><label>Prénom</label><input class="input" name="prenom" value="${esc(p.prenom)}" required></div>
              <div class="form-field full"><label>Email</label><input class="input" type="email" name="email" value="${esc(p.email)}" required></div>
              <div class="form-field full"><label>Mot de passe actuel</label><input class="input" type="password" name="mot_de_passe_actuel" placeholder="Requis pour changer de mot de passe"></div>
              <div class="form-field"><label>Nouveau mot de passe</label><input class="input" type="password" name="nouveau_mot_de_passe" placeholder="6 caractères min."></div>
              <div class="form-field"><label>Confirmation</label><input class="input" type="password" name="confirmation" placeholder="Répéter le mot de passe"></div>
              <div class="form-field full" id="profilError" hidden style="color:#b91c1c;font-size:12.5px"></div>
              <div class="form-field full"><button class="btn btn-primary" type="submit">Enregistrer les modifications</button></div>
            </form>
          </div>
        </div>
        <div class="card">
          <div class="card-header"><div><h2 class="card-title">Compte & rattachement</h2><p class="card-subtitle">Informations de votre profil</p></div></div>
          <div class="card-body">
            <div class="info-pair"><span>Rôle</span><span>${esc(p.role)}</span></div>
            <div class="info-pair"><span>Dernière connexion</span><span>${formatDate(p.dernier_login, true)}</span></div>
            ${linked ? Object.entries(linked).map(([k, v]) =>
              `<div class="info-pair"><span>${esc(k.replace(/_/g, ' '))}</span><span>${esc(v ?? '—')}</span></div>`).join('') : ''}
            <div style="margin-top:22px;padding:14px;border-radius:10px;background:var(--primary-soft);color:var(--primary);font-size:12.5px">
              Pour toute modification de vos données académiques, contactez l'administration.
            </div>
          </div>
        </div>
      </div>`;

      $('#profilForm').onsubmit = async (ev) => {
        ev.preventDefault();
        const form = ev.target;
        const data = Object.fromEntries(new FormData(form).entries());
        const errBox = $('#profilError');
        errBox.hidden = true;
        if (data.nouveau_mot_de_passe && data.nouveau_mot_de_passe !== data.confirmation) {
          errBox.textContent = 'La confirmation du mot de passe ne correspond pas.';
          errBox.hidden = false;
          return;
        }
        try {
          const out = await api('PUT', 'profil', { data });
          toast(out.message);
          form.reset();
        } catch (err) {
          errBox.textContent = err.message;
          errBox.hidden = false;
        }
      };
    } catch (err) { root.innerHTML = `<div class="alert-box">${esc(err.message)}</div>`; }
  }

  /* ======================= Navigation mobile & init ======================= */
  function initSidebar() {
    const sidebar = $('#sidebar'), backdrop = $('#sidebarBackdrop');
    const open = () => { sidebar.classList.add('open'); backdrop.classList.add('show'); };
    const close = () => { sidebar.classList.remove('open'); backdrop.classList.remove('show'); };
    $('#mobileMenu')?.addEventListener('click', open);
    $('#sidebarClose')?.addEventListener('click', close);
    backdrop?.addEventListener('click', close);
  }

  document.addEventListener('DOMContentLoaded', () => {
    initSidebar();
    $('#modalClose')?.addEventListener('click', closeModal);
    $('#modalCancel')?.addEventListener('click', closeModal);
    modalOverlay()?.addEventListener('click', (e) => { if (e.target === modalOverlay()) closeModal(); });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') { closeModal(); $('#confirmOverlay')?.classList.remove('open'); }
    });

    const page = APP.page;
    if (page === 'dashboard') initDashboard();
    else if (page === 'journal') initJournal();
    else if (page === 'profil') initProfil();
    else if (PAGES[page]) initResourcePage(PAGES[page]);
  });
})();
