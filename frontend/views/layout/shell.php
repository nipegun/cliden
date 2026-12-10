<?php
require_once __DIR__ . '/helpers.php';
$fT = static fn(string $pKey, array $pArgs = []): string => $vTranslator->mTranslate($pKey, $pArgs);
?><!doctype html>
<html lang="<?= fEscape($vTranslator->mLocale()) ?>" data-theme="<?= fEscape($vActor->vTheme) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= fEscape($vTitle) ?> · CliDen</title>
  <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
<div class="app-shell">
  <input type="checkbox" id="cliden-nav-toggle" class="mobile-nav-toggle">
  <div class="mobile-bar">
    <a class="brand-link" style="padding:0;border:0;" href="<?= fEscape($vBase) ?>/">
      <img src="/assets/images/mark.svg" alt="CliDen" style="width:32px;height:32px;">
      <span class="brand-name" style="font-size:1rem;">CliDen</span>
    </a>
    <label for="cliden-nav-toggle" class="button button-quiet" style="flex-direction:row;margin:0;cursor:pointer;"><?= fEscape($fT('menu_toggle')) ?></label>
  </div>
  <aside class="sidebar">
    <a class="brand-link" href="<?= fEscape($vBase) ?>/">
      <img src="/assets/images/mark.svg" alt="CliDen">
      <div>
        <span class="brand-name">CliDen</span>
        <span class="brand-ver">v<?= fEscape($vVersion) ?></span>
      </div>
    </a>
    <nav class="nav-sections" aria-label="Main navigation">
      <?php foreach ($lMenu as $dSection):
        $vIsOpen = false;
        foreach ($dSection['items'] as $dItem) {
          if ($vCurrentPath === $dItem['path'] || ($dItem['path'] !== $vBase . '/' && str_starts_with($vCurrentPath, $dItem['path']))) {
            $vIsOpen = true;
            break;
          }
        }
      ?>
      <details class="nav-group" <?= $vIsOpen ? 'open' : '' ?>>
        <summary><?= fEscape($fT($dSection['label'])) ?></summary>
        <div class="nav-links">
          <?php foreach ($dSection['items'] as $dItem):
            $vCur = ($vCurrentPath === $dItem['path']);
          ?>
            <a href="<?= fEscape($dItem['path']) ?>" <?= $vCur ? 'aria-current="page"' : '' ?>><?= fEscape($fT($dItem['label'])) ?></a>
          <?php endforeach; ?>
        </div>
      </details>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar-footer">
      <form method="post" action="/auth/logout/">
        <?= fCsrfField() ?>
        <button type="submit" class="button-quiet" style="width:100%;"><?= fEscape($fT('sign_out')) ?></button>
      </form>
    </div>
  </aside>
  <div class="main-column">
    <header class="topbar">
      <div class="topbar-trail">
        <?php foreach ($lTrail as $vIdx => $vKey): ?>
          <?php if ($vIdx > 0): ?><span>/</span><?php endif; ?>
          <span class="<?= $vIdx === count($lTrail) - 1 ? 'trail-current' : '' ?>"><?= fEscape($fT((string)$vKey)) ?></span>
        <?php endforeach; ?>
      </div>
      <div class="topbar-user"><?= fEscape($vActor->vDisplayName) ?></div>
    </header>
    <main class="content">
      <?php require $vTemplateFile; ?>
    </main>
    <footer class="page-footer">
      CliDen v<?= fEscape($vVersion) ?> · <?= fEscape($fT('app_tagline')) ?>
    </footer>
  </div>
</div>
</body>
</html>
