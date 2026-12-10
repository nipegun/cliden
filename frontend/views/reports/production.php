<section class="card">
  <div class="actions" style="justify-content:space-between;margin-bottom:.75rem;">
    <h1><?= fEscape($fT('menu_report_production')) ?></h1>
    <button type="button" class="button-quiet no-print" onclick="window.print()"><?= fEscape($fT('print')) ?></button>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th><?= fEscape($fT('professional')) ?></th><th>#</th><th><?= fEscape($fT('amount')) ?></th></tr></thead>
      <tbody>
      <?php if (empty($dData['rows'])): ?>
        <tr><td colspan="3" class="muted"><?= fEscape($fT('no_records')) ?></td></tr>
      <?php else: foreach ($dData['rows'] as $dR): ?>
        <tr><td><strong><?= fEscape((string)$dR['prof_name']) ?></strong></td><td><?= (int)$dR['entries'] ?></td><td><?= fEscape(fMoney($dR['produced'], $dData['currency'])) ?></td></tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>
