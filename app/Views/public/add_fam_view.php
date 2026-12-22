<?php $form = $form ?? []; $msg = $msg ?? ''; $added = $added ?? []; ?>
<section id="learn" class="p-5">
  <div class="container">
    <div class="row mt-3">
      <div class="col-lg-8 mt-3 offset-lg-1">
        <h5>Add a family member</h5>
        <p class="mb-0">Living at the same address as <?= esc($primary_name) ?>.</p>
      </div>
    </div>
    <?php if ($added !== []): ?>
    <div class="row mt-3">
      <div class="col-lg-10 offset-lg-1">
        <div class="alert alert-success mb-0">
          Added: <?= esc(implode(', ', $added)) ?>
        </div>
      </div>
    </div>
    <?php endif; ?>
    <?php if ($msg !== ''): ?>
    <div class="row mt-3">
      <div class="col-lg-10 offset-lg-1">
        <div class="alert alert-danger"><?= $msg ?></div>
      </div>
    </div>
    <?php endif; ?>
    <div class="row mt-3">
      <div class="col-lg-10 offset-lg-1">
        <small>Entries marked with <span style="color: red;">*</span> are required</small>
      </div>
    </div>
    <form class="needs-validation" action="<?= base_url() . 'index.php/process-pub-fam' ?>" method="post">
      <div class="row mt-3">
        <div class="col-lg-3 offset-lg-1">
          <label for="fname">First Name <span style="color: red;">*</span></label>
          <input type="text" class="form-control" id="fname" name="fname" maxlength="24" value="<?= esc($form['fname'] ?? '') ?>" required>
        </div>
        <div class="col-lg-3">
          <label for="lname">Last Name <span style="color: red;">*</span></label>
          <input type="text" class="form-control" id="lname" name="lname" maxlength="17" value="<?= esc($form['lname'] ?? '') ?>" required>
        </div>
        <div class="col-lg-3">
          <label for="callsign">Callsign (Enter SWL if no Callsign) <span style="color: red;">*</span></label>
          <input type="text" class="form-control" id="callsign" name="callsign" maxlength="8" value="<?= esc($form['callsign'] ?? '') ?>" required>
        </div>
      </div>
      <div class="row mt-3">
        <div class="col-lg-4 offset-lg-1">
          <label for="sel_lic">License Type</label>
          <select class="form-select" name="sel_lic">
            <?php foreach ($lic as $license): ?>
              <option value="<?= esc($license) ?>"<?= (($form['sel_lic'] ?? 'Technician') === $license) ? ' selected' : '' ?>><?= esc($license) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-lg-4">
          <label for="mem_types">Member Type</label>
          <select class="form-select" id="mem_types" name="mem_types">
            <option value="3"<?= ((int) ($form['mem_types'] ?? 3) === 3) ? ' selected' : '' ?>>Spouse</option>
            <option value="4"<?= ((int) ($form['mem_types'] ?? 3) === 4) ? ' selected' : '' ?>>Additional</option>
          </select>
        </div>
      </div>
      <div class="row mt-3">
        <div class="col-lg-3 offset-lg-1">
          <label for="w_phone">Cell Phone</label>
          <input type="text" class="form-control" id="w_phone" name="w_phone" value="<?= esc($form['w_phone'] ?? '') ?>">
        </div>
        <div class="col-lg-3">
          <label for="h_phone">Home Phone</label>
          <input type="text" class="form-control" id="h_phone" name="h_phone" value="<?= esc($form['h_phone'] ?? '') ?>">
        </div>
        <div class="col-lg-3">
          <label for="email">Email</label>
          <input type="email" class="form-control" id="email" name="email" maxlength="75" value="<?= esc($form['email'] ?? '') ?>">
        </div>
      </div>
      <div class="row mt-3">
        <div class="col-lg-3 offset-lg-1">
          <div class="form-check">
            <label class="form-check-label" for="arrl"> ARRL Member </label>
            <input class="form-check-input" type="checkbox" name="arrl" id="arrl" <?= isset($form['arrl']) ? 'checked' : '' ?>>
          </div>
        </div>
      </div>
      <div class="row mt-3">
        <div class="col-lg-8 offset-lg-1">
          <label for="comment">Comments</label>
          <textarea class="form-control" id="comment" name="comment" rows="4"><?= esc($form['comment'] ?? '') ?></textarea>
        </div>
      </div>
      <div class="row mt-5">
        <div class="col offset-lg-1">
          <p class="text-muted">Check "Add Family Member" to add another person at this address. Leave it unchecked to continue to payment.</p>
        </div>
      </div>
      <div class="row mt-1 mb-4">
        <div class="col-lg-5 offset-lg-1">
          <div class="d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-primary">Process Application</button>
            <a class="btn btn-secondary" href="<?= base_url() . 'index.php/add-mem/new-member?restore=1' ?>">Cancel</a>
          </div>
        </div>
        <div class="col-lg-4">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="add_fam" value="add_fam" id="add_fam" <?= (($form['add_fam'] ?? '') === 'add_fam') ? 'checked' : '' ?>>
            <label class="form-check-label" for="add_fam"> Add Family Member </label>
          </div>
        </div>
      </div>
    </form>
  </div>
</section>
