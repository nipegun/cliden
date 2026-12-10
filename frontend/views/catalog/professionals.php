<section class="card">
  <h1><?= fEscape($fT('menu_professionals')) ?></h1>
  <form method="post" class="form-grid" style="margin-bottom:1rem;">
    <?= fCsrfField() ?>
    <label>Code<input type="text" name="code"></label>
    <label><?= fEscape($fT('first_name')) ?> *<input type="text" name="first_name" required></label>
    <label><?= fEscape($fT('last_name')) ?> *<input type="text" name="last_name" required></label>
    <label>Alias<input type="text" name="alias"></label>
    <label>License #<input type="text" name="license_number"></label>
    <div class="actions"><button type="submit"><?= fEscape($fT('create')) ?></button></div>
  </form>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Code</th><th>Alias</th><th><?= fEscape($fT('first_name')) ?> / <?= fEscape($fT('last_name')) ?></th><th>License #</th><th><?= fEscape($fT('status')) ?></th></tr></thead>
      <tbody>
      <?php if (empty($dData['rows'])): ?>
        <tr><td colspan="5" class="muted"><?= fEscape($fT('no_records')) ?></td></tr>
      <?php else: foreach ($dData['rows'] as $dR): ?>
        <tr>
          <td><?= fEscape((string)($dR['code'] ?? '—')) ?></td>
          <td><strong><?= fEscape((string)($dR['alias'] ?? '—')) ?></strong></td>
          <td><?= fEscape(trim((string)$dR['first_name'] . ' ' . (string)$dR['last_name'])) ?></td>
          <td><?= fEscape((string)($dR['license_number'] ?? '—')) ?></td>
          <td><span class="pill"><?= fEscape($fT((int)$dR['active'] === 1 ? 'active' : 'inactive')) ?></span></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>
