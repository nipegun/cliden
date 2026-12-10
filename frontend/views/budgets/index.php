<section class="card">
  <h1><?= fEscape($fT('menu_budgets')) ?></h1>
  <form method="get" class="form-grid" style="margin-bottom:1rem;">
    <label><?= fEscape($fT('status')) ?>
      <select name="status">
        <option value=""><?= fEscape($fT('all')) ?></option>
        <option value="draft" <?= $dData['status'] === 'draft' ? 'selected' : '' ?>><?= fEscape($fT('status_draft')) ?></option>
        <option value="delivered" <?= $dData['status'] === 'delivered' ? 'selected' : '' ?>><?= fEscape($fT('status_delivered')) ?></option>
        <option value="accepted" <?= $dData['status'] === 'accepted' ? 'selected' : '' ?>><?= fEscape($fT('status_accepted')) ?></option>
      </select>
    </label>
    <div class="actions"><button type="submit"><?= fEscape($fT('filter')) ?></button></div>
  </form>
  <div class="table-wrap">
    <table>
      <thead><tr><th>#</th><th><?= fEscape($fT('date')) ?></th><th><?= fEscape($fT('menu_patients')) ?></th><th><?= fEscape($fT('concept')) ?></th><th><?= fEscape($fT('status')) ?></th><th><?= fEscape($fT('amount')) ?></th></tr></thead>
      <tbody>
      <?php if (empty($dData['budgets'])): ?>
        <tr><td colspan="6" class="muted"><?= fEscape($fT('no_records')) ?></td></tr>
      <?php else: foreach ($dData['budgets'] as $dB): ?>
        <tr>
          <td><?= (int)$dB['budget_number'] ?></td>
          <td><?= fEscape(fDateDisp((string)$dB['budget_date'])) ?></td>
          <td><a href="<?= fEscape($vBase . '/patients/' . (int)$dB['patient_id'] . '/budgets/') ?>"><?= fEscape((string)$dB['record_number'] . ' · ' . (string)$dB['patient_name']) ?></a></td>
          <td><?= fEscape((string)$dB['title']) ?></td>
          <td><span class="pill"><?= fEscape($fT('status_' . (string)$dB['status'])) ?></span></td>
          <td><?= fEscape(fMoney($dB['proposal_total'], $dData['currency'])) ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>
