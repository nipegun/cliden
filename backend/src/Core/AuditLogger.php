<?php

declare(strict_types=1);

namespace CliDen\Core;

use CliDen\Support\{Actor, Autoloader, Clock, DomainError};
use PDO;

final class AuditLogger {
  public function __construct(private PDO $vDb) {}

  public function mLog(?Actor $pActor, string $pAction, ?string $pEntityType = null, ?string $pEntityId = null, array $pDetails = []): void {
    try {
      $vStmt = $this->vDb->prepare(
        'INSERT INTO app_audit_log (actor_user_id, actor_username, action, entity_type, entity_id, details_json, ip_address, created_utc) '
        . 'VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
      );
      $vStmt->execute([
        $pActor?->vId,
        $pActor?->vUsername ?? 'system',
        $pAction,
        $pEntityType,
        $pEntityId,
        $pDetails ? json_encode($pDetails, JSON_UNESCAPED_UNICODE) : null,
        (string)($_SERVER['REMOTE_ADDR'] ?? 'cli'),
        Clock::mNowUtc(),
      ]);
    } catch (\Throwable $vError) {
      // Audit logging should never crash a read or fallback error response.
    } finally {
    }
  }
}
