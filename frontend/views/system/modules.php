<?php
$dInstalledIds = [];
foreach ($dData['installed'] as $dM) {
  $dInstalledIds[(string)$dM['module_id']] = $dM;
}
?>
<section class="card">
  <h1><?= fEscape($fT('menu_modules')) ?></h1>
  <p class="muted"><?= fEscape($fT('modules_subtitle')) ?></p>
  <?php if (!empty($_GET['notice'])): ?><div class="notice" role="status"><?= fEscape($fT((string)$_GET['notice'])) ?></div><?php endif; ?>
  <?php if (!empty($dData['error'])): ?><div class="notice error" role="alert"><?= fEscape($fT((string)$dData['error'])) ?></div><?php endif; ?>

  <h2><?= fEscape($fT('installed_modules')) ?> (<?= count($dData['installed']) ?>)</h2>
  <div class="table-wrap" style="margin-bottom:1.25rem;">
    <table>
      <thead><tr><th>ID / Name</th><th><?= fEscape($fT('module_type')) ?></th><th><?= fEscape($fT('module_version')) ?></th><th><?= fEscape($fT('status')) ?></th><th><?= fEscape($fT('actions')) ?></th></tr></thead>
      <tbody>
      <?php if (empty($dData['installed'])): ?>
        <tr><td colspan="5" class="muted"><?= fEscape($fT('no_modules_installed')) ?></td></tr>
      <?php else: foreach ($dData['installed'] as $dM):
        $dMan = json_decode((string)($dM['manifest_json'] ?? '{}'), true) ?: [];
        $vIsExp = (($dMan['stability'] ?? 'stable') === 'experimental') || ((string)$dM['module_type'] === 'experimental');
      ?>
        <tr>
          <td>
            <strong><?= fEscape((string)$dM['name']) ?></strong>
            <?php if ($vIsExp): ?><span class="pill" style="background:var(--warn-bg, #fff3cd);color:var(--warn-fg, #856404);margin-left:0.35rem;"><?= fEscape($fT('module_stability_experimental')) ?></span><?php endif; ?>
            <br><span class="muted"><?= fEscape((string)$dM['module_id']) ?></span>
          </td>
          <td><?= fEscape((string)$dM['module_type']) ?></td>
          <td><?= fEscape((string)$dM['version']) ?></td>
          <td><span class="pill"><?= fEscape($fT((int)$dM['enabled'] === 1 ? 'active' : 'inactive')) ?></span></td>
          <td class="actions">
            <form method="post" class="inline-form">
              <?= fCsrfField() ?>
              <input type="hidden" name="op" value="<?= (int)$dM['enabled'] === 1 ? 'disable' : 'enable' ?>">
              <input type="hidden" name="module_id" value="<?= fEscape((string)$dM['module_id']) ?>">
              <button type="submit" class="button-quiet"><?= fEscape($fT((int)$dM['enabled'] === 1 ? 'module_disable' : 'module_enable')) ?></button>
            </form>
            <form method="post" class="inline-form">
              <?= fCsrfField() ?>
              <input type="hidden" name="op" value="remove">
              <input type="hidden" name="module_id" value="<?= fEscape((string)$dM['module_id']) ?>">
              <button type="submit" class="button-danger"><?= fEscape($fT('module_remove')) ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>

  <h2><?= fEscape($fT('available_modules')) ?></h2>
  <?php if (!empty($dData['registry'])): ?>
    <div class="table-wrap" style="margin-bottom:1.25rem;">
      <table>
        <thead><tr><th>ID / Name</th><th><?= fEscape($fT('module_type')) ?></th><th><?= fEscape($fT('module_version')) ?></th><th><?= fEscape($fT('actions')) ?></th></tr></thead>
        <tbody>
        <?php foreach ($dData['registry'] as $dReg):
          $vIsExp = (($dReg['stability'] ?? 'stable') === 'experimental') || (($dReg['type'] ?? '') === 'experimental');
        ?>
          <tr>
            <td>
              <strong><?= fEscape((string)$dReg['name']) ?></strong>
              <?php if ($vIsExp): ?><span class="pill" style="background:var(--warn-bg, #fff3cd);color:var(--warn-fg, #856404);margin-left:0.35rem;"><?= fEscape($fT('module_stability_experimental')) ?></span><?php endif; ?>
              <br><span class="muted"><?= fEscape((string)$dReg['id']) ?> · <?= fEscape((string)($dReg['description'] ?? '')) ?></span>
              <?php if ($vIsExp): ?><br><span class="muted" style="color:var(--warn-fg, #856404);"><?= fEscape($fT('module_experimental_warning')) ?></span><?php endif; ?>
            </td>
            <td><?= fEscape((string)($dReg['type'] ?? 'feature')) ?></td>
            <td><?= fEscape((string)($dReg['version'] ?? '1.0.0')) ?></td>
            <td>
              <form method="post" class="inline-form">
                <?= fCsrfField() ?>
                <input type="hidden" name="op" value="install">
                <input type="hidden" name="module_id" value="<?= fEscape((string)$dReg['id']) ?>">
                <input type="hidden" name="local_source" value="<?= fEscape((string)$dData['local_source']) ?>">
                <button type="submit"<?= $vIsExp ? ' class="button-quiet"' : '' ?>><?= fEscape($fT('module_install')) ?></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>

  <form method="post" class="form-grid">
    <?= fCsrfField() ?>
    <input type="hidden" name="op" value="install">
    <label>Module ID (e.g. country-es-ES, country-es-AR, importer-gesden, experimental-gesden)<input type="text" name="module_id" required placeholder="country-es-ES"></label>
    <label><?= fEscape($fT('local_source_dir')) ?><input type="text" name="local_source" value="<?= fEscape((string)$dData['local_source']) ?>" placeholder="<?= fEscape((string)$dData['repo_url']) ?>"></label>
    <div class="actions"><button type="submit"><?= fEscape($fT('module_install')) ?></button></div>
  </form>
</section>
