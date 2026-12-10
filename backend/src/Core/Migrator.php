<?php

declare(strict_types=1);

namespace CliDen\Core;

use CliDen\Support\Clock;
use PDO;

final class Migrator {
  public function __construct(private PDO $vDb) {}

  public function mMigrateCore(string $pMigrationsDir): array {
    $aApplied = [];
    try {
      $this->vDb->exec(
        'CREATE TABLE IF NOT EXISTS app_schema_versions ('
        . 'version VARCHAR(64) NOT NULL PRIMARY KEY,'
        . 'checksum VARCHAR(64) NOT NULL,'
        . 'applied_utc CHAR(23) NOT NULL'
        . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
      );
      $lFiles = glob(rtrim($pMigrationsDir, '/') . '/*.sql') ?: [];
      sort($lFiles);
      $vExisting = $this->vDb->query('SELECT version, checksum FROM app_schema_versions')->fetchAll(PDO::FETCH_KEY_PAIR);
      foreach ($lFiles as $vFile) {
        $vVersion = basename($vFile);
        $vSql = (string)file_get_contents($vFile);
        $vHash = hash('sha256', $vSql);
        if (isset($vExisting[$vVersion])) {
          continue;
        }
        $this->mExecuteSqlBatch($vSql);
        $vStmt = $this->vDb->prepare('INSERT INTO app_schema_versions (version, checksum, applied_utc) VALUES (?, ?, ?)');
        $vStmt->execute([$vVersion, $vHash, Clock::mNowUtc()]);
        $aApplied[] = $vVersion;
      }
      return $aApplied;
    } catch (\Throwable $vError) {
      throw $vError;
    } finally {
    }
  }

  public function mMigrateModule(string $pModuleId, string $pMigrationsDir): array {
    $aApplied = [];
    try {
      if (!is_dir($pMigrationsDir)) {
        return $aApplied;
      }
      $lFiles = glob(rtrim($pMigrationsDir, '/') . '/*.sql') ?: [];
      sort($lFiles);
      $vStmtSel = $this->vDb->prepare('SELECT version, checksum FROM app_module_migrations WHERE module_id = ?');
      $vStmtSel->execute([$pModuleId]);
      $dExisting = $vStmtSel->fetchAll(PDO::FETCH_KEY_PAIR);
      foreach ($lFiles as $vFile) {
        $vVersion = basename($vFile);
        $vSql = (string)file_get_contents($vFile);
        $vHash = hash('sha256', $vSql);
        if (isset($dExisting[$vVersion])) {
          continue;
        }
        $this->mExecuteSqlBatch($vSql);
        $vStmtIns = $this->vDb->prepare(
          'INSERT INTO app_module_migrations (module_id, version, checksum, applied_utc) VALUES (?, ?, ?, ?)'
        );
        $vStmtIns->execute([$pModuleId, $vVersion, $vHash, Clock::mNowUtc()]);
        $aApplied[] = $vVersion;
      }
      return $aApplied;
    } catch (\Throwable $vError) {
      throw $vError;
    } finally {
    }
  }

  private function mExecuteSqlBatch(string $pSql): void {
    $lStatements = $this->mSplitStatements($pSql);
    try {
      foreach ($lStatements as $vStmtSql) {
        if ($vStmtSql !== '') {
          $this->vDb->exec($vStmtSql);
        }
      }
    } catch (\Throwable $vError) {
      throw $vError;
    } finally {
    }
  }

  private function mSplitStatements(string $pSql): array {
    $lOut = [];
    $vBuf = '';
    $vInSingle = false;
    $vInDouble = false;
    $lLines = preg_split('/\R/', $pSql) ?: [];
    foreach ($lLines as $vLine) {
      $vTrim = ltrim($vLine);
      if (!$vInSingle && !$vInDouble && (str_starts_with($vTrim, '--') || $vTrim === '')) {
        continue;
      }
      $vLen = strlen($vLine);
      for ($vIdx = 0; $vIdx < $vLen; $vIdx++) {
        $vCh = $vLine[$vIdx];
        $vPrev = $vIdx > 0 ? $vLine[$vIdx - 1] : '';
        if ($vCh === "'" && !$vInDouble && $vPrev !== '\\') {
          $vInSingle = !$vInSingle;
        } elseif ($vCh === '"' && !$vInSingle && $vPrev !== '\\') {
          $vInDouble = !$vInDouble;
        }
        if ($vCh === ';' && !$vInSingle && !$vInDouble) {
          $vClean = trim($vBuf);
          if ($vClean !== '') {
            $lOut[] = $vClean;
          }
          $vBuf = '';
        } else {
          $vBuf .= $vCh;
        }
      }
      $vBuf .= "\n";
    }
    $vTail = trim($vBuf);
    if ($vTail !== '') {
      $lOut[] = $vTail;
    }
    return $lOut;
  }
}
