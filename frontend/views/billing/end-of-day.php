<section class="card">
  <h1><?= fEscape($fT('menu_end_of_day')) ?></h1>
  <form method="get" class="form-grid" style="margin-bottom:1rem;">
    <label><?= fEscape($fT('date')) ?><input type="date" name="date" value="<?= fEscape((string)$dData['date']) ?>"></label>
    <div class="actions"><button type="submit"><?= fEscape($fT('filter')) ?></button><button type="button" class="button-quiet no-print" onclick="window.print()"><?= fEscape($fT('print')) ?></button></div>
  </form>
  <div class="stats-grid">
    <div class="stat-card"><span class="stat-label"><?= fEscape($fT('menu_report_production')) ?></span><span class="stat-value"><?= fEscape(fMoney($dData['produced'], $dData['currency'])) ?></span></div>
    <div class="stat-card"><span class="stat-label"><?= fEscape($fT('menu_payments')) ?></span><span class="stat-value"><?= fEscape(fMoney($dData['collected'], $dData['currency'])) ?></span></div>
    <div class="stat-card"><span class="stat-label"><?= fEscape($fT('menu_documents')) ?></span><span class="stat-value"><?= (int)$dData['documents_count'] ?></span></div>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th><?= fEscape($fT('payment_method')) ?></th><th>#</th><th><?= fEscape($fT('amount')) ?></th></tr></thead>
      <tbody>
      <?php if (empty($dData['methods'])): ?>
        <tr><td colspan="3" class="muted"><?= fEscape($fT('no_records')) ?></td></tr>
      <?php else: foreach ($dData['methods'] as $dM): ?>
        <tr><td><?= fEscape((string)$dM['method_name']) ?></td><td><?= (int)$dM['cnt'] ?></td><td><?= fEscape(fMoney($dM['total'], $dData['currency'])) ?></td></tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>
