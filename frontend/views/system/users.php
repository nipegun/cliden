<section class="card">
  <h1><?= fEscape($fT('menu_users')) ?></h1>
  <?php if (!empty($dData['error'])): ?><div class="notice error" role="alert"><?= fEscape($fT((string)$dData['error'])) ?></div><?php endif; ?>
  <form method="post" class="form-grid" style="margin-bottom:1rem;">
    <?= fCsrfField() ?>
    <input type="hidden" name="op" value="create">
    <label><?= fEscape($fT('username')) ?> *<input type="text" name="username" required></label>
    <label><?= fEscape($fT('display_name')) ?> *<input type="text" name="display_name" required></label>
    <label><?= fEscape($fT('password')) ?> *<input type="password" name="password" minlength="10" required></label>
    <label><?= fEscape($fT('role')) ?>
      <select name="role">
        <option value="user"><?= fEscape($fT('role_user')) ?></option>
        <option value="admin"><?= fEscape($fT('role_admin')) ?></option>
      </select>
    </label>
    <div class="actions"><button type="submit"><?= fEscape($fT('create')) ?></button></div>
  </form>
  <div class="table-wrap">
    <table>
      <thead><tr><th><?= fEscape($fT('username')) ?></th><th><?= fEscape($fT('display_name')) ?></th><th><?= fEscape($fT('role')) ?></th><th><?= fEscape($fT('language')) ?></th><th><?= fEscape($fT('status')) ?></th><th><?= fEscape($fT('actions')) ?></th></tr></thead>
      <tbody>
      <?php foreach ($dData['users'] as $dU): ?>
        <tr>
          <td><strong><?= fEscape((string)$dU['username']) ?></strong></td>
          <td><?= fEscape((string)$dU['display_name']) ?></td>
          <td><?= fEscape($fT('role_' . (string)$dU['role'])) ?></td>
          <td><?= fEscape((string)$dU['locale']) ?></td>
          <td><span class="pill"><?= fEscape($fT((int)$dU['active'] === 1 ? 'active' : 'inactive')) ?></span></td>
          <td>
            <?php if ((int)$dU['id'] !== $vActor->vId): ?>
              <form method="post" class="inline-form">
                <?= fCsrfField() ?>
                <input type="hidden" name="op" value="toggle">
                <input type="hidden" name="user_id" value="<?= (int)$dU['id'] ?>">
                <button type="submit" class="button-quiet"><?= fEscape($fT((int)$dU['active'] === 1 ? 'module_disable' : 'module_enable')) ?></button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
