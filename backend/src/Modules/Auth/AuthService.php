<?php

declare(strict_types=1);

namespace CliDen\Modules\Auth;

use CliDen\Core\AuditLogger;
use CliDen\Support\{Actor, Clock, DomainError};
use PDO;

final class AuthService {
  public function __construct(private PDO $vDb) {}

  public function mCurrentActor(): ?Actor {
    try {
      $vUid = isset($_SESSION['cliden_uid']) ? (int)$_SESSION['cliden_uid'] : 0;
      $vVer = isset($_SESSION['cliden_sver']) ? (int)$_SESSION['cliden_sver'] : 0;
      if ($vUid <= 0) {
        return null;
      }
      $vStmt = $this->vDb->prepare(
        'SELECT id, username, display_name, role, COALESCE(default_center_id, 1) AS center_id, locale, theme, active, session_version '
        . 'FROM app_users WHERE id = ? LIMIT 1'
      );
      $vStmt->execute([$vUid]);
      $dRow = $vStmt->fetch(PDO::FETCH_ASSOC);
      if (!$dRow || (int)$dRow['active'] !== 1 || (int)$dRow['session_version'] !== $vVer) {
        $this->mClearSession();
        return null;
      }
      return new Actor(
        (int)$dRow['id'],
        (string)$dRow['username'],
        (string)$dRow['display_name'],
        (string)$dRow['role'],
        (int)$dRow['center_id'],
        (string)$dRow['locale'],
        (string)$dRow['theme']
      );
    } catch (\Throwable $vError) {
      return null;
    } finally {
    }
  }

  public function mAttemptLogin(string $pUsername, string $pPassword): Actor {
    try {
      $vUser = trim($pUsername);
      if ($vUser === '' || $pPassword === '') {
        throw new DomainError('invalid_credentials', [], 401);
      }
      $vStmt = $this->vDb->prepare(
        'SELECT id, username, display_name, password_hash, role, COALESCE(default_center_id, 1) AS center_id, locale, theme, active, session_version '
        . 'FROM app_users WHERE username = ? LIMIT 1'
      );
      $vStmt->execute([$vUser]);
      $dRow = $vStmt->fetch(PDO::FETCH_ASSOC);
      if (!$dRow || (int)$dRow['active'] !== 1 || !password_verify($pPassword, (string)$dRow['password_hash'])) {
        (new AuditLogger($this->vDb))->mLog(null, 'auth.login_failed', 'user', $vUser);
        throw new DomainError('invalid_credentials', [], 401);
      }
      if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
      }
      $_SESSION['cliden_uid'] = (int)$dRow['id'];
      $_SESSION['cliden_sver'] = (int)$dRow['session_version'];
      $vUpd = $this->vDb->prepare('UPDATE app_users SET last_login_utc = ? WHERE id = ?');
      $vUpd->execute([Clock::mNowUtc(), (int)$dRow['id']]);
      $vActor = new Actor(
        (int)$dRow['id'],
        (string)$dRow['username'],
        (string)$dRow['display_name'],
        (string)$dRow['role'],
        (int)$dRow['center_id'],
        (string)$dRow['locale'],
        (string)$dRow['theme']
      );
      (new AuditLogger($this->vDb))->mLog($vActor, 'auth.login', 'user', (string)$vActor->vId);
      return $vActor;
    } catch (\Throwable $vError) {
      throw $vError;
    } finally {
    }
  }

  public function mLogout(?Actor $pActor): void {
    try {
      if ($pActor !== null) {
        (new AuditLogger($this->vDb))->mLog($pActor, 'auth.logout', 'user', (string)$pActor->vId);
      }
      $this->mClearSession();
    } catch (\Throwable $vError) {
      $this->mClearSession();
    } finally {
    }
  }

  public function mUpdatePreferences(Actor $pActor, string $pLocale, string $pTheme): void {
    try {
      $vTheme = in_array($pTheme, ['light', 'dark'], true) ? $pTheme : 'light';
      $vLocale = preg_match('/^[a-z]{2}-[A-Z]{2}$/', $pLocale) ? $pLocale : 'en-US';
      $vStmt = $this->vDb->prepare('UPDATE app_users SET locale = ?, theme = ?, updated_utc = ? WHERE id = ?');
      $vStmt->execute([$vLocale, $vTheme, Clock::mNowUtc(), $pActor->vId]);
    } catch (\Throwable $vError) {
      throw $vError;
    } finally {
    }
  }

  public function mChangePassword(Actor $pActor, string $pCurrent, string $pNew): void {
    try {
      if (strlen($pNew) < 10) {
        throw new DomainError('password_too_short', [], 422);
      }
      $vStmt = $this->vDb->prepare('SELECT password_hash FROM app_users WHERE id = ? LIMIT 1');
      $vStmt->execute([$pActor->vId]);
      $vHash = (string)$vStmt->fetchColumn();
      if (!password_verify($pCurrent, $vHash)) {
        throw new DomainError('current_password_invalid', [], 422);
      }
      $vNewHash = password_hash($pNew, PASSWORD_DEFAULT);
      $vUpd = $this->vDb->prepare('UPDATE app_users SET password_hash = ?, session_version = session_version + 1, updated_utc = ? WHERE id = ?');
      $vUpd->execute([$vNewHash, Clock::mNowUtc(), $pActor->vId]);
      $_SESSION['cliden_sver'] = ((int)($_SESSION['cliden_sver'] ?? 1)) + 1;
      (new AuditLogger($this->vDb))->mLog($pActor, 'auth.password_changed', 'user', (string)$pActor->vId);
    } catch (\Throwable $vError) {
      throw $vError;
    } finally {
    }
  }

  private function mClearSession(): void {
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
      session_regenerate_id(true);
    }
  }
}
