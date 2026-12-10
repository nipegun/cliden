<?php $vActiveTab = 'periodontal'; require dirname(__DIR__) . '/patients/_bar.php'; ?>
<section class="card">
  <h1><?= fEscape($fT('periodontal_chart')) ?></h1>
  <form method="post" class="form-grid" style="margin-bottom:1rem;">
    <?= fCsrfField() ?>
    <label><?= fEscape($fT('date')) ?><input type="date" name="exam_date" value="<?= fEscape(date('Y-m-d')) ?>" required></label>
    <label>Bleeding (%)<input type="number" name="bleeding_pct" min="0" max="100" value="0"></label>
    <label>Plaque (%)<input type="number" name="plaque_pct" min="0" max="100" value="0"></label>
    <label>Max pocket (mm)<input type="number" name="max_pocket_mm" min="0" max="15" value="2"></label>
    <label class="field-wide"><?= fEscape($fT('notes')) ?><input type="text" name="notes"></label>
    <div class="actions"><button type="submit"><?= fEscape($fT('save')) ?></button></div>
  </form>
  <div class="table-wrap">
    <table>
      <thead><tr><th><?= fEscape($fT('date')) ?></th><th>Bleeding %</th><th>Plaque %</th><th>Max pocket (mm)</th><th><?= fEscape($fT('notes')) ?></th></tr></thead>
      <tbody>
      <?php if (empty($dData['charts'])): ?>
        <tr><td colspan="5" class="muted"><?= fEscape($fT('no_records')) ?></td></tr>
      <?php else: foreach ($dData['charts'] as $dC): $dM = json_decode((string)$dC['measurements_json'], true) ?: []; ?>
        <tr>
          <td><?= fEscape(fDateDisp((string)$dC['exam_date'])) ?></td>
          <td><?= (int)($dM['bleeding_pct'] ?? 0) ?>%</td>
          <td><?= (int)($dM['plaque_pct'] ?? 0) ?>%</td>
          <td><?= (int)($dM['max_pocket_mm'] ?? 0) ?> mm</td>
          <td><?= fEscape((string)($dC['notes'] ?? '—')) ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>
