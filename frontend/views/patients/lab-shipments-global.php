<section class="card">
  <h1><?= fEscape($fT('menu_lab_shipments')) ?></h1>
  <div class="table-wrap">
    <table>
      <thead><tr><th><?= fEscape($fT('date')) ?></th><th><?= fEscape($fT('menu_patients')) ?></th><th><?= fEscape($fT('menu_laboratories')) ?></th><th><?= fEscape($fT('concept')) ?></th><th><?= fEscape($fT('amount')) ?></th></tr></thead>
      <tbody>
      <?php if (empty($dData['rows'])): ?>
        <tr><td colspan="5" class="muted"><?= fEscape($fT('no_records')) ?></td></tr>
      <?php else: foreach ($dData['rows'] as $dS): ?>
        <tr>
          <td><?= fEscape(fDateDisp((string)$dS['requested_date'])) ?></td>
          <td><a href="<?= fEscape($vBase . '/patients/' . (int)$dS['patient_id'] . '/lab-shipments/') ?>"><?= fEscape((string)$dS['record_number'] . ' · ' . (string)$dS['patient_name']) ?></a></td>
          <td><?= fEscape((string)($dS['lab_name'] ?? '—')) ?></td>
          <td><?= fEscape((string)$dS['work_description']) ?></td>
          <td><?= fEscape(number_format((float)$dS['final_amount'], 2, '.', ',')) ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>
