<section class="card">
  <div class="actions" style="justify-content:space-between;margin-bottom:.75rem;">
    <h1><?= fEscape($fT('menu_report_outstanding')) ?></h1>
    <button type="button" class="button-quiet no-print" onclick="window.print()"><?= fEscape($fT('print')) ?></button>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th><?= fEscape($fT('record_number')) ?></th><th><?= fEscape($fT('menu_patients')) ?></th><th><?= fEscape($fT('balance_charged')) ?></th><th><?= fEscape($fT('balance_paid')) ?></th><th><?= fEscape($fT('balance_debt')) ?></th></tr></thead>
      <tbody>
      <?php if (empty($dData['rows'])): ?>
        <tr><td colspan="5" class="muted"><?= fEscape($fT('no_records')) ?></td></tr>
      <?php else: foreach ($dData['rows'] as $dR): ?>
        <tr>
          <td><?= fEscape((string)$dR['record_number']) ?></td>
          <td><a href="<?= fEscape($vBase . '/patients/' . (int)$dR['id'] . '/billing/') ?>"><?= fEscape((string)$dR['patient_name']) ?></a></td>
          <td><?= fEscape(fMoney($dR['charged'], $dData['currency'])) ?></td>
          <td><?= fEscape(fMoney($dR['paid'], $dData['currency'])) ?></td>
          <td><strong><?= fEscape(fMoney($dR['pending'], $dData['currency'])) ?></strong></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>
