<?php $vActiveTab = 'lab'; require __DIR__ . '/_bar.php'; ?>
<section class="card">
  <h1><?= fEscape($fT('menu_lab_shipments')) ?></h1>
  <form method="post" class="form-grid" style="margin-bottom:1rem;">
    <?= fCsrfField() ?>
    <label><?= fEscape($fT('menu_laboratories')) ?>
      <select name="laboratory_id">
        <option value="">—</option>
        <?php foreach ($dData['labs'] as $dLab): ?>
          <option value="<?= (int)$dLab['id'] ?>"><?= fEscape((string)$dLab['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label><?= fEscape($fT('concept')) ?> *<input type="text" name="work_description" required></label>
    <label>Serial #<input type="text" name="serial_number"></label>
    <label><?= fEscape($fT('date')) ?><input type="date" name="requested_date" value="<?= fEscape(date('Y-m-d')) ?>"></label>
    <label><?= fEscape($fT('amount')) ?><input type="number" step="0.01" name="final_amount" value="0.00"></label>
    <div class="actions"><button type="submit"><?= fEscape($fT('create')) ?></button></div>
  </form>
  <div class="table-wrap">
    <table>
      <thead><tr><th><?= fEscape($fT('date')) ?></th><th><?= fEscape($fT('menu_laboratories')) ?></th><th><?= fEscape($fT('concept')) ?></th><th>Serial #</th><th><?= fEscape($fT('amount')) ?></th><th><?= fEscape($fT('status')) ?></th></tr></thead>
      <tbody>
      <?php if (empty($dData['shipments'])): ?>
        <tr><td colspan="6" class="muted"><?= fEscape($fT('no_records')) ?></td></tr>
      <?php else: foreach ($dData['shipments'] as $dS): ?>
        <tr>
          <td><?= fEscape(fDateDisp((string)$dS['requested_date'])) ?></td>
          <td><?= fEscape((string)($dS['lab_name'] ?? '—')) ?></td>
          <td><?= fEscape((string)$dS['work_description']) ?></td>
          <td><?= fEscape((string)($dS['serial_number'] ?? '—')) ?></td>
          <td><?= fEscape(number_format((float)$dS['final_amount'], 2, '.', ',')) ?></td>
          <td><span class="pill"><?= fEscape((string)$dS['status']) ?></span></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>
