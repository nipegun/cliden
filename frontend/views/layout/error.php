<?php
require_once __DIR__ . '/helpers.php';
$fT = static fn(string $pKey): string => $vTranslator->mTranslate($pKey);
?><!doctype html>
<html lang="<?= fEscape($vTranslator->mLocale()) ?>" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>CliDen · <?= (int)$vStatus ?></title>
  <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="login-body">
  <section class="login-card">
    <span class="eyebrow">CliDen · HTTP <?= (int)$vStatus ?></span>
    <h1><?= fEscape($fT($vErrorKey)) ?></h1>
    <a class="button" href="<?= fEscape($vHome) ?>"><?= fEscape($fT('back_home')) ?></a>
  </section>
</body>
</html>
