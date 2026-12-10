<section class="card">
  <h1><?= fEscape($fT('menu_' . (string)$dData['kind'])) ?></h1>
  <form method="post" class="form-grid" style="margin-bottom:1rem;">
    <?= fCsrfField() ?>
    <?php if ($dData['kind'] === 'products'): ?>
      <label>Code<input type="text" name="code"></label>
      <label><?= fEscape($fT('concept')) ?> *<input type="text" name="name" required></label>
      <label>Stock<input type="number" step="0.01" name="stock_qty" value="0"></label>
      <label><?= fEscape($fT('amount')) ?><input type="number" step="0.01" name="unit_cost" value="0"></label>
    <?php else: ?>
      <label><?= fEscape($fT('concept')) ?> *<input type="text" name="name" required></label>
      <label><?= fEscape($fT('identity_document')) ?><input type="text" name="tax_id"></label>
      <label><?= fEscape($fT('phone')) ?><input type="text" name="phone"></label>
      <label><?= fEscape($fT('email')) ?><input type="email" name="email"></label>
    <?php endif; ?>
    <div class="actions"><button type="submit"><?= fEscape($fT('create')) ?></button></div>
  </form>
  <div class="table-wrap">
    <table>
      <thead><tr><th><?= fEscape($fT('concept')) ?></th><th><?= $dData['kind'] === 'products' ? 'Code / Stock' : fEscape($fT('identity_document')) ?></th><th><?= fEscape($fT('status')) ?></th></tr></thead>
      <tbody>
      <?php if (empty($dData['rows'])): ?>
        <tr><td colspan="3" class="muted"><?= fEscape($fT('no_records')) ?></td></tr>
      <?php else: foreach ($dData['rows'] as $dR): ?>
        <tr>
          <td><strong><?= fEscape((string)$dR['name']) ?></strong></td>
          <td><?= $dData['kind'] === 'products' ? fEscape((string)$dR['code'] . ' · ' . (string)$dR['stock_qty']) : fEscape((string)($dR['tax_id'] ?? $dR['phone'] ?? '—')) ?></td>
          <td><span class="pill"><?= fEscape($fT((int)$dR['active'] === 1 ? 'active' : 'inactive')) ?></span></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>
