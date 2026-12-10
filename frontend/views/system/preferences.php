<section class="card">
  <h1><?= fEscape($fT('menu_preferences')) ?></h1>
  <form method="post" class="form-stack preferences-form">
    <?= fCsrfField() ?>
    <label><?= fEscape($fT('language')) ?>
      <select name="locale">
        <?php foreach ($dData['locales'] as $vLoc): ?>
          <option value="<?= fEscape($vLoc) ?>" <?= $dData['current_locale'] === $vLoc ? 'selected' : '' ?>><?= fEscape($vLoc) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label><?= fEscape($fT('theme')) ?>
      <select name="theme">
        <option value="light" <?= $dData['current_theme'] === 'light' ? 'selected' : '' ?>><?= fEscape($fT('theme_light')) ?></option>
        <option value="dark" <?= $dData['current_theme'] === 'dark' ? 'selected' : '' ?>><?= fEscape($fT('theme_dark')) ?></option>
      </select>
    </label>
    <div><button type="submit"><?= fEscape($fT('save')) ?></button></div>
  </form>
</section>
