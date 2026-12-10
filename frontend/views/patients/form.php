<?php $dP = $dData['patient']; ?>
<section class="card">
  <h1><?= fEscape($fT($dData['is_new'] ? 'menu_new_patient' : 'edit_patient')) ?></h1>
  <?php if (!empty($dData['error'])): ?>
    <div class="notice error" role="alert"><?= fEscape($fT((string)$dData['error'])) ?></div>
  <?php endif; ?>
  <form method="post" class="form-grid">
    <?= fCsrfField() ?>
    <?php if ($dData['is_new']): ?>
      <label><?= fEscape($fT('record_number')) ?><input type="text" name="record_number" value="<?= fEscape((string)($dP['record_number'] ?? '')) ?>"></label>
    <?php endif; ?>
    <label><?= fEscape($fT('first_name')) ?> *<input type="text" name="first_name" required value="<?= fEscape((string)($dP['first_name'] ?? '')) ?>"></label>
    <label><?= fEscape($fT('last_name')) ?> *<input type="text" name="last_name" required value="<?= fEscape((string)($dP['last_name'] ?? '')) ?>"></label>
    <label><?= fEscape($fT('identity_document')) ?><input type="text" name="identity_document" value="<?= fEscape((string)($dP['identity_document'] ?? '')) ?>"></label>
    <label><?= fEscape($fT('birth_date')) ?><input type="date" name="birth_date" value="<?= fEscape((string)($dP['birth_date'] ?? '')) ?>"></label>
    <label><?= fEscape($fT('sex')) ?>
      <select name="sex">
        <option value="">—</option>
        <option value="F" <?= ($dP['sex'] ?? '') === 'F' ? 'selected' : '' ?>>F</option>
        <option value="M" <?= ($dP['sex'] ?? '') === 'M' ? 'selected' : '' ?>>M</option>
      </select>
    </label>
    <label><?= fEscape($fT('mobile')) ?><input type="text" name="mobile" value="<?= fEscape((string)($dP['mobile'] ?? '')) ?>"></label>
    <label><?= fEscape($fT('phone')) ?><input type="text" name="phone" value="<?= fEscape((string)($dP['phone'] ?? '')) ?>"></label>
    <label><?= fEscape($fT('email')) ?><input type="email" name="email" value="<?= fEscape((string)($dP['email'] ?? '')) ?>"></label>
    <label class="field-wide"><?= fEscape($fT('address')) ?><input type="text" name="address" value="<?= fEscape((string)($dP['address'] ?? '')) ?>"></label>
    <label><?= fEscape($fT('postal_code')) ?><input type="text" name="postal_code" value="<?= fEscape((string)($dP['postal_code'] ?? '')) ?>"></label>
    <label><?= fEscape($fT('city')) ?><input type="text" name="city" value="<?= fEscape((string)($dP['city'] ?? '')) ?>"></label>
    <label><?= fEscape($fT('province')) ?>
      <?php if (!empty($dData['provinces'])): ?>
        <select name="province">
          <option value="">—</option>
          <?php foreach ($dData['provinces'] as $dProv): ?>
            <option value="<?= fEscape((string)$dProv['label']) ?>" <?= ($dP['province'] ?? '') === $dProv['label'] ? 'selected' : '' ?>><?= fEscape((string)$dProv['label']) ?></option>
          <?php endforeach; ?>
        </select>
      <?php else: ?>
        <input type="text" name="province" value="<?= fEscape((string)($dP['province'] ?? '')) ?>">
      <?php endif; ?>
    </label>
    <label class="check-row"><input type="checkbox" name="consent_privacy" value="1" <?= !empty($dP['consent_privacy']) ? 'checked' : '' ?>> <?= fEscape($fT('consent_privacy')) ?></label>
    <label class="check-row"><input type="checkbox" name="consent_clinical_comms" value="1" <?= !empty($dP['consent_clinical_comms']) ? 'checked' : '' ?>> <?= fEscape($fT('consent_clinical_comms')) ?></label>
    <label class="check-row"><input type="checkbox" name="consent_marketing" value="1" <?= !empty($dP['consent_marketing']) ? 'checked' : '' ?>> <?= fEscape($fT('consent_marketing')) ?></label>
    <label class="field-wide"><?= fEscape($fT('notes')) ?><textarea name="notes"><?= fEscape((string)($dP['notes'] ?? '')) ?></textarea></label>
    <div class="actions field-wide">
      <button type="submit"><?= fEscape($fT('save')) ?></button>
      <a class="button button-quiet" href="<?= fEscape($vBase) ?>/patients/"><?= fEscape($fT('cancel')) ?></a>
    </div>
  </form>
</section>
