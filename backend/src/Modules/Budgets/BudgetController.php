<?php

declare(strict_types=1);

namespace CliDen\Modules\Budgets;

use CliDen\Core\{AuditLogger, ModuleManager};
use CliDen\Modules\Patients\PatientService;
use CliDen\Support\{Actor, Clock, DomainError};
use PDO;

final class BudgetController {
  public function __construct(private PDO $vDb, private ModuleManager $vModules) {}

  public function mHandleGlobal(Actor $pActor, string $pSubPath, string $pMethod, array $pQuery, array $pInput): array {
    try {
      $vStatus = trim((string)($pQuery['status'] ?? ''));
      $vWhere = 'b.active = 1';
      $lArgs = [];
      if ($vStatus !== '') {
        $vWhere .= ' AND b.status = ?';
        $lArgs[] = $vStatus;
      }
      $vSql = 'SELECT b.*, p.record_number, TRIM(CONCAT(p.first_name, " ", p.last_name)) AS patient_name, '
        . "COALESCE((SELECT SUM(l.line_total) FROM app_budget_lines l WHERE l.budget_id = b.id AND l.line_role = 'proposal'), 0) AS proposal_total, "
        . "COALESCE((SELECT COUNT(*) FROM app_budget_lines l WHERE l.budget_id = b.id AND l.line_role = 'proposal'), 0) AS line_count "
        . 'FROM app_budgets b JOIN app_patients p ON p.id = b.patient_id WHERE ' . $vWhere . ' ORDER BY b.budget_date DESC, b.id DESC LIMIT 100';
      $vStmt = $this->vDb->prepare($vSql);
      $vStmt->execute($lArgs);
      return [
        'template' => 'budgets/index',
        'title' => 'menu_budgets',
        'trail' => ['menu_administration', 'menu_budgets'],
        'data' => [
          'budgets' => $vStmt->fetchAll(PDO::FETCH_ASSOC),
          'status' => $vStatus,
          'currency' => $this->vModules->mGetSetting('clinic.currency', 'EUR'),
        ],
      ];
    } catch (\Throwable $vError) {
      throw $vError;
    } finally {
    }
  }

  public function mHandlePatient(Actor $pActor, int $pPatientId, string $pSubPath, string $pMethod, array $pQuery, array $pInput): array {
    $vBase = $pActor->mDashboardBase();
    $vPatSvc = new PatientService($this->vDb, $this->vModules);
    $dPatient = $vPatSvc->mFind($pPatientId);
    $dBalance = $vPatSvc->mBalance($pPatientId);
    $ldAlerts = $vPatSvc->mAlerts($pPatientId);
    try {
      if ($pMethod === 'POST') {
        $vOp = (string)($pInput['op'] ?? 'create');
        $vNow = Clock::mNowUtc();
        if ($vOp === 'create') {
          $vTitle = trim((string)($pInput['title'] ?? ''));
          $vStMax = $this->vDb->prepare('SELECT COALESCE(MAX(budget_number), 0) + 1 FROM app_budgets WHERE patient_id = ?');
          $vStMax->execute([$pPatientId]);
          $vNum = (int)$vStMax->fetchColumn();
          if ($vTitle === '') {
            $vTitle = 'Budget #' . $vNum;
          }
          $vStmt = $this->vDb->prepare(
            'INSERT INTO app_budgets (patient_id, center_id, budget_number, title, status, budget_date, notes, active, created_utc, updated_utc) '
            . 'VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, ?)'
          );
          $vStmt->execute([$pPatientId, $pActor->vCenterId, $vNum, $vTitle, 'delivered', Clock::mTodayUtc(), trim((string)($pInput['notes'] ?? '')) ?: null, $vNow, $vNow]);
          $vBid = (int)$this->vDb->lastInsertId();
          $vDesc = trim((string)($pInput['line_description'] ?? ''));
          $vPrice = (float)($pInput['line_price'] ?? 0);
          if ($vDesc !== '') {
            $this->vDb->prepare(
              'INSERT INTO app_budget_lines (budget_id, line_role, description, tooth_fdi, quantity, unit_price, discount_pct, line_total, status, created_utc) '
              . 'VALUES (?, ?, ?, ?, 1, ?, 0, ?, ?, ?)'
            )->execute([$vBid, 'proposal', $vDesc, trim((string)($pInput['tooth_fdi'] ?? '')) ?: null, $vPrice, $vPrice, 'pending', $vNow]);
          }
          (new AuditLogger($this->vDb))->mLog($pActor, 'budget.create', 'budget', (string)$vBid);
        } elseif ($vOp === 'accept') {
          $vBid = (int)($pInput['budget_id'] ?? 0);
          $this->vDb->prepare('UPDATE app_budgets SET status = ?, accepted_date = ?, updated_utc = ? WHERE id = ? AND patient_id = ?')
            ->execute(['accepted', Clock::mTodayUtc(), $vNow, $vBid, $pPatientId]);
          (new AuditLogger($this->vDb))->mLog($pActor, 'budget.accept', 'budget', (string)$vBid);
        }
        return ['redirect' => $vBase . '/patients/' . $pPatientId . '/budgets/'];
      }

      $vStmt = $this->vDb->prepare(
        'SELECT b.*, '
        . "COALESCE((SELECT SUM(l.line_total) FROM app_budget_lines l WHERE l.budget_id = b.id AND l.line_role = 'proposal'), 0) AS proposal_total, "
        . "COALESCE((SELECT COUNT(*) FROM app_budget_lines l WHERE l.budget_id = b.id AND l.line_role = 'proposal'), 0) AS line_count "
        . 'FROM app_budgets b WHERE b.patient_id = ? AND b.active = 1 ORDER BY b.budget_number DESC, b.id DESC'
      );
      $vStmt->execute([$pPatientId]);
      return [
        'template' => 'budgets/patient',
        'title' => 'menu_budgets',
        'trail' => ['menu_patients', 'menu_budgets'],
        'data' => [
          'patient' => $dPatient, 'balance' => $dBalance, 'alerts' => $ldAlerts,
          'budgets' => $vStmt->fetchAll(PDO::FETCH_ASSOC),
          'currency' => $this->vModules->mGetSetting('clinic.currency', 'EUR'),
        ],
      ];
    } catch (\Throwable $vError) {
      throw $vError;
    } finally {
    }
  }
}
