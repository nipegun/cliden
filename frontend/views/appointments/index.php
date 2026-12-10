<section class="card">
  <div class="actions" style="justify-content:space-between;margin-bottom:.75rem;">
    <h1><?= fEscape($fT($dData['is_board'] ? 'menu_reception_board' : 'menu_daily_agenda')) ?></h1>
    <div class="actions no-print">
      <a class="button button-quiet" href="<?= fEscape($vBase) ?>/appointments/?date=<?= fEscape((string)$dData['date']) ?>"><?= fEscape($fT('menu_daily_agenda')) ?></a>
      <a class="button button-quiet" href="<?= fEscape($vBase) ?>/appointments/board/?date=<?= fEscape((string)$dData['date']) ?>"><?= fEscape($fT('menu_reception_board')) ?></a>
    </div>
  </div>
  <form method="get" class="form-grid" style="margin-bottom:1rem;">
    <label><?= fEscape($fT('date')) ?><input type="date" name="date" value="<?= fEscape((string)$dData['date']) ?>"></label>
    <div class="actions"><button type="submit"><?= fEscape($fT('filter')) ?></button></div>
  </form>

  <details class="no-print" style="margin-bottom:1rem;">
    <summary class="button button-quiet" style="display:inline-flex;"><?= fEscape($fT('create')) ?></summary>
    <form method="post" class="form-grid" style="margin-top:.85rem;">
      <?= fCsrfField() ?>
      <input type="hidden" name="op" value="create">
      <input type="hidden" name="appointment_date" value="<?= fEscape((string)$dData['date']) ?>">
      <label><?= fEscape($fT('time')) ?><input type="time" name="start_time" value="09:00" required></label>
      <label>Min<input type="number" name="duration_minutes" value="30" min="5"></label>
      <label><?= fEscape($fT('menu_patients')) ?>
        <select name="patient_id">
          <option value="">—</option>
          <?php foreach ($dData['patients'] as $dPt): ?>
            <option value="<?= (int)$dPt['id'] ?>"><?= fEscape((string)$dPt['record_number'] . ' · ' . (string)$dPt['first_name'] . ' ' . (string)$dPt['last_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label><?= fEscape($fT('professional')) ?>
        <select name="professional_id">
          <option value="">—</option>
          <?php foreach ($dData['professionals'] as $dPr): ?>
            <option value="<?= (int)$dPr['id'] ?>"><?= fEscape((string)($dPr['alias'] ?: ($dPr['first_name'] . ' ' . $dPr['last_name']))) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label><?= fEscape($fT('concept')) ?><input type="text" name="reason"></label>
      <div class="actions"><button type="submit"><?= fEscape($fT('save')) ?></button></div>
    </form>
  </details>

  <div class="table-wrap">
    <table>
      <thead><tr><th><?= fEscape($fT('time')) ?></th><th><?= fEscape($fT('menu_patients')) ?></th><th><?= fEscape($fT('professional')) ?></th><th><?= fEscape($fT('concept')) ?></th><th><?= fEscape($fT('status')) ?></th><th class="no-print"><?= fEscape($fT('actions')) ?></th></tr></thead>
      <tbody>
      <?php if (empty($dData['appointments'])): ?>
        <tr><td colspan="6" class="muted"><?= fEscape($fT('no_records')) ?></td></tr>
      <?php else: foreach ($dData['appointments'] as $dA): ?>
        <tr>
          <td><strong><?= fEscape(substr((string)$dA['start_time'], 0, 5)) ?></strong> (<?= (int)$dA['duration_minutes'] ?>m)</td>
          <td><?php if (!empty($dA['patient_id'])): ?><a href="<?= fEscape($vBase . '/patients/' . (int)$dA['patient_id'] . '/') ?>"><?= fEscape((string)$dA['record_number'] . ' · ' . (string)$dA['patient_name']) ?></a><?php else: ?>—<?php endif; ?></td>
          <td><?= fEscape((string)($dA['prof_alias'] ?? $dA['book_name'] ?? '—')) ?></td>
          <td><?= fEscape((string)($dA['reason'] ?? '—')) ?></td>
          <td><span class="pill"><?= fEscape($fT('status_' . (string)$dA['status'])) ?></span></td>
          <td class="no-print">
            <form method="post" class="inline-form">
              <?= fCsrfField() ?>
              <input type="hidden" name="op" value="status">
              <input type="hidden" name="appointment_id" value="<?= (int)$dA['id'] ?>">
              <input type="hidden" name="appointment_date" value="<?= fEscape((string)$dData['date']) ?>">
              <select name="status" style="width:auto;padding:.3rem .5rem;">
                <?php foreach (['planned','arrived','in_chair','completed','no_show','cancelled'] as $vSt): ?>
                  <option value="<?= fEscape($vSt) ?>" <?= $dA['status'] === $vSt ? 'selected' : '' ?>><?= fEscape($fT('status_' . $vSt)) ?></option>
                <?php endforeach; ?>
              </select>
              <button type="submit" class="button-quiet" style="padding:.3rem .6rem;"><?= fEscape($fT('save')) ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>
