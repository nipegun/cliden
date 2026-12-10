<?php
require_once dirname(__DIR__) . '/layout/helpers.php';
$fT = static fn(string $pKey): string => $vTranslator->mTranslate($pKey);
?><!doctype html>
<html lang="<?= fEscape($vTranslator->mLocale()) ?>" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= fEscape($fT('login_title')) ?> · CliDen</title>
  <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="login-body">
  <section class="login-card">
    <div class="login-brand">
      <img src="/assets/images/mark.svg" alt="CliDen">
      <h1>CliDen</h1>
    </div>
    <?php if (!empty($vError)): ?>
      <div class="notice error" role="alert"><?= fEscape($fT($vError)) ?></div>
    <?php endif; ?>
    <form method="post" action="/auth/login/" class="form-stack">
      <?= fCsrfField() ?>
      <label><?= fEscape($fT('username')) ?><input type="text" name="username" autocomplete="username" required autofocus></label>
      <label><?= fEscape($fT('password')) ?><input type="password" name="password" autocomplete="current-password" required></label>
      <button type="submit"><?= fEscape($fT('sign_in')) ?></button>
    </form>
  </section>
</body>
</html>
