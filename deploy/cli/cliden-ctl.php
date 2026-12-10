#!/usr/bin/env php
<?php

declare(strict_types=1);

$vRoot = dirname(__DIR__, 2);
require_once $vRoot . '/backend/src/Support/Autoloader.php';
\CliDen\Support\Autoloader::mRegister($vRoot);

use CliDen\Core\{Migrator, ModuleManager};
use CliDen\Support\{Clock, Database};

function fCliMain(array $pArgv, string $pRoot): int {
  $vCmd = $pArgv[1] ?? 'help';
  try {
    $dConfig = Database::mLoadConfig($pRoot);
    $vDb = Database::mConnect($dConfig);

    if ($vCmd === 'migrate') {
      $aApplied = (new Migrator($vDb))->mMigrateCore($pRoot . '/backend/database/migrations');
      echo json_encode(['status' => 'ok', 'applied' => $aApplied], JSON_UNESCAPED_UNICODE) . "\n";
      return 0;
    }

    if ($vCmd === 'bootstrap-admin') {
      $vUser = (string)($pArgv[2] ?? 'admin');
      $vPass = (string)($pArgv[3] ?? '');
      if ($vPass === '') {
        fwrite(STDERR, "Password required.\n");
        return 1;
      }
      $vExists = (int)$vDb->prepare('SELECT COUNT(*) FROM app_users WHERE username = ?')->execute([$vUser]);
      $vStmt = $vDb->prepare('SELECT id FROM app_users WHERE username = ? LIMIT 1');
      $vStmt->execute([$vUser]);
      $vNow = Clock::mNowUtc();
      $vHash = password_hash($vPass, PASSWORD_DEFAULT);
      if ($vStmt->fetchColumn()) {
        $vDb->prepare('UPDATE app_users SET password_hash = ?, active = 1, updated_utc = ? WHERE username = ?')
          ->execute([$vHash, $vNow, $vUser]);
        echo json_encode(['status' => 'updated', 'username' => $vUser]) . "\n";
      } else {
        $vDb->prepare(
          'INSERT INTO app_users (username, display_name, password_hash, role, default_center_id, locale, theme, active, created_utc, updated_utc) '
          . 'VALUES (?, ?, ?, ?, 1, ?, ?, 1, ?, ?)'
        )->execute([$vUser, 'Administrator', $vHash, 'admin', 'en-US', 'light', $vNow, $vNow]);
        echo json_encode(['status' => 'created', 'username' => $vUser]) . "\n";
      }
      return 0;
    }

    $vMods = new ModuleManager($vDb, $pRoot);

    if ($vCmd === 'module:list') {
      echo json_encode($vMods->mInstalled(), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n";
      return 0;
    }

    if ($vCmd === 'module:install') {
      $vModId = (string)($pArgv[2] ?? '');
      $vSource = null;
      foreach ($pArgv as $vArg) {
        if (str_starts_with($vArg, '--source=')) {
          $vSource = substr($vArg, strlen('--source='));
        }
      }
      if ($vModId === '') {
        fwrite(STDERR, "Usage: cliden-ctl.php module:install <module-id> [--source=/path/to/cliden-modules]\n");
        return 1;
      }
      $dRes = $vMods->mInstall($vModId, $vSource, null);
      echo json_encode(['status' => 'installed'] + $dRes, JSON_UNESCAPED_UNICODE) . "\n";
      return 0;
    }

    if ($vCmd === 'module:remove') {
      $vModId = (string)($pArgv[2] ?? '');
      if ($vModId === '') {
        fwrite(STDERR, "Usage: cliden-ctl.php module:remove <module-id>\n");
        return 1;
      }
      $vMods->mRemove($vModId, null);
      echo json_encode(['status' => 'removed', 'module_id' => $vModId], JSON_UNESCAPED_UNICODE) . "\n";
      return 0;
    }

    if ($vCmd === 'setting:set') {
      $vKey = (string)($pArgv[2] ?? '');
      $vVal = (string)($pArgv[3] ?? '');
      if ($vKey === '') {
        fwrite(STDERR, "Usage: cliden-ctl.php setting:set <key> <value>\n");
        return 1;
      }
      $vNow = Clock::mNowUtc();
      $vDb->prepare(
        'INSERT INTO app_settings (setting_key, setting_value, updated_utc) VALUES (?, ?, ?) '
        . 'ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_utc = VALUES(updated_utc)'
      )->execute([$vKey, $vVal, $vNow]);
      echo json_encode(['status' => 'ok', 'key' => $vKey, 'value' => $vVal], JSON_UNESCAPED_UNICODE) . "\n";
      return 0;
    }

    if ($vCmd === 'status') {
      $vPats = (int)$vDb->query('SELECT COUNT(*) FROM app_patients WHERE active = 1')->fetchColumn();
      $vTtos = (int)$vDb->query('SELECT COUNT(*) FROM app_clinical_entries WHERE active = 1')->fetchColumn();
      $vDocs = (int)$vDb->query('SELECT COUNT(*) FROM app_documents')->fetchColumn();
      echo json_encode([
        'status' => 'ok',
        'patients' => $vPats,
        'clinical_entries' => $vTtos,
        'documents' => $vDocs,
        'modules' => array_column($vMods->mInstalled(), 'module_id'),
      ], JSON_UNESCAPED_UNICODE) . "\n";
      return 0;
    }

    echo "CliDen Control CLI\nCommands: migrate | bootstrap-admin <user> <pass> | module:list | module:install <id> [--source=dir] | module:remove <id> | setting:set <k> <v> | status\n";
    return 0;
  } catch (\Throwable $vErr) {
    fwrite(STDERR, "ERROR: " . $vErr->getMessage() . "\n");
    return 1;
  } finally {
  }
}

exit(fCliMain($argv, $vRoot));
