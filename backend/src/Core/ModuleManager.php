<?php

declare(strict_types=1);

namespace CliDen\Core;

use CliDen\Support\{Actor, Autoloader, Clock, DomainError};
use PDO;

final class ModuleManager {
  public const cDefaultRegistryUrl = 'https://raw.githubusercontent.com/nipegun/cliden-modules/main/registry.json';
  public const cDefaultRepoBaseUrl = 'https://github.com/nipegun/cliden-modules';

  /** @var array<string, ModuleInterface> */
  private array $dLoaded = [];
  /** @var array<string, array> */
  private array $dManifests = [];

  public function __construct(private PDO $vDb, private string $vRoot) {}

  public function mModulesDir(): string {
    return rtrim($this->vRoot, '/') . '/modules';
  }

  public function mBootEnabledModules(): void {
    try {
      $ldRows = $this->mInstalled();
      foreach ($ldRows as $dRow) {
        if ((int)$dRow['enabled'] !== 1) {
          continue;
        }
        $vId = (string)$dRow['module_id'];
        $vDir = $this->mModulesDir() . '/' . $vId;
        $vManifestFile = $vDir . '/module.json';
        if (!is_file($vManifestFile)) {
          continue;
        }
        $dManifest = json_decode((string)file_get_contents($vManifestFile), true);
        if (!is_array($dManifest)) {
          continue;
        }
        $this->dManifests[$vId] = $dManifest;
        $vNs = (string)($dManifest['namespace'] ?? '');
        $vEntry = (string)($dManifest['entry_class'] ?? '');
        if ($vNs !== '' && is_dir($vDir . '/src')) {
          Autoloader::mAddNamespace($vNs, $vDir . '/src');
        }
        if ($vEntry !== '' && class_exists($vEntry)) {
          $vInstance = new $vEntry();
          if ($vInstance instanceof ModuleInterface) {
            $this->dLoaded[$vId] = $vInstance;
          }
        }
      }
    } catch (\Throwable $vError) {
      // Keep core operational even if a module fails to boot.
    } finally {
    }
  }

  /** @return array<int, array<string, mixed>> */
  public function mInstalled(): array {
    try {
      return $this->vDb->query(
        'SELECT module_id, module_type, name, version, country_code, source_url, manifest_json, enabled, installed_utc, updated_utc '
        . 'FROM app_modules ORDER BY module_type ASC, module_id ASC'
      )->fetchAll(PDO::FETCH_ASSOC);
    } catch (\Throwable $vError) {
      return [];
    } finally {
    }
  }

  /** @return array<int, array<string, mixed>> */
  public function mCollectMenuItems(): array {
    $ldItems = [];
    foreach ($this->dLoaded as $vId => $vMod) {
      foreach ($vMod->mMenuItems() as $dItem) {
        $dItem['module_id'] = $vId;
        $ldItems[] = $dItem;
      }
    }
    return $ldItems;
  }

  public function mDispatchRoute(
    Actor $pActor,
    string $pModuleId,
    string $pSubPath,
    string $pMethod,
    array $pQuery,
    array $pInput,
    array $pFiles,
    string $pBase
  ): ?array {
    if (!isset($this->dLoaded[$pModuleId])) {
      return null;
    }
    $vDir = $this->mModulesDir() . '/' . $pModuleId;
    return $this->dLoaded[$pModuleId]->mHandleRoute(
      $this->vDb,
      $pActor,
      $pSubPath,
      $pMethod,
      $pQuery,
      $pInput,
      $pFiles,
      $pBase,
      $vDir
    );
  }

  public function mValidateTaxId(string $pValue): bool {
    $vClean = trim($pValue);
    if ($vClean === '') {
      return true;
    }
    foreach ($this->dLoaded as $vMod) {
      $vRes = $vMod->mValidateTaxId($vClean);
      if ($vRes !== null) {
        return $vRes;
      }
    }
    return true;
  }

  public function mFetchRegistry(?string $pLocalSource = null): array {
    try {
      if ($pLocalSource !== null && $pLocalSource !== '' && is_file(rtrim($pLocalSource, '/') . '/registry.json')) {
        $dReg = json_decode((string)file_get_contents(rtrim($pLocalSource, '/') . '/registry.json'), true);
        if (is_array($dReg) && isset($dReg['modules']) && is_array($dReg['modules'])) {
          return $dReg['modules'];
        }
      }
      $vUrl = $this->mGetSetting('modules.registry_url', self::cDefaultRegistryUrl);
      $vRaw = $this->mHttpGet($vUrl);
      if ($vRaw !== null) {
        $dReg = json_decode($vRaw, true);
        if (is_array($dReg) && isset($dReg['modules']) && is_array($dReg['modules'])) {
          return $dReg['modules'];
        }
      }
      return [];
    } catch (\Throwable $vError) {
      return [];
    } finally {
    }
  }

  public function mInstall(string $pModuleId, ?string $pLocalSource = null, ?Actor $pActor = null): array {
    if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9-]{1,62}$/', $pModuleId)) {
      throw new DomainError('invalid_module_id', ['module_id' => $pModuleId], 422);
    }
    $vTempDir = null;
    try {
      $vSrcDir = null;
      $vSourceUrl = '';
      if ($pLocalSource !== null && $pLocalSource !== '') {
        $vCandidate = rtrim($pLocalSource, '/') . '/' . $pModuleId;
        if (!is_dir($vCandidate) || !is_file($vCandidate . '/module.json')) {
          throw new DomainError('module_not_found_in_source', ['module_id' => $pModuleId], 404);
        }
        $vSrcDir = $vCandidate;
        $vSourceUrl = 'local://' . $vCandidate;
      } else {
        $vRepoBase = rtrim($this->mGetSetting('modules.repo_base_url', self::cDefaultRepoBaseUrl), '/');
        if (!preg_match('#^https://#i', $vRepoBase)) {
          throw new DomainError('module_download_failed', ['url' => $vRepoBase], 422);
        }
        $vGitUrl = str_ends_with($vRepoBase, '.git') ? $vRepoBase : ($vRepoBase . '.git');
        $vBranch = $this->mGetSetting('modules.repo_branch', 'main');
        if (!preg_match('/^[A-Za-z0-9._\/-]{1,64}$/', $vBranch)) {
          $vBranch = 'main';
        }

        $vTempDir = sys_get_temp_dir() . '/cliden-mod-' . bin2hex(random_bytes(6));
        mkdir($vTempDir, 0700, true);
        $vRepoDir = $vTempDir . '/repo';
        $this->mGitSparseCheckoutModule($vGitUrl, $vBranch, $pModuleId, $vTempDir, $vRepoDir);

        $vCandidate = $vRepoDir . '/' . $pModuleId;
        if (!is_dir($vCandidate) || !is_file($vCandidate . '/module.json')) {
          throw new DomainError('module_not_found_in_repo', ['module_id' => $pModuleId], 404);
        }
        $vSrcDir = $vCandidate;
        $vSourceUrl = $vRepoBase . '/' . $pModuleId;
      }

      $dManifest = json_decode((string)file_get_contents($vSrcDir . '/module.json'), true);
      if (!is_array($dManifest) || ($dManifest['id'] ?? '') !== $pModuleId) {
        throw new DomainError('invalid_module_manifest', ['module_id' => $pModuleId], 422);
      }

      $vDestDir = $this->mModulesDir() . '/' . $pModuleId;
      if (!is_dir($this->mModulesDir())) {
        mkdir($this->mModulesDir(), 0750, true);
      }
      if (is_dir($vDestDir)) {
        $this->mRemoveTree($vDestDir);
      }
      $this->mCopyTree($vSrcDir, $vDestDir);

      $vNow = Clock::mNowUtc();
      $vStmt = $this->vDb->prepare(
        'INSERT INTO app_modules (module_id, module_type, name, version, country_code, source_url, manifest_json, enabled, installed_utc, updated_utc) '
        . 'VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, ?) '
        . 'ON DUPLICATE KEY UPDATE module_type = VALUES(module_type), name = VALUES(name), version = VALUES(version), '
        . 'country_code = VALUES(country_code), source_url = VALUES(source_url), manifest_json = VALUES(manifest_json), enabled = 1, updated_utc = VALUES(updated_utc)'
      );
      $vStmt->execute([
        $pModuleId,
        (string)($dManifest['type'] ?? 'feature'),
        (string)($dManifest['name'] ?? $pModuleId),
        (string)($dManifest['version'] ?? '1.0.0'),
        isset($dManifest['country_code']) ? (string)$dManifest['country_code'] : null,
        $vSourceUrl,
        json_encode($dManifest, JSON_UNESCAPED_UNICODE),
        $vNow,
        $vNow,
      ]);

      $vMigrator = new Migrator($this->vDb);
      $aApplied = $vMigrator->mMigrateModule($pModuleId, $vDestDir . '/migrations');

      if (!empty($dManifest['settings_defaults']) && is_array($dManifest['settings_defaults'])) {
        $vSetStmt = $this->vDb->prepare(
          'INSERT INTO app_settings (setting_key, setting_value, module_id, updated_utc) VALUES (?, ?, ?, ?) '
          . 'ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), module_id = VALUES(module_id), updated_utc = VALUES(updated_utc)'
        );
        foreach ($dManifest['settings_defaults'] as $vKey => $vVal) {
          $vSetStmt->execute([(string)$vKey, (string)$vVal, $pModuleId, $vNow]);
        }
      }

      if (($dManifest['type'] ?? '') === 'country' && !empty($dManifest['default_locale'])) {
        $vLoc = (string)$dManifest['default_locale'];
        $vStmtUpd = $this->vDb->prepare("UPDATE app_users SET locale = ? WHERE locale = 'en-US'");
        $vStmtUpd->execute([$vLoc]);
      }

      (new AuditLogger($this->vDb))->mLog($pActor, 'module.install', 'module', $pModuleId, [
        'version' => $dManifest['version'] ?? '1.0.0',
        'stability' => $dManifest['stability'] ?? 'stable',
        'migrations_applied' => $aApplied,
      ]);

      return [
        'module_id' => $pModuleId,
        'name' => (string)($dManifest['name'] ?? $pModuleId),
        'version' => (string)($dManifest['version'] ?? '1.0.0'),
        'stability' => (string)($dManifest['stability'] ?? 'stable'),
        'migrations_applied' => $aApplied,
      ];
    } catch (\Throwable $vError) {
      throw $vError;
    } finally {
      if ($vTempDir !== null && is_dir($vTempDir)) {
        $this->mRemoveTree($vTempDir);
      }
    }
  }

  public function mSetEnabled(string $pModuleId, bool $pEnabled, ?Actor $pActor = null): void {
    try {
      $vStmt = $this->vDb->prepare('UPDATE app_modules SET enabled = ?, updated_utc = ? WHERE module_id = ?');
      $vStmt->execute([$pEnabled ? 1 : 0, Clock::mNowUtc(), $pModuleId]);
      (new AuditLogger($this->vDb))->mLog($pActor, $pEnabled ? 'module.enable' : 'module.disable', 'module', $pModuleId);
    } catch (\Throwable $vError) {
      throw $vError;
    } finally {
    }
  }

  public function mRemove(string $pModuleId, ?Actor $pActor = null): void {
    if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9-]{1,62}$/', $pModuleId)) {
      throw new DomainError('invalid_module_id', ['module_id' => $pModuleId], 422);
    }
    try {
      $vStmt = $this->vDb->prepare('DELETE FROM app_modules WHERE module_id = ?');
      $vStmt->execute([$pModuleId]);
      $vDir = $this->mModulesDir() . '/' . $pModuleId;
      if (is_dir($vDir)) {
        $this->mRemoveTree($vDir);
      }
      (new AuditLogger($this->vDb))->mLog($pActor, 'module.remove', 'module', $pModuleId);
    } catch (\Throwable $vError) {
      throw $vError;
    } finally {
    }
  }

  public function mGetSetting(string $pKey, string $pDefault = ''): string {
    try {
      $vStmt = $this->vDb->prepare('SELECT setting_value FROM app_settings WHERE setting_key = ? LIMIT 1');
      $vStmt->execute([$pKey]);
      $vVal = $vStmt->fetchColumn();
      return $vVal === false ? $pDefault : (string)$vVal;
    } catch (\Throwable $vError) {
      return $pDefault;
    } finally {
    }
  }

  private function mGitSparseCheckoutModule(string $pGitUrl, string $pBranch, string $pModuleId, string $pHomeDir, string $pRepoDir): void {
    $vEnv = 'GIT_TERMINAL_PROMPT=0 HOME=' . escapeshellarg($pHomeDir) . ' ';
    $lOut = [];
    $vCode = 0;

    // Primary: partial blobless shallow clone + sparse checkout of only the requested module directory.
    $vCmdPrimary = $vEnv . 'git clone --depth=1 --filter=blob:none --sparse --single-branch --branch '
      . escapeshellarg($pBranch) . ' ' . escapeshellarg($pGitUrl) . ' ' . escapeshellarg($pRepoDir) . ' 2>&1';
    exec($vCmdPrimary, $lOut, $vCode);

    if ($vCode !== 0) {
      // Fallback for git remotes without partial-clone filter support (still shallow + sparse, zero archives).
      if (is_dir($pRepoDir)) {
        $this->mRemoveTree($pRepoDir);
      }
      $lOut = [];
      $vCmdFallback = $vEnv . 'git clone --depth=1 --no-checkout --single-branch --branch '
        . escapeshellarg($pBranch) . ' ' . escapeshellarg($pGitUrl) . ' ' . escapeshellarg($pRepoDir) . ' 2>&1';
      exec($vCmdFallback, $lOut, $vCode);
      if ($vCode !== 0) {
        throw new DomainError('module_download_failed', ['url' => $pGitUrl], 502);
      }
      $lInitOut = [];
      $vInitCode = 0;
      exec($vEnv . 'git -C ' . escapeshellarg($pRepoDir) . ' sparse-checkout init --cone 2>&1', $lInitOut, $vInitCode);
      if ($vInitCode !== 0) {
        throw new DomainError('module_download_failed', ['url' => $pGitUrl], 502);
      }
    }

    $lSparseOut = [];
    $vSparseCode = 0;
    exec(
      $vEnv . 'git -C ' . escapeshellarg($pRepoDir) . ' sparse-checkout set ' . escapeshellarg($pModuleId) . ' 2>&1',
      $lSparseOut,
      $vSparseCode
    );
    if ($vSparseCode !== 0) {
      throw new DomainError('module_download_failed', ['url' => $pGitUrl], 502);
    }

    if (!is_file($pRepoDir . '/' . $pModuleId . '/module.json')) {
      $lCoOut = [];
      $vCoCode = 0;
      exec($vEnv . 'git -C ' . escapeshellarg($pRepoDir) . ' checkout --quiet 2>&1', $lCoOut, $vCoCode);
    }
  }

  private function mHttpGet(string $pUrl): ?string {
    try {
      if (!preg_match('#^https://#i', $pUrl)) {
        return null;
      }
      if (function_exists('curl_init')) {
        $vCh = curl_init($pUrl);
        if ($vCh !== false) {
          curl_setopt_array($vCh, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => 'CliDen-ModuleManager/1.0',
          ]);
          $vBody = curl_exec($vCh);
          $vHttpCode = (int)curl_getinfo($vCh, CURLINFO_HTTP_CODE);
          curl_close($vCh);
          if (is_string($vBody) && $vHttpCode >= 200 && $vHttpCode < 300) {
            return $vBody;
          }
          return null;
        }
      }
      $vCtx = stream_context_create([
        'http' => [
          'method' => 'GET',
          'timeout' => 20,
          'header' => "User-Agent: CliDen-ModuleManager/1.0\r\n",
          'follow_location' => 1,
        ],
        'ssl' => [
          'verify_peer' => true,
          'verify_peer_name' => true,
        ],
      ]);
      $vData = @file_get_contents($pUrl, false, $vCtx);
      return $vData === false ? null : $vData;
    } catch (\Throwable $vError) {
      return null;
    } finally {
    }
  }

  private function mCopyTree(string $pSource, string $pDest): void {
    if (!is_dir($pDest)) {
      mkdir($pDest, 0750, true);
    }
    foreach (scandir($pSource) ?: [] as $vItem) {
      if ($vItem === '.' || $vItem === '..') {
        continue;
      }
      $vFrom = $pSource . '/' . $vItem;
      $vTo = $pDest . '/' . $vItem;
      if (is_dir($vFrom)) {
        $this->mCopyTree($vFrom, $vTo);
      } else {
        copy($vFrom, $vTo);
      }
    }
  }

  private function mRemoveTree(string $pDir): void {
    if (!is_dir($pDir)) {
      return;
    }
    foreach (scandir($pDir) ?: [] as $vItem) {
      if ($vItem === '.' || $vItem === '..') {
        continue;
      }
      $vPath = $pDir . '/' . $vItem;
      if (is_dir($vPath)) {
        $this->mRemoveTree($vPath);
      } else {
        @unlink($vPath);
      }
    }
    @rmdir($pDir);
  }
}
