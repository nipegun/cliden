<section class="card">
  <div class="actions" style="justify-content:space-between;margin-bottom:.75rem;">
    <h1><?= fEscape($fT('menu_report_financial_suite')) ?></h1>
    <button type="button" class="button-quiet no-print" onclick="window.print()"><?= fEscape($fT('print')) ?></button>
  </div>
  <div class="stats-grid">
    <div class="stat-card"><span class="stat-label"><?= fEscape($fT('menu_report_production')) ?></span><span class="stat-value"><?= fEscape(fMoney($dData['production'], $dData['currency'])) ?></span></div>
    <div class="stat-card"><span class="stat-label"><?= fEscape($fT('balance_charged')) ?></span><span class="stat-value"><?= fEscape(fMoney($dData['charged'], $dData['currency'])) ?></span></div>
    <div class="stat-card"><span class="stat-label"><?= fEscape($fT('balance_paid')) ?></span><span class="stat-value"><?= fEscape(fMoney($dData['collected'], $dData['currency'])) ?></span></div>
    <div class="stat-card"><span class="stat-label"><?= fEscape($fT('balance_debt')) ?></span><span class="stat-value"><?= fEscape(fMoney($dData['pending'], $dData['currency'])) ?></span></div>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th><?= fEscape($fT('date')) ?></th><th>#</th><th><?= fEscape($fT('amount')) ?></th></tr></thead>
      <tbody>
      <?php if (empty($dData['monthly'])): ?>
        <tr><td colspan="3" class="muted"><?= fEscape($fT('no_records')) ?></td></tr>
      <?php else: foreach ($dData['monthly'] as $dM): ?>
        <tr><td><?= fEscape((string)$dM['ym']) ?></td><td><?= (int)$dM['cnt'] ?></td><td><?= fEscape(fMoney($dM['collected'], $dData['currency'])) ?></td></tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>
