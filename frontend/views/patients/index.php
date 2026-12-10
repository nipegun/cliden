<section class="card">
  <div class="actions" style="justify-content:space-between;margin-bottom:.75rem;">
    <h1><?= fEscape($fT('menu_patient_list')) ?> (<?= (int)$dData['total'] ?>)</h1>
    <a class="button" href="<?= fEscape($vBase) ?>/patients/new/"><?= fEscape($fT('menu_new_patient')) ?></a>
  </div>
  <form method="get" class="form-grid" style="margin-bottom:1rem;">
    <label><?= fEscape($fT('search')) ?><input type="text" name="q" value="<?= fEscape((string)$dData['q']) ?>" placeholder="<?= fEscape($fT('record_number')) ?>, <?= fEscape($fT('first_name')) ?>, <?= fEscape($fT('identity_document')) ?>"></label>
    <div class="actions"><button type="submit"><?= fEscape($fT('search')) ?></button></div>
  </form>
  <?php if (empty($dData['rows'])): ?>
    <p class="muted"><?= fEscape($fT('no_records')) ?></p>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead><tr>
          <th><?= fEscape($fT('record_number')) ?></th>
          <th><?= fEscape($fT('first_name')) ?> / <?= fEscape($fT('last_name')) ?></th>
          <th><?= fEscape($fT('identity_document')) ?></th>
          <th><?= fEscape($fT('mobile')) ?></th>
          <th><?= fEscape($fT('city')) ?></th>
          <th><?= fEscape($fT('actions')) ?></th>
        </tr></thead>
        <tbody>
        <?php foreach ($dData['rows'] as $dRow): ?>
          <tr>
            <td><?= fEscape((string)$dRow['record_number']) ?></td>
            <td><a href="<?= fEscape($vBase . '/patients/' . (int)$dRow['id'] . '/') ?>"><strong><?= fEscape(trim((string)$dRow['first_name'] . ' ' . (string)$dRow['last_name'])) ?></strong></a></td>
            <td><?= fEscape((string)($dRow['identity_document'] ?? '—')) ?></td>
            <td><?= fEscape((string)($dRow['mobile'] ?: $dRow['phone'] ?: '—')) ?></td>
            <td><?= fEscape((string)($dRow['city'] ?? '—')) ?></td>
            <td><a class="button button-quiet" href="<?= fEscape($vBase . '/patients/' . (int)$dRow['id'] . '/clinical/entries/') ?>"><?= fEscape($fT('clinical_entries')) ?></a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php if ((int)$dData['pages'] > 1): ?>
      <div class="actions" style="margin-top:1rem;">
        <?php if ((int)$dData['page'] > 1): ?>
          <a class="button button-quiet" href="?<?= fEscape(http_build_query(['q' => $dData['q'], 'page' => (int)$dData['page'] - 1])) ?>">←</a>
        <?php endif; ?>
        <span class="muted"><?= (int)$dData['page'] ?> / <?= (int)$dData['pages'] ?></span>
        <?php if ((int)$dData['page'] < (int)$dData['pages']): ?>
          <a class="button button-quiet" href="?<?= fEscape(http_build_query(['q' => $dData['q'], 'page' => (int)$dData['page'] + 1])) ?>">→</a>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</section>
