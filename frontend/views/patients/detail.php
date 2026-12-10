<?php $vActiveTab = 'detail'; require __DIR__ . '/_bar.php'; $dP = $dData['patient']; ?>
<div class="section-grid">
  <section class="card">
    <h1><?= fEscape(trim((string)$dP['first_name'] . ' ' . (string)$dP['last_name'])) ?></h1>
    <div class="table-wrap">
      <table>
        <tbody>
          <tr><th><?= fEscape($fT('identity_document')) ?></th><td><?= fEscape((string)($dP['identity_document'] ?? '—')) ?></td></tr>
          <tr><th><?= fEscape($fT('birth_date')) ?></th><td><?= fEscape(fDateDisp((string)($dP['birth_date'] ?? ''))) ?></td></tr>
          <tr><th><?= fEscape($fT('mobile')) ?> / <?= fEscape($fT('phone')) ?></th><td><?= fEscape((string)($dP['mobile'] ?: $dP['phone'] ?: '—')) ?></td></tr>
          <tr><th><?= fEscape($fT('email')) ?></th><td><?= fEscape((string)($dP['email'] ?? '—')) ?></td></tr>
          <tr><th><?= fEscape($fT('address')) ?></th><td><?= fEscape(trim((string)($dP['address'] ?? '') . ' ' . (string)($dP['postal_code'] ?? '') . ' ' . (string)($dP['city'] ?? '') . ' ' . (string)($dP['province'] ?? '')) ?: '—') ?></td></tr>
        </tbody>
      </table>
    </div>
  </section>

  <section class="card">
    <h2><?= fEscape($fT('clinical_alerts')) ?></h2>
    <?php if (empty($dData['alerts'])): ?>
      <p class="muted"><?= fEscape($fT('no_records')) ?></p>
    <?php else: foreach ($dData['alerts'] as $dA): ?>
      <div class="notice error"><?= fEscape((string)$dA['body']) ?></div>
    <?php endforeach; endif; ?>
    <h2><?= fEscape($fT('patient_billing')) ?></h2>
    <p><?= fEscape($fT('balance_charged')) ?>: <strong><?= fEscape(fMoney($dData['balance']['charged'], $dData['currency'])) ?></strong> · <?= fEscape($fT('balance_paid')) ?>: <strong><?= fEscape(fMoney($dData['balance']['paid'], $dData['currency'])) ?></strong></p>
  </section>
</div>

<section class="card">
  <h2><?= fEscape($fT('clinical_entries')) ?></h2>
  <?php if (empty($dData['recent_entries'])): ?>
    <p class="muted"><?= fEscape($fT('no_records')) ?></p>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead><tr><th>#</th><th><?= fEscape($fT('date')) ?></th><th><?= fEscape($fT('treatment')) ?></th><th><?= fEscape($fT('tooth_fdi')) ?></th><th><?= fEscape($fT('status')) ?></th><th><?= fEscape($fT('amount')) ?></th></tr></thead>
        <tbody>
        <?php foreach ($dData['recent_entries'] as $dE): ?>
          <tr>
            <td><?= (int)$dE['entry_number'] ?></td>
            <td><?= fEscape(fDateDisp((string)($dE['clinical_date'] ?? ''))) ?></td>
            <td><?= fEscape((string)$dE['description']) ?></td>
            <td><?= fEscape((string)($dE['tooth_fdi'] ?? '—')) ?></td>
            <td><span class="pill"><?= fEscape($fT('status_' . (string)$dE['status'])) ?></span></td>
            <td><?= fEscape(fMoney($dE['amount'], $dData['currency'])) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
