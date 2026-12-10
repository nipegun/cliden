<?php
$dP = $dData['patient'];
$dBal = $dData['balance'] ?? ['global_balance' => '0.00', 'pending_debt' => '0.00'];
$ldAl = $dData['alerts'] ?? [];
$vPid = (int)$dP['id'];
$vPBase = $vBase . '/patients/' . $vPid;
$vActiveTab = $vActiveTab ?? '';
?>
<section class="card patient-bar">
  <a href="<?= fEscape($vBase) ?>/patients/">← <?= fEscape($fT('menu_patients')) ?></a>
  <span class="eyebrow"><?= fEscape($fT('record_number')) ?> <?= fEscape((string)$dP['record_number']) ?></span>
  <strong><?= fEscape(trim((string)$dP['first_name'] . ' ' . (string)$dP['last_name'])) ?></strong>
  <span class="pill"><?= fEscape($fT((int)$dP['active'] === 1 ? 'active' : 'inactive')) ?></span>
  <?php if (!empty($ldAl)): ?>
    <a class="pill pill-danger" href="<?= fEscape($vPBase) ?>/alerts/"><?= fEscape($fT('clinical_alerts')) ?> (<?= count($ldAl) ?>)</a>
  <?php endif; ?>
  <span class="muted"><?= fEscape($fT('balance_global')) ?>: <?= fEscape((string)$dBal['global_balance']) ?> · <?= fEscape($fT('balance_debt')) ?>: <?= fEscape((string)$dBal['pending_debt']) ?></span>
  <a class="button button-quiet" style="margin-inline-start:auto;" href="<?= fEscape($vPBase) ?>/edit/"><?= fEscape($fT('edit_patient')) ?></a>
</section>
<nav class="patient-tabs no-print" aria-label="Patient sections">
  <?php foreach ([
    'detail' => ['path' => $vPBase . '/', 'label' => 'patient_record'],
    'entries' => ['path' => $vPBase . '/clinical/entries/', 'label' => 'clinical_entries'],
    'odontogram' => ['path' => $vPBase . '/clinical/odontogram/', 'label' => 'clinical_odontogram'],
    'budgets' => ['path' => $vPBase . '/budgets/', 'label' => 'menu_budgets'],
    'billing' => ['path' => $vPBase . '/billing/', 'label' => 'patient_billing'],
    'recalls' => ['path' => $vPBase . '/recalls/', 'label' => 'menu_recalls'],
    'orthodontics' => ['path' => $vPBase . '/orthodontics/', 'label' => 'orthodontics'],
    'periodontal' => ['path' => $vPBase . '/clinical/periodontal/', 'label' => 'periodontal_chart'],
    'prescriptions' => ['path' => $vPBase . '/clinical/prescriptions/', 'label' => 'prescriptions'],
    'documents' => ['path' => $vPBase . '/documents/', 'label' => 'patient_documents'],
    'lab' => ['path' => $vPBase . '/lab-shipments/', 'label' => 'menu_lab_shipments'],
    'alerts' => ['path' => $vPBase . '/alerts/', 'label' => 'clinical_alerts'],
  ] as $vTabId => $dTab): ?>
    <a href="<?= fEscape($dTab['path']) ?>" <?= $vActiveTab === $vTabId ? 'aria-current="page"' : '' ?>><?= fEscape($fT($dTab['label'])) ?></a>
  <?php endforeach; ?>
</nav>
