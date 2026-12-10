<div class="card">
  <span class="eyebrow"><?= fEscape($dData['clinic_name']) ?></span>
  <h1><?= fEscape($fT('dashboard_title')) ?></h1>
  <p class="muted"><?= fEscape($fT('dashboard_subtitle')) ?></p>
  <div class="actions">
    <a class="button" href="<?= fEscape($vBase) ?>/patients/"><?= fEscape($fT('menu_patient_list')) ?></a>
    <a class="button button-quiet" href="<?= fEscape($vBase) ?>/appointments/"><?= fEscape($fT('menu_daily_agenda')) ?></a>
    <?php if ($vActor->mIsAdmin()): ?>
      <a class="button button-quiet" href="<?= fEscape($vBase) ?>/system/modules/"><?= fEscape($fT('menu_modules')) ?></a>
    <?php endif; ?>
  </div>
</div>

<div class="stats-grid">
  <div class="stat-card"><span class="stat-label"><?= fEscape($fT('stat_patients')) ?></span><span class="stat-value"><?= (int)$dData['stats']['patients'] ?></span></div>
  <div class="stat-card"><span class="stat-label"><?= fEscape($fT('stat_appointments_today')) ?></span><span class="stat-value"><?= (int)$dData['stats']['appointments_today'] ?></span></div>
  <div class="stat-card"><span class="stat-label"><?= fEscape($fT('stat_treatments')) ?></span><span class="stat-value"><?= (int)$dData['stats']['treatments'] ?></span></div>
  <div class="stat-card"><span class="stat-label"><?= fEscape($fT('stat_budgets')) ?></span><span class="stat-value"><?= (int)$dData['stats']['budgets'] ?></span></div>
</div>

<div class="section-grid">
  <section class="card">
    <h2><?= fEscape($fT('upcoming_appointments')) ?></h2>
    <?php if (empty($dData['upcoming'])): ?>
      <p class="muted"><?= fEscape($fT('no_records')) ?></p>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead><tr><th><?= fEscape($fT('date')) ?></th><th><?= fEscape($fT('time')) ?></th><th><?= fEscape($fT('menu_patients')) ?></th><th><?= fEscape($fT('status')) ?></th></tr></thead>
          <tbody>
          <?php foreach ($dData['upcoming'] as $dA): ?>
            <tr>
              <td><?= fEscape(fDateDisp((string)$dA['appointment_date'])) ?></td>
              <td><?= fEscape(substr((string)$dA['start_time'], 0, 5)) ?></td>
              <td><?php if (!empty($dA['patient_id'])): ?><a href="<?= fEscape($vBase . '/patients/' . (int)$dA['patient_id'] . '/') ?>"><?= fEscape((string)$dA['patient_name']) ?></a><?php else: ?>—<?php endif; ?></td>
              <td><span class="pill"><?= fEscape($fT('status_' . (string)$dA['status'])) ?></span></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <section class="card">
    <h2><?= fEscape($fT('installed_modules')) ?></h2>
    <?php if (empty($dData['modules'])): ?>
      <p class="muted"><?= fEscape($fT('no_modules_installed')) ?></p>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead><tr><th><?= fEscape($fT('menu_modules')) ?></th><th><?= fEscape($fT('module_type')) ?></th><th><?= fEscape($fT('module_version')) ?></th><th><?= fEscape($fT('status')) ?></th></tr></thead>
          <tbody>
          <?php foreach ($dData['modules'] as $dM): ?>
            <tr>
              <td><strong><?= fEscape((string)$dM['name']) ?></strong><br><span class="muted"><?= fEscape((string)$dM['module_id']) ?></span></td>
              <td><?= fEscape((string)$dM['module_type']) ?></td>
              <td><?= fEscape((string)$dM['version']) ?></td>
              <td><span class="pill"><?= fEscape($fT((int)$dM['enabled'] === 1 ? 'active' : 'inactive')) ?></span></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
</div>
