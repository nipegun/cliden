<?php
$vActiveTab = 'odontogram';
require dirname(__DIR__) . '/patients/_bar.php';
$dTeeth = $dData['teeth'];
$aUpper = ['18','17','16','15','14','13','12','11','21','22','23','24','25','26','27','28'];
$aLower = ['48','47','46','45','44','43','42','41','31','32','33','34','35','36','37','38'];
?>
<section class="card">
  <h1><?= fEscape($fT('clinical_odontogram')) ?></h1>
  <div class="odg-arch">
    <?php foreach ($aUpper as $vFdi): $vCond = (string)($dTeeth[$vFdi]['condition_code'] ?? 'healthy'); ?>
      <div class="odg-tooth cond-<?= fEscape($vCond) ?>" title="<?= fEscape((string)($dTeeth[$vFdi]['notes'] ?? $vCond)) ?>">
        <svg viewBox="0 0 36 36" width="28" height="28" aria-hidden="true"><rect x="6" y="6" width="24" height="24" rx="6" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="18" cy="18" r="5" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>
        <span><?= fEscape($vFdi) ?></span>
      </div>
    <?php endforeach; ?>
  </div>
  <div class="odg-arch">
    <?php foreach ($aLower as $vFdi): $vCond = (string)($dTeeth[$vFdi]['condition_code'] ?? 'healthy'); ?>
      <div class="odg-tooth cond-<?= fEscape($vCond) ?>" title="<?= fEscape((string)($dTeeth[$vFdi]['notes'] ?? $vCond)) ?>">
        <svg viewBox="0 0 36 36" width="28" height="28" aria-hidden="true"><rect x="6" y="6" width="24" height="24" rx="6" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="18" cy="18" r="5" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>
        <span><?= fEscape($vFdi) ?></span>
      </div>
    <?php endforeach; ?>
  </div>

  <form method="post" class="form-grid" style="margin-top:1rem;">
    <?= fCsrfField() ?>
    <label><?= fEscape($fT('tooth_fdi')) ?>
      <select name="tooth_fdi">
        <?php foreach (array_merge($aUpper, $aLower) as $vFdi): ?>
          <option value="<?= fEscape($vFdi) ?>"><?= fEscape($vFdi) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label><?= fEscape($fT('status')) ?>
      <select name="condition_code">
        <option value="healthy"><?= fEscape($fT('condition_healthy')) ?></option>
        <option value="planned"><?= fEscape($fT('condition_planned')) ?></option>
        <option value="treated"><?= fEscape($fT('condition_treated')) ?></option>
        <option value="missing"><?= fEscape($fT('condition_missing')) ?></option>
        <option value="implant"><?= fEscape($fT('condition_implant')) ?></option>
      </select>
    </label>
    <label><?= fEscape($fT('notes')) ?><input type="text" name="notes"></label>
    <div class="actions"><button type="submit"><?= fEscape($fT('save')) ?></button></div>
  </form>
</section>
