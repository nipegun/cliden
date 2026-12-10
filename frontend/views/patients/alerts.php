<?php $vActiveTab = 'alerts'; require __DIR__ . '/_bar.php'; ?>
<section class="card">
  <h1><?= fEscape($fT('clinical_alerts')) ?></h1>
  <form method="post" class="form-grid" style="margin-bottom:1rem;">
    <?= fCsrfField() ?>
    <input type="hidden" name="op" value="add">
    <label class="field-wide"><?= fEscape($fT('clinical_alerts')) ?><input type="text" name="body" required></label>
    <div class="actions"><button type="submit"><?= fEscape($fT('save')) ?></button></div>
  </form>
  <?php if (empty($dData['alerts'])): ?>
    <p class="muted"><?= fEscape($fT('no_records')) ?></p>
  <?php else: foreach ($dData['alerts'] as $dA): ?>
    <div class="notice error" style="display:flex;justify-content:space-between;align-items:center;gap:1rem;">
      <span><?= fEscape((string)$dA['body']) ?></span>
      <form method="post" class="inline-form">
        <?= fCsrfField() ?>
        <input type="hidden" name="op" value="deactivate">
        <input type="hidden" name="alert_id" value="<?= (int)$dA['id'] ?>">
        <button type="submit" class="button-quiet"><?= fEscape($fT('complete')) ?></button>
      </form>
    </div>
  <?php endforeach; endif; ?>
</section>
