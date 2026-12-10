<?php $vActiveTab = 'documents'; require __DIR__ . '/_bar.php'; ?>
<section class="card">
  <h1><?= fEscape($fT('patient_documents')) ?></h1>
  <form method="post" class="form-grid" style="margin-bottom:1rem;">
    <?= fCsrfField() ?>
    <label><?= fEscape($fT('doc_type')) ?>
      <select name="doc_kind">
        <option value="letter">Letter</option>
        <option value="consent">Consent</option>
        <option value="report">Clinical report</option>
      </select>
    </label>
    <label><?= fEscape($fT('concept')) ?><input type="text" name="title" required></label>
    <label class="field-wide"><?= fEscape($fT('notes')) ?><textarea name="body"></textarea></label>
    <div class="actions"><button type="submit"><?= fEscape($fT('save')) ?></button></div>
  </form>
  <div class="table-wrap">
    <table>
      <thead><tr><th><?= fEscape($fT('date')) ?></th><th><?= fEscape($fT('doc_type')) ?></th><th><?= fEscape($fT('concept')) ?></th><th><?= fEscape($fT('notes')) ?></th></tr></thead>
      <tbody>
      <?php if (empty($dData['documents'])): ?>
        <tr><td colspan="4" class="muted"><?= fEscape($fT('no_records')) ?></td></tr>
      <?php else: foreach ($dData['documents'] as $dD): ?>
        <tr>
          <td><?= fEscape(fDateDisp((string)$dD['created_utc'])) ?></td>
          <td><?= fEscape((string)$dD['doc_kind']) ?></td>
          <td><strong><?= fEscape((string)$dD['title']) ?></strong></td>
          <td><?= fEscape(mb_substr((string)($dD['body'] ?? ''), 0, 140)) ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>
