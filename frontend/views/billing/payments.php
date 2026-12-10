<section class="card">
  <h1><?= fEscape($fT('menu_payments')) ?></h1>
  <div class="table-wrap">
    <table>
      <thead><tr><th><?= fEscape($fT('date')) ?></th><th><?= fEscape($fT('menu_patients')) ?></th><th><?= fEscape($fT('payment_method')) ?></th><th><?= fEscape($fT('amount')) ?></th><th><?= fEscape($fT('notes')) ?></th></tr></thead>
      <tbody>
      <?php if (empty($dData['payments'])): ?>
        <tr><td colspan="5" class="muted"><?= fEscape($fT('no_records')) ?></td></tr>
      <?php else: foreach ($dData['payments'] as $dPy): ?>
        <tr>
          <td><?= fEscape(fDateDisp((string)$dPy['payment_date'])) ?></td>
          <td><a href="<?= fEscape($vBase . '/patients/' . (int)$dPy['patient_id'] . '/billing/') ?>"><?= fEscape((string)$dPy['record_number'] . ' · ' . (string)$dPy['patient_name']) ?></a></td>
          <td><?= fEscape((string)($dPy['method_name'] ?? '—')) ?></td>
          <td><?= fEscape(fMoney((float)$dPy['amount'] - (float)$dPy['unavailable_amount'], $dData['currency'])) ?></td>
          <td><?= fEscape((string)($dPy['notes'] ?? '—')) ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>
