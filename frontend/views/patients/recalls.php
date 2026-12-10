<?php $vActiveTab = 'recalls'; require __DIR__ . '/_bar.php'; ?>
<section class="card">
  <h1><?= fEscape($fT('menu_recalls')) ?></h1>
  <form method="post" class="form-grid" style="margin-bottom:1rem;">
    <?= fCsrfField() ?>
    <input type="hidden" name="op" value="add">
    <label><?= fEscape($fT('concept')) ?><input type="text" name="recall_type" required value="Check-up"></label>
    <label><?= fEscape($fT('date')) ?><input type="date" name="scheduled_date" required value="<?= fEscape(date('Y-m-d')) ?>"></label>
    <label class="check-row"><input type="checkbox" name="channel_phone" value="1" checked> Phone</label>
    <label class="check-row"><input type="checkbox" name="channel_sms" value="1"> SMS</label>
    <label class="field-wide"><?= fEscape($fT('notes')) ?><input type="text" name="comment"></label>
    <div class="actions"><button type="submit"><?= fEscape($fT('create')) ?></button></div>
  </form>
  <div class="table-wrap">
    <table>
      <thead><tr><th><?= fEscape($fT('date')) ?></th><th><?= fEscape($fT('concept')) ?></th><th><?= fEscape($fT('status')) ?></th><th><?= fEscape($fT('notes')) ?></th><th><?= fEscape($fT('actions')) ?></th></tr></thead>
      <tbody>
      <?php if (empty($dData['recalls'])): ?>
        <tr><td colspan="5" class="muted"><?= fEscape($fT('no_records')) ?></td></tr>
      <?php else: foreach ($dData['recalls'] as $dR): ?>
        <tr>
          <td><?= fEscape(fDateDisp((string)$dR['scheduled_date'])) ?></td>
          <td><?= fEscape((string)$dR['recall_type']) ?></td>
          <td><span class="pill"><?= fEscape($fT('status_' . (string)$dR['status'])) ?></span></td>
          <td><?= fEscape((string)($dR['comment'] ?? '—')) ?></td>
          <td>
            <?php if ($dR['status'] === 'pending'): ?>
              <form method="post" class="inline-form">
                <?= fCsrfField() ?>
                <input type="hidden" name="op" value="complete">
                <input type="hidden" name="recall_id" value="<?= (int)$dR['id'] ?>">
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
