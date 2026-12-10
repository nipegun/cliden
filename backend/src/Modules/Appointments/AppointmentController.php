<?php

declare(strict_types=1);

namespace CliDen\Modules\Appointments;

use CliDen\Core\{AuditLogger, ModuleManager};
use CliDen\Support\{Actor, Clock};
use PDO;

final class AppointmentController {
  public function __construct(private PDO $vDb, private ModuleManager $vModules) {}

  public function mHandle(Actor $pActor, string $pSubPath, string $pMethod, array $pQuery, array $pInput): array {
    $vBase = $pActor->mDashboardBase();
    $vIsBoard = $pSubPath === 'board/';
    try {
      $vDate = trim((string)($pQuery['date'] ?? $pInput['appointment_date'] ?? Clock::mTodayUtc()));
      if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $vDate)) {
        $vDate = Clock::mTodayUtc();
      }
      if ($pMethod === 'POST') {
        $vOp = (string)($pInput['op'] ?? 'create');
        $vNow = Clock::mNowUtc();
        if ($vOp === 'create') {
          $vStmt = $this->vDb->prepare(
            'INSERT INTO app_appointments (center_id, book_id, patient_id, professional_id, appointment_date, start_time, duration_minutes, status, reason, notes, created_utc, updated_utc) '
            . 'VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
          );
          $vStmt->execute([
            $pActor->vCenterId,
            max(1, (int)($pInput['book_id'] ?? 1)),
            !empty($pInput['patient_id']) ? (int)$pInput['patient_id'] : null,
            !empty($pInput['professional_id']) ? (int)$pInput['professional_id'] : null,
            $vDate,
            trim((string)($pInput['start_time'] ?? '09:00:00')),
            max(5, (int)($pInput['duration_minutes'] ?? 30)),
            'planned',
            trim((string)($pInput['reason'] ?? '')) ?: null,
            trim((string)($pInput['notes'] ?? '')) ?: null,
            $vNow,
            $vNow,
          ]);
          (new AuditLogger($this->vDb))->mLog($pActor, 'appointment.create', 'appointment', (string)$this->vDb->lastInsertId());
        } elseif ($vOp === 'status') {
          $vAid = (int)($pInput['appointment_id'] ?? 0);
          $vNewStatus = in_array((string)($pInput['status'] ?? ''), ['planned', 'arrived', 'in_chair', 'completed', 'no_show', 'cancelled'], true)
            ? (string)$pInput['status'] : 'planned';
          $this->vDb->prepare('UPDATE app_appointments SET status = ?, updated_utc = ? WHERE id = ?')->execute([$vNewStatus, $vNow, $vAid]);
        }
        return ['redirect' => $vBase . '/appointments/' . ($vIsBoard ? 'board/' : '') . '?date=' . rawurlencode($vDate)];
      }

      $vStmt = $this->vDb->prepare(
        'SELECT a.*, b.name AS book_name, p.record_number, TRIM(CONCAT(COALESCE(p.first_name,""), " ", COALESCE(p.last_name,""))) AS patient_name, '
        . 'pr.alias AS prof_alias '
        . 'FROM app_appointments a LEFT JOIN app_appointment_books b ON b.id = a.book_id '
        . 'LEFT JOIN app_patients p ON p.id = a.patient_id LEFT JOIN app_professionals pr ON pr.id = a.professional_id '
        . 'WHERE a.appointment_date = ? ORDER BY a.start_time ASC, a.id ASC'
      );
      $vStmt->execute([$vDate]);
      $ldBooks = $this->vDb->query('SELECT id, name FROM app_appointment_books WHERE active = 1 ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);
      $ldPatients = $this->vDb->query('SELECT id, record_number, first_name, last_name FROM app_patients WHERE active = 1 ORDER BY id DESC LIMIT 100')->fetchAll(PDO::FETCH_ASSOC);
      $ldProfs = $this->vDb->query('SELECT id, alias, first_name, last_name FROM app_professionals WHERE active = 1 ORDER BY last_name ASC')->fetchAll(PDO::FETCH_ASSOC);

      return [
        'template' => 'appointments/index',
        'title' => $vIsBoard ? 'menu_reception_board' : 'menu_daily_agenda',
        'trail' => ['menu_agenda', $vIsBoard ? 'menu_reception_board' : 'menu_daily_agenda'],
        'data' => [
          'date' => $vDate,
          'is_board' => $vIsBoard,
          'appointments' => $vStmt->fetchAll(PDO::FETCH_ASSOC),
          'books' => $ldBooks,
          'patients' => $ldPatients,
          'professionals' => $ldProfs,
        ],
      ];
    } catch (\Throwable $vError) {
      throw $vError;
    } finally {
    }
  }
}
