<section class="card">
  <h1><?= fEscape($fT('menu_tariffs_treatments')) ?></h1>
  <form method="post" class="form-grid" style="margin-bottom:1rem;">
    <?= fCsrfField() ?>
    <label>Code *<input type="text" name="code" required></label>
    <label><?= fEscape($fT('treatment')) ?> *<input type="text" name="name" required></label>
    <label><?= fEscape($fT('amount')) ?><input type="number" step="0.01" name="default_price" value="0.00"></label>
    <label>Tax (%)<input type="number" step="0.01" name="tax_rate" value="0.00"></label>
    <div class="actions"><button type="submit"><?= fEscape($fT('save')) ?></button></div>
  </form>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Code</th><th><?= fEscape($fT('treatment')) ?></th><th><?= fEscape($fT('amount')) ?></th><th>Tax %</th></tr></thead>
      <tbody>
      <?php if (empty($dData['rows'])): ?>
        <tr><td colspan="4" class="muted"><?= fEscape($fT('no_records')) ?></td></tr>
      <?php else: foreach ($dData['rows'] as $dR): ?>
        <tr>
          <td><strong><?= fEscape((string)$dR['code']) ?></strong></td>
          <td><?= fEscape((string)$dR['name']) ?></td>
          <td><?= fEscape(fMoney($dR['default_price'], $dData['currency'])) ?></td>
          <td><?= fEscape((string)$dR['tax_rate']) ?>%</td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>
