<?php $vActiveTab = 'orthodontics'; require __DIR__ . '/_bar.php'; $dO = $dData['ortho']; ?>
<section class="card">
  <h1><?= fEscape($fT('orthodontics')) ?></h1>
  <form method="post" class="form-grid">
    <?= fCsrfField() ?>
    <label><?= fEscape($fT('date')) ?> (Start)<input type="date" name="start_date" value="<?= fEscape((string)($dO['start_date'] ?? '')) ?>"></label>
    <label><?= fEscape($fT('date')) ?> (End)<input type="date" name="end_date" value="<?= fEscape((string)($dO['end_date'] ?? '')) ?>"></label>
    <label>Retention start<input type="date" name="retention_start_date" value="<?= fEscape((string)($dO['retention_start_date'] ?? '')) ?>"></label>
    <label>Retention end<input type="date" name="retention_end_date" value="<?= fEscape((string)($dO['retention_end_date'] ?? '')) ?>"></label>
    <label class="field-wide">Appliance<input type="text" name="appliance" value="<?= fEscape((string)($dO['appliance'] ?? '')) ?>"></label>
    <label class="field-wide">Diagnosis<textarea name="diagnosis"><?= fEscape((string)($dO['diagnosis'] ?? '')) ?></textarea></label>
    <label class="field-wide">Treatment plan<textarea name="treatment_plan"><?= fEscape((string)($dO['treatment_plan'] ?? '')) ?></textarea></label>
    <label class="field-wide"><?= fEscape($fT('notes')) ?><textarea name="observations"><?= fEscape((string)($dO['observations'] ?? '')) ?></textarea></label>
    <div class="actions field-wide"><button type="submit"><?= fEscape($fT('save')) ?></button></div>
  </form>
</section>
