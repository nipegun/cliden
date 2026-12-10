<?php $vActiveTab = 'budgets'; require dirname(__DIR__) . '/patients/_bar.php'; ?>
<section class="card">
  <h1><?= fEscape($fT('menu_budgets')) ?></h1>
  <form method="post" class="form-grid" style="margin-bottom:1rem;">
    <?= fCsrfField() ?>
    <input type="hidden" name="op" value="create">
    <label><?= fEscape($fT('concept')) ?><input type="text" name="title" placeholder="Treatment proposal"></label>
    <label><?= fEscape($fT('treatment')) ?><input type="text" name="line_description" required></label>
    <label><?= fEscape($fT('tooth_fdi')) ?><input type="text" name="tooth_fdi"></label>
    <label><?= fEscape($fT('amount')) ?><input type="number" step="0.01" name="line_price" value="0.00"></label>
    <div class="actions"><button type="submit"><?= fEscape($fT('create')) ?></button></div>
  </form>
  <div class="table-wrap">
    <table>
      <thead><tr><th>#</th><th><?= fEscape($fT('date')) ?></th><th><?= fEscape($fT('concept')) ?></th><th><?= fEscape($fT('status')) ?></th><th><?= fEscape($fT('amount')) ?></th><th><?= fEscape($fT('actions')) ?></th></tr></thead>
      <tbody>
      <?php if (empty($dData['budgets'])): ?>
        <tr><td colspan="6" class="muted"><?= fEscape($fT('no_records')) ?></td></tr>
      <?php else: foreach ($dData['budgets'] as $dB): ?>
        <tr>
          <td><?= (int)$dB['budget_number'] ?></td>
          <td><?= fEscape(fDateDisp((string)$dB['budget_date'])) ?></td>
          <td><?= fEscape((string)$dB['title']) ?> (<?= (int)$dB['line_count'] ?>)</td>
          <td><span class="pill"><?= fEscape($fT('status_' . (string)$dB['status'])) ?></span></td>
          <td><?= fEscape(fMoney($dB['proposal_total'], $dData['currency'])) ?></td>
          <td>
            <?php if ($dB['status'] !== 'accepted'): ?>
              <form method="post" class="inline-form">
                <?= fCsrfField() ?>
                <input type="hidden" name="op" value="accept">
                <input type="hidden" name="budget_id" value="<?= (int)$dB['id'] ?>">
                <button type="submit" class="button-quiet"><?= fEscape($fT('accept')) ?></button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>
