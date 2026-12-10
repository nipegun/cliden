<section class="card">
  <h1><?= fEscape($fT('menu_account')) ?></h1>
  <p class="muted"><?= fEscape($vActor->vDisplayName) ?> (<?= fEscape($vActor->vUsername) ?>)</p>
  <?php if (!empty($dData['notice'])): ?><div class="notice" role="status"><?= fEscape($fT((string)$dData['notice'])) ?></div><?php endif; ?>
  <?php if (!empty($dData['error'])): ?><div class="notice error" role="alert"><?= fEscape($fT((string)$dData['error'])) ?></div><?php endif; ?>
  <form method="post" class="form-stack">
    <?= fCsrfField() ?>
    <label><?= fEscape($fT('current_password')) ?><input type="password" name="current_password" required></label>
    <label><?= fEscape($fT('new_password')) ?><input type="password" name="new_password" minlength="10" required></label>
    <div><button type="submit"><?= fEscape($fT('change_password')) ?></button></div>
  </form>
</section>
