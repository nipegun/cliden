<?php $vActiveTab = 'prescriptions'; require dirname(__DIR__) . '/patients/_bar.php'; ?>
<section class="card">
  <h1><?= fEscape($fT('prescriptions')) ?></h1>
  <form method="post" class="form-grid" style="margin-bottom:1rem;">
    <?= fCsrfField() ?>
    <label><?= fEscape($fT('date')) ?><input type="date" name="prescription_date" value="<?= fEscape(date('Y-m-d')) ?>" required></label>
    <label>Medication *<input type="text" name="medication" required></label>
    <label>Dosage<input type="text" name="dosage"></label>
    <label>Units<input type="text" name="units"></label>
    <label class="field-wide"><?= fEscape($fT('notes')) ?><input type="text" name="instructions"></label>
    <div class="actions"><button type="submit"><?= fEscape($fT('create')) ?></button></div>
  </form>
  <div class="table-wrap">
    <table>
      <thead><tr><th><?= fEscape($fT('date')) ?></th><th>Medication</th><th>Dosage</th><th>Units</th><th><?= fEscape($fT('notes')) ?></th></tr></thead>
      <tbody>
      <?php if (empty($dData['prescriptions'])): ?>
        <tr><td colspan="5" class="muted"><?= fEscape($fT('no_records')) ?></td></tr>
      <?php else: foreach ($dData['prescriptions'] as $dRx): ?>
        <tr>
          <td><?= fEscape(fDateDisp((string)$dRx['prescription_date'])) ?></td>
          <td><strong><?= fEscape((string)$dRx['medication']) ?></strong></td>
          <td><?= fEscape((string)($dRx['dosage'] ?? '—')) ?></td>
          <td><?= fEscape((string)($dRx['units'] ?? '—')) ?></td>
          <td><?= fEscape((string)($dRx['instructions'] ?? '—')) ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>
