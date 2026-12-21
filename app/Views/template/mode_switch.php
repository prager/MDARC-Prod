<!-- update 1 -->
<div class="modal fade" id="modeConfirmation" tabindex="-1" aria-labelledby="modeConfirmationTitle" aria-hidden="true">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header">
      <h5 class="modal-title" id="modeConfirmationTitle">Switch databases?</h5>
      <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cancel"></button>
    </div>
    <form method="post" action="<?= site_url('switch-mode') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="mode" id="requestedMode">
      <div class="modal-body">Switch to <strong id="modeName"></strong> database? You will be logged out and must sign in again using an account in that database.</div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Yes, switch and log out</button>
      </div>
    </form>
  </div></div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.getElementById('developmentMode');
    const original = <?= \App\Libraries\BrowserMode::current() === 'development' ? 'true' : 'false' ?>;
    const modal = document.getElementById('modeConfirmation');
    toggle.addEventListener('change', function () {
        const mode = toggle.checked ? 'development' : 'production';
        document.getElementById('requestedMode').value = mode;
        document.getElementById('modeName').textContent = mode;
        bootstrap.Modal.getOrCreateInstance(modal).show();
    });
    modal.addEventListener('hidden.bs.modal', function () { toggle.checked = original; });
});
</script>
