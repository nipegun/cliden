<section class="card">
  <h1><?= fEscape($fT('menu_documents')) ?></h1>
  <form method="get" class="form-grid" style="margin-bottom:1rem;">
    <label><?= fEscape($fT('doc_type')) ?>
      <select name="doc_type">
        <option value=""><?= fEscape($fT('all')) ?></option>
        <option value="invoice" <?= $dData['doc_type'] === 'invoice' ? 'selected' : '' ?>><?= fEscape($fT('doc_invoice')) ?></option>
        <option value="receipt" <?= $dData['doc_type'] === 'receipt' ? 'selected' : '' ?>><?= fEscape($fT('doc_receipt')) ?></option>
        <option value="credit_note" <?= $dData['doc_type'] === 'credit_note' ? 'selected' : '' ?>><?= fEscape($fT('doc_credit_note')) ?></option>
      </select>
    </label>
    <div class="actions"><button type="submit"><?= fEscape($fT('filter')) ?></button></div>
  </form>
  <div class="table-wrap">
    <table>
      <thead><tr><th><?= fEscape($fT('doc_type')) ?></th><th><?= fEscape($fT('series')) ?> / #</th><th><?= fEscape($fT('date')) ?></th><th><?= fEscape($fT('menu_patients')) ?></th><th><?= fEscape($fT('identity_document')) ?></th><th><?= fEscape($fT('amount')) ?></th></tr></thead>
      <tbody>
      <?php if (empty($dData['documents'])): ?>
        <tr><td colspan="6" class="muted"><?= fEscape($fT('no_records')) ?></td></tr>
      <?php else: foreach ($dData['documents'] as $dD): ?>
        <tr>
          <td><span class="pill"><?= fEscape($fT('doc_' . (string)$dD['doc_type'])) ?></span></td>
          <td><strong>(<?= fEscape((string)$dD['series']) ?>)<?= (int)$dD['doc_number'] ?>/<?= (int)$dD['doc_year'] ?></strong></td>
          <td><?= fEscape(fDateDisp((string)$dD['issue_date'])) ?></td>
          <td><?= fEscape((string)$dD['recipient_name']) ?></td>
          <td><?= fEscape((string)($dD['recipient_tax_id'] ?? '—')) ?></td>
          <td><?= fEscape(fMoney($dD['total_amount'], $dData['currency'])) ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>
