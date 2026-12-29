<?php
declare(strict_types=1);
?>
    </main>
  </div>
</div>

<!-- Modale générique -->
<div class="modal-overlay" id="modalOverlay" aria-hidden="true">
  <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
    <div class="modal-header">
      <div>
        <h2 id="modalTitle">Formulaire</h2>
        <p id="modalSubtitle" class="modal-subtitle"></p>
      </div>
      <button type="button" class="modal-close" id="modalClose" aria-label="Fermer">&times;</button>
    </div>
    <form id="modalForm" novalidate>
      <div id="modalErrors" class="form-errors" hidden></div>
      <div id="modalBody" class="modal-body"></div>
      <div class="modal-footer">
        <button type="button" class="btn btn-ghost" id="modalCancel">Annuler</button>
        <button type="submit" class="btn btn-primary" id="modalSubmit">Enregistrer</button>
      </div>
    </form>
  </div>
</div>

<!-- Modale de confirmation -->
<div class="modal-overlay" id="confirmOverlay" aria-hidden="true">
  <div class="modal modal-sm" role="alertdialog" aria-modal="true">
    <div class="modal-header">
      <h2 id="confirmTitle">Confirmer la suppression</h2>
      <button type="button" class="modal-close" id="confirmClose" aria-label="Fermer">&times;</button>
    </div>
    <div class="modal-body"><p id="confirmMessage" class="confirm-text"></p></div>
    <div class="modal-footer">
      <button type="button" class="btn btn-ghost" id="confirmCancel">Annuler</button>
      <button type="button" class="btn btn-danger" id="confirmOk">Supprimer</button>
    </div>
  </div>
</div>

<script>
window.APP = {
  csrf: <?= json_encode($csrfToken) ?>,
  role: <?= json_encode($currentUser['role']) ?>,
  userId: <?= (int) $currentUser['id'] ?>,
  baseUrl: <?= json_encode(rtrim((string) ($CONFIG['app']['base_url'] ?? ''), '/')) ?>,
  page: <?= json_encode($pageKey) ?>
};
</script>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
