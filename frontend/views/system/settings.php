<?php $dS = $dData['settings']; ?>
<section class="card">
  <h1><?= fEscape($fT('menu_clinic_settings')) ?></h1>
  <?php if (!empty($_GET['saved'])): ?><div class="notice" role="status"><?= fEscape($fT('settings_saved')) ?></div><?php endif; ?>
  <form method="post" class="form-grid">
    <?= fCsrfField() ?>
    <label><?= fEscape($fT('clinic_name')) ?><input type="text" name="clinic_name" value="<?= fEscape((string)($dS['clinic.name'] ?? '')) ?>"></label>
    <label><?= fEscape($fT('currency')) ?><input type="text" name="clinic_currency" value="<?= fEscape((string)($dS['clinic.currency'] ?? 'EUR')) ?>"></label>
    <label><?= fEscape($fT('timezone')) ?><input type="text" name="clinic_timezone" value="<?= fEscape((string)($dS['clinic.timezone'] ?? 'UTC')) ?>"></label>
    <label><?= fEscape($fT('default_locale')) ?><input type="text" name="clinic_default_locale" value="<?= fEscape((string)($dS['clinic.default_locale'] ?? 'en-US')) ?>"></label>
    <label class="field-wide">Modules registry URL<input type="text" name="modules_registry_url" value="<?= fEscape((string)($dS['modules.registry_url'] ?? '')) ?>"></label>
    <label class="field-wide"><?= fEscape($fT('local_source_dir')) ?><input type="text" name="modules_local_source" value="<?= fEscape((string)($dS['modules.local_source'] ?? '')) ?>"></label>
    <div class="actions field-wide"><button type="submit"><?= fEscape($fT('save')) ?></button></div>
  </form>
</section>
