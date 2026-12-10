<?php

declare(strict_types=1);

namespace CliDen\Modules\System;

use CliDen\Core\{AuditLogger, ModuleManager};
use CliDen\Modules\Auth\AuthService;
use CliDen\Support\{Actor, Clock, DomainError, Translator, Version};
use PDO;

final class SystemController {
  public function __construct(
    private PDO $vDb,
    private ModuleManager $vModules,
    private Translator $vTranslator
  ) {}

  public function mAccount(Actor $pActor, string $pMethod, array $pInput): array {
    $vNotice = null;
    $vError = null;
    try {
      if ($pMethod === 'POST') {
        try {
          (new AuthService($this->vDb))->mChangePassword(
            $pActor,
            (string)($pInput['current_password'] ?? ''),
            (string)($pInput['new_password'] ?? '')
          );
          $vNotice = 'password_saved';
        } catch (DomainError $vErr) {
          $vError = $vErr->vMessageKey;
        }
      }
      return [
        'template' => 'system/account',
        'title' => 'menu_account',
        'trail' => ['menu_system', 'menu_account'],
        'data' => ['notice' => $vNotice, 'error' => $vError],
      ];
    } catch (\Throwable $vError) {
      throw $vError;
    } finally {
    }
  }

  public function mPreferences(Actor $pActor, string $pMethod, array $pInput): array {
    $vBase = $pActor->mDashboardBase();
    try {
      if ($pMethod === 'POST') {
        (new AuthService($this->vDb))->mUpdatePreferences(
          $pActor,
          (string)($pInput['locale'] ?? $pActor->vLocale),
          (string)($pInput['theme'] ?? $pActor->vTheme)
        );
        $vReturn = (string)($pInput['return'] ?? ($vBase . '/preferences/'));
        if (!str_starts_with($vReturn, '/')) {
          $vReturn = $vBase . '/preferences/';
        }
        return ['redirect' => $vReturn];
      }
      return [
        'template' => 'system/preferences',
        'title' => 'menu_preferences',
        'trail' => ['menu_system', 'menu_preferences'],
        'data' => [
          'locales' => $this->vTranslator->mAvailableLocales(),
          'current_locale' => $pActor->vLocale,
          'current_theme' => $pActor->vTheme,
        ],
      ];
    } catch (\Throwable $vError) {
      throw $vError;
    } finally {
    }
  }

  public function mUsers(Actor $pActor, string $pMethod, array $pInput): array {
    if (!$pActor->mIsAdmin()) {
      throw new DomainError('forbidden', [], 403);
    }
    $vBase = $pActor->mDashboardBase();
    $vError = null;
    try {
      if ($pMethod === 'POST') {
        $vOp = (string)($pInput['op'] ?? 'create');
        $vNow = Clock::mNowUtc();
        if ($vOp === 'create') {
          $vUser = trim((string)($pInput['username'] ?? ''));
          $vName = trim((string)($pInput['display_name'] ?? ''));
          $vPass = (string)($pInput['password'] ?? '');
          $vRole = ($pInput['role'] ?? 'user') === 'admin' ? 'admin' : 'user';
          if ($vUser === '' || $vName === '' || strlen($vPass) < 10) {
            $vError = 'user_invalid_input';
          } else {
            $vDefLoc = $this->vModules->mGetSetting('clinic.default_locale', 'en-US');
            $this->vDb->prepare(
              'INSERT INTO app_users (username, display_name, password_hash, role, default_center_id, locale, theme, active, created_utc, updated_utc) '
              . 'VALUES (?, ?, ?, ?, 1, ?, ?, 1, ?, ?)'
            )->execute([$vUser, $vName, password_hash($vPass, PASSWORD_DEFAULT), $vRole, $vDefLoc, 'light', $vNow, $vNow]);
            (new AuditLogger($this->vDb))->mLog($pActor, 'user.create', 'user', $vUser);
            return ['redirect' => $vBase . '/users/'];
          }
        } elseif ($vOp === 'toggle') {
          $vTargetId = (int)($pInput['user_id'] ?? 0);
          if ($vTargetId > 0 && $vTargetId !== $pActor->vId) {
            $this->vDb->prepare('UPDATE app_users SET active = IF(active = 1, 0, 1), session_version = session_version + 1, updated_utc = ? WHERE id = ?')
              ->execute([$vNow, $vTargetId]);
          }
          return ['redirect' => $vBase . '/users/'];
        }
      }
      $ldUsers = $this->vDb->query('SELECT id, username, display_name, role, locale, active, last_login_utc, created_utc FROM app_users ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);
      return [
        'template' => 'system/users',
        'title' => 'menu_users',
        'trail' => ['menu_system', 'menu_users'],
        'data' => ['users' => $ldUsers, 'error' => $vError],
      ];
    } catch (\Throwable $vError) {
      throw $vError;
    } finally {
    }
  }

  public function mSettings(Actor $pActor, string $pMethod, array $pInput): array {
    if (!$pActor->mIsAdmin()) {
      throw new DomainError('forbidden', [], 403);
    }
    $vBase = $pActor->mDashboardBase();
    try {
      if ($pMethod === 'POST') {
        $vNow = Clock::mNowUtc();
        $lAllowed = ['clinic.name', 'clinic.currency', 'clinic.timezone', 'clinic.default_locale', 'modules.registry_url', 'modules.repo_base_url', 'modules.local_source'];
        $vStmt = $this->vDb->prepare(
          'INSERT INTO app_settings (setting_key, setting_value, updated_utc) VALUES (?, ?, ?) '
          . 'ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_utc = VALUES(updated_utc)'
        );
        foreach ($lAllowed as $vKey) {
          $vFormKey = str_replace('.', '_', $vKey);
          if (array_key_exists($vFormKey, $pInput)) {
            $vStmt->execute([$vKey, trim((string)$pInput[$vFormKey]), $vNow]);
          }
        }
        (new AuditLogger($this->vDb))->mLog($pActor, 'settings.update', 'settings', 'core');
        return ['redirect' => $vBase . '/system/settings/?saved=1'];
      }
      $ldRows = $this->vDb->query('SELECT setting_key, setting_value, module_id, updated_utc FROM app_settings ORDER BY setting_key ASC')->fetchAll(PDO::FETCH_ASSOC);
      $dMap = [];
      foreach ($ldRows as $dR) {
        $dMap[(string)$dR['setting_key']] = (string)$dR['setting_value'];
      }
      return [
        'template' => 'system/settings',
        'title' => 'menu_clinic_settings',
        'trail' => ['menu_system', 'menu_clinic_settings'],
        'data' => ['settings' => $dMap, 'rows' => $ldRows],
      ];
    } catch (\Throwable $vError) {
      throw $vError;
    } finally {
    }
  }

  public function mModules(Actor $pActor, string $pMethod, array $pInput): array {
    if (!$pActor->mIsAdmin()) {
      throw new DomainError('forbidden', [], 403);
    }
    $vBase = $pActor->mDashboardBase();
    $vNotice = null;
    $vError = null;
    $vLocalSource = $this->vModules->mGetSetting('modules.local_source', '');
    try {
      if ($pMethod === 'POST') {
        $vOp = (string)($pInput['op'] ?? '');
        $vModId = trim((string)($pInput['module_id'] ?? ''));
        $vSrcOverride = trim((string)($pInput['local_source'] ?? $vLocalSource));
        try {
          if ($vOp === 'install' && $vModId !== '') {
            $this->vModules->mInstall($vModId, $vSrcOverride !== '' ? $vSrcOverride : null, $pActor);
            return ['redirect' => $vBase . '/system/modules/?notice=module_installed'];
          } elseif ($vOp === 'enable' && $vModId !== '') {
            $this->vModules->mSetEnabled($vModId, true, $pActor);
            return ['redirect' => $vBase . '/system/modules/?notice=module_updated'];
          } elseif ($vOp === 'disable' && $vModId !== '') {
            $this->vModules->mSetEnabled($vModId, false, $pActor);
            return ['redirect' => $vBase . '/system/modules/?notice=module_updated'];
          } elseif ($vOp === 'remove' && $vModId !== '') {
            $this->vModules->mRemove($vModId, $pActor);
            return ['redirect' => $vBase . '/system/modules/?notice=module_removed'];
          }
        } catch (DomainError $vErr) {
          $vError = $vErr->vMessageKey;
        }
      }
      $ldInstalled = $this->vModules->mInstalled();
      $ldRegistry = $this->vModules->mFetchRegistry($vLocalSource !== '' ? $vLocalSource : null);
      return [
        'template' => 'system/modules',
        'title' => 'menu_modules',
        'trail' => ['menu_system', 'menu_modules'],
        'data' => [
          'installed' => $ldInstalled,
          'registry' => $ldRegistry,
          'local_source' => $vLocalSource,
          'repo_url' => $this->vModules->mGetSetting('modules.repo_base_url', 'https://github.com/nipegun/cliden-modules'),
          'notice' => $vNotice,
          'error' => $vError,
        ],
      ];
    } catch (\Throwable $vError) {
      throw $vError;
    } finally {
    }
  }

  public function mAuditLog(Actor $pActor): array {
    if (!$pActor->mIsAdmin()) {
      throw new DomainError('forbidden', [], 403);
    }
    try {
      $ldRows = $this->vDb->query('SELECT * FROM app_audit_log ORDER BY id DESC LIMIT 150')->fetchAll(PDO::FETCH_ASSOC);
      return [
        'template' => 'system/audit',
        'title' => 'menu_audit_log',
        'trail' => ['menu_system', 'menu_audit_log'],
        'data' => ['rows' => $ldRows],
      ];
    } catch (\Throwable $vError) {
      throw $vError;
    } finally {
    }
  }

  public function mAbout(Actor $pActor): array {
    try {
      $vDbVersion = (string)$this->vDb->query('SELECT VERSION()')->fetchColumn();
      $vMigrations = (int)$this->vDb->query('SELECT COUNT(*) FROM app_schema_versions')->fetchColumn();
      return [
        'template' => 'system/about',
        'title' => 'menu_about',
        'trail' => ['menu_help', 'menu_about'],
        'data' => [
          'version' => Version::cVersion,
          'php' => PHP_VERSION,
          'mariadb' => $vDbVersion,
          'migrations' => $vMigrations,
          'modules' => $this->vModules->mInstalled(),
        ],
      ];
    } catch (\Throwable $vError) {
      throw $vError;
    } finally {
    }
  }
}
