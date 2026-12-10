<?php $vActiveTab = 'billing'; require dirname(__DIR__) . '/patients/_bar.php'; ?>
<div class="section-grid">
  <section class="card">
    <h1><?= fEscape($fT('record_payment')) ?></h1>
    <form method="post" class="form-grid">
      <?= fCsrfField() ?>
      <input type="hidden" name="op" value="payment">
      <label><?= fEscape($fT('date')) ?><input type="date" name="payment_date" value="<?= fEscape(date('Y-m-d')) ?>" required></label>
      <label><?= fEscape($fT('payment_method')) ?>
        <select name="payment_method_id">
          <?php foreach ($dData['methods'] as $dM): ?>
            <option value="<?= (int)$dM['id'] ?>"><?= fEscape((string)$dM['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label><?= fEscape($fT('amount')) ?> *<input type="number" step="0.01" min="0.01" name="amount" required></label>
      <label><?= fEscape($fT('notes')) ?><input type="text" name="notes"></label>
      <div class="actions field-wide"><button type="submit"><?= fEscape($fT('save')) ?></button></div>
    </form>
  </section>

  <section class="card">
    <h2><?= fEscape($fT('issue_document')) ?></h2>
    <form method="post" class="form-grid">
      <?= fCsrfField() ?>
      <input type="hidden" name="op" value="issue_document">
      <label><?= fEscape($fT('doc_type')) ?>
        <select name="doc_type">
          <option value="invoice"><?= fEscape($fT('doc_invoice')) ?></option>
          <option value="receipt"><?= fEscape($fT('doc_receipt')) ?></option>
          <option value="credit_note"><?= fEscape($fT('doc_credit_note')) ?></option>
        </select>
      </label>
      <label><?= fEscape($fT('series')) ?><input type="text" name="series" value="F" maxlength="8"></label>
      <label><?= fEscape($fT('amount')) ?> *<input type="number" step="0.01" min="0.01" name="amount" required></label>
      <label><?= fEscape($fT('concept')) ?><input type="text" name="concept" value="Dental services"></label>
      <div class="actions field-wide"><button type="submit"><?= fEscape($fT('create')) ?></button></div>
    </form>
  </section>
</div>

<section class="card">
  <h2><?= fEscape($fT('menu_documents')) ?> (<?= count($dData['documents']) ?>)</h2>
  <div class="table-wrap">
    <table>
      <thead><tr><th><?= fEscape($fT('doc_type')) ?></th><th><?= fEscape($fT('series')) ?> / #</th><th><?= fEscape($fT('date')) ?></th><th><?= fEscape($fT('amount')) ?></th></tr></thead>
      <tbody>
      <?php if (empty($dData['documents'])): ?>
        <tr><td colspan="4" class="muted"><?= fEscape($fT('no_records')) ?></td></tr>
      <?php else: foreach ($dData['documents'] as $dD): ?>
        <tr>
          <td><?= fEscape($fT('doc_' . (string)$dD['doc_type'])) ?></td>
          <td>(<?= fEscape((string)$dD['series']) ?>)<?= (int)$dD['doc_number'] ?>/<?= (int)$dD['doc_year'] ?></td>
          <td><?= fEscape(fDateDisp((string)$dD['issue_date'])) ?></td>
          <td><?= fEscape(fMoney($dD['total_amount'], $dData['currency'])) ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>
