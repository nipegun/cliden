<?php $vActiveTab = 'entries'; require dirname(__DIR__) . '/patients/_bar.php'; ?>
<section class="card">
  <h1><?= fEscape($fT('clinical_entries')) ?></h1>
  <form method="post" class="form-grid" style="margin-bottom:1rem;">
    <?= fCsrfField() ?>
    <input type="hidden" name="op" value="add">
    <label><?= fEscape($fT('treatment')) ?>
      <select name="treatment_id">
        <option value="">—</option>
        <?php foreach ($dData['treatments'] as $dTr): ?>
          <option value="<?= (int)$dTr['id'] ?>"><?= fEscape((string)$dTr['code'] . ' · ' . (string)$dTr['name'] . ' (' . number_format((float)$dTr['default_price'], 2) . ')') ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label><?= fEscape($fT('concept')) ?><input type="text" name="description" placeholder="<?= fEscape($fT('treatment')) ?>"></label>
    <label><?= fEscape($fT('tooth_fdi')) ?><input type="text" name="tooth_fdi" maxlength="16" placeholder="11..48"></label>
    <label><?= fEscape($fT('professional')) ?>
      <select name="professional_id">
        <option value="">—</option>
        <?php foreach ($dData['professionals'] as $dPr): ?>
          <option value="<?= (int)$dPr['id'] ?>"><?= fEscape((string)($dPr['alias'] ?: ($dPr['first_name'] . ' ' . $dPr['last_name']))) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label><?= fEscape($fT('status')) ?>
      <select name="status">
        <option value="planned"><?= fEscape($fT('status_planned')) ?></option>
        <option value="in_progress"><?= fEscape($fT('status_in_progress')) ?></option>
        <option value="completed"><?= fEscape($fT('status_completed')) ?></option>
        <option value="previous"><?= fEscape($fT('status_previous')) ?></option>
      </select>
    </label>
    <label><?= fEscape($fT('date')) ?><input type="date" name="clinical_date" value="<?= fEscape(date('Y-m-d')) ?>"></label>
    <label><?= fEscape($fT('amount')) ?><input type="number" step="0.01" name="amount" value="0.00"></label>
    <div class="actions"><button type="submit"><?= fEscape($fT('create')) ?></button></div>
  </form>

  <div class="table-wrap">
    <table>
      <thead><tr><th>#</th><th><?= fEscape($fT('date')) ?></th><th><?= fEscape($fT('treatment')) ?></th><th><?= fEscape($fT('tooth_fdi')) ?></th><th><?= fEscape($fT('professional')) ?></th><th><?= fEscape($fT('status')) ?></th><th><?= fEscape($fT('amount')) ?></th><th><?= fEscape($fT('actions')) ?></th></tr></thead>
      <tbody>
      <?php if (empty($dData['entries'])): ?>
        <tr><td colspan="8" class="muted"><?= fEscape($fT('no_records')) ?></td></tr>
      <?php else: foreach ($dData['entries'] as $dE): ?>
        <tr>
          <td><?= (int)$dE['entry_number'] ?></td>
          <td><?= fEscape(fDateDisp((string)($dE['clinical_date'] ?? ''))) ?></td>
          <td><strong><?= fEscape((string)$dE['description']) ?></strong><?php if (!empty($dE['treatment_code'])): ?> <span class="muted">(<?= fEscape((string)$dE['treatment_code']) ?>)</span><?php endif; ?></td>
          <td><?= fEscape((string)($dE['tooth_fdi'] ?? '—')) ?></td>
          <td><?= fEscape((string)($dE['prof_alias'] ?? '—')) ?></td>
          <td><span class="pill"><?= fEscape($fT('status_' . (string)$dE['status'])) ?></span></td>
          <td><?= fEscape(fMoney($dE['amount'], $dData['currency'])) ?></td>
          <td>
            <?php if ($dE['status'] !== 'completed' && $dE['status'] !== 'cancelled'): ?>
              <form method="post" class="inline-form">
                <?= fCsrfField() ?>
                <input type="hidden" name="op" value="complete">
                <input type="hidden" name="entry_id" value="<?= (int)$dE['id'] ?>">
                <button type="submit" class="button-quiet"><?= fEscape($fT('complete')) ?></button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>
