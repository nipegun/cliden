<section class="card">
  <h1><?= fEscape($fT('menu_audit_log')) ?></h1>
  <div class="table-wrap">
    <table>
      <thead><tr><th><?= fEscape($fT('date')) ?></th><th><?= fEscape($fT('username')) ?></th><th><?= fEscape($fT('actions')) ?></th><th>Entity</th><th>IP</th></tr></thead>
      <tbody>
      <?php if (empty($dData['rows'])): ?>
        <tr><td colspan="5" class="muted"><?= fEscape($fT('no_records')) ?></td></tr>
      <?php else: foreach ($dData['rows'] as $dR): ?>
        <tr>
          <td><?= fEscape(fDateDisp((string)$dR['created_utc'])) ?></td>
          <td><?= fEscape((string)($dR['actor_username'] ?? 'system')) ?></td>
          <td><strong><?= fEscape((string)$dR['action']) ?></strong></td>
          <td><?= fEscape(trim((string)($dR['entity_type'] ?? '') . ' ' . (string)($dR['entity_id'] ?? '')) ?: '—') ?></td>
          <td><?= fEscape((string)($dR['ip_address'] ?? '—')) ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>
