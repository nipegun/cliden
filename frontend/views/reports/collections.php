<section class="card">
  <h1><?= fEscape($fT('menu_report_collections')) ?></h1>
  <form method="get" class="form-grid" style="margin-bottom:1rem;">
    <label><?= fEscape($fT('date')) ?> (From)<input type="date" name="from" value="<?= fEscape((string)$dData['from']) ?>"></label>
    <label><?= fEscape($fT('date')) ?> (Until)<input type="date" name="until" value="<?= fEscape((string)$dData['until']) ?>"></label>
    <div class="actions"><button type="submit"><?= fEscape($fT('filter')) ?></button><button type="button" class="button-quiet no-print" onclick="window.print()"><?= fEscape($fT('print')) ?></button></div>
  </form>
  <p><strong>Total: <?= fEscape(fMoney($dData['total'], $dData['currency'])) ?></strong></p>
  <div class="table-wrap">
    <table>
      <thead><tr><th><?= fEscape($fT('date')) ?></th><th><?= fEscape($fT('payment_method')) ?></th><th><?= fEscape($fT('menu_patients')) ?></th><th><?= fEscape($fT('amount')) ?></th><th><?= fEscape($fT('notes')) ?></th></tr></thead>
      <tbody>
      <?php if (empty($dData['rows'])): ?>
        <tr><td colspan="5" class="muted"><?= fEscape($fT('no_records')) ?></td></tr>
      <?php else: foreach ($dData['rows'] as $dR): ?>
        <tr>
          <td><?= fEscape(fDateDisp((string)$dR['payment_date'])) ?></td>
          <td><?= fEscape((string)$dR['method_name']) ?></td>
          <td><?= fEscape((string)$dR['record_number'] . ' · ' . (string)$dR['patient_name']) ?></td>
          <td><?= fEscape(fMoney($dR['net_amount'], $dData['currency'])) ?></td>
          <td><?= fEscape((string)($dR['notes'] ?? '—')) ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>
