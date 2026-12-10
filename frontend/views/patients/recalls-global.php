<section class="card">
  <h1><?= fEscape($fT('menu_recalls')) ?></h1>
  <div class="table-wrap">
    <table>
      <thead><tr><th><?= fEscape($fT('date')) ?></th><th><?= fEscape($fT('menu_patients')) ?></th><th><?= fEscape($fT('concept')) ?></th><th><?= fEscape($fT('status')) ?></th></tr></thead>
      <tbody>
      <?php if (empty($dData['rows'])): ?>
        <tr><td colspan="4" class="muted"><?= fEscape($fT('no_records')) ?></td></tr>
      <?php else: foreach ($dData['rows'] as $dR): ?>
        <tr>
          <td><?= fEscape(fDateDisp((string)$dR['scheduled_date'])) ?></td>
          <td><a href="<?= fEscape($vBase . '/patients/' . (int)$dR['patient_id'] . '/recalls/') ?>"><?= fEscape((string)$dR['record_number'] . ' · ' . (string)$dR['patient_name']) ?></a></td>
          <td><?= fEscape((string)$dR['recall_type']) ?></td>
          <td><span class="pill"><?= fEscape($fT('status_' . (string)$dR['status'])) ?></span></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>
