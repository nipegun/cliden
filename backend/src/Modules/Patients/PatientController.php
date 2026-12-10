<?php

declare(strict_types=1);

namespace CliDen\Modules\Patients;

use CliDen\Core\{AuditLogger, ModuleManager};
use CliDen\Support\{Actor, Clock, DomainError};
use PDO;

final class PatientController {
  private PatientService $vService;

  public function __construct(private PDO $vDb, private ModuleManager $vModules) {
    $this->vService = new PatientService($vDb, $vModules);
  }

  public function mHandle(Actor $pActor, string $pSubPath, string $pMethod, array $pQuery, array $pInput): array {
    $vBase = $pActor->mDashboardBase();
    try {
      if ($pSubPath === '' || $pSubPath === '/') {
        $vQ = (string)($pQuery['q'] ?? '');
        $vPage = max(1, (int)($pQuery['page'] ?? 1));
        $dList = $this->vService->mSearch($vQ, $vPage);
        return [
          'template' => 'patients/index',
          'title' => 'menu_patients',
          'trail' => ['menu_patients'],
          'data' => $dList + ['q' => $vQ],
        ];
      }

      if ($pSubPath === 'new/') {
        $vError = null;
        if ($pMethod === 'POST') {
          try {
            $vNewId = $this->vService->mSave(null, $pInput, $pActor);
            return ['redirect' => $vBase . '/patients/' . $vNewId . '/'];
          } catch (DomainError $vErr) {
            $vError = $vErr->vMessageKey;
          }
        }
        return [
          'template' => 'patients/form',
          'title' => 'menu_new_patient',
          'trail' => ['menu_patients', 'menu_new_patient'],
          'data' => ['patient' => $pInput, 'is_new' => true, 'error' => $vError, 'provinces' => $this->mProvinces()],
        ];
      }

      if (preg_match('#^([1-9][0-9]*)/(.*)$#', $pSubPath, $lMatch)) {
        $vId = (int)$lMatch[1];
        $vRest = $lMatch[2];
        $dPatient = $this->vService->mFind($vId);
        $dBalance = $this->vService->mBalance($vId);
        $ldAlerts = $this->vService->mAlerts($vId);

        if ($vRest === 'edit/') {
          $vError = null;
          if ($pMethod === 'POST') {
            try {
              $this->vService->mSave($vId, $pInput, $pActor);
              return ['redirect' => $vBase . '/patients/' . $vId . '/'];
            } catch (DomainError $vErr) {
              $vError = $vErr->vMessageKey;
            }
          }
          return [
            'template' => 'patients/form',
            'title' => 'edit_patient',
            'trail' => ['menu_patients', 'edit_patient'],
            'data' => ['patient' => $pMethod === 'POST' ? array_merge($dPatient, $pInput) : $dPatient, 'is_new' => false, 'error' => $vError, 'provinces' => $this->mProvinces()],
          ];
        }

        if ($vRest === 'alerts/') {
          if ($pMethod === 'POST') {
            $vOp = (string)($pInput['op'] ?? 'add');
            if ($vOp === 'add') {
              $vBody = trim((string)($pInput['body'] ?? ''));
              if ($vBody !== '') {
                $vNow = Clock::mNowUtc();
                $vStmt = $this->vDb->prepare('INSERT INTO app_patient_alerts (patient_id, center_id, severity, body, active, created_utc, updated_utc) VALUES (?, ?, ?, ?, 1, ?, ?)');
                $vStmt->execute([$vId, $pActor->vCenterId, (string)($pInput['severity'] ?? 'important'), $vBody, $vNow, $vNow]);
              }
            } elseif ($vOp === 'deactivate') {
              $vStmt = $this->vDb->prepare('UPDATE app_patient_alerts SET active = 0, updated_utc = ? WHERE id = ? AND patient_id = ?');
              $vStmt->execute([Clock::mNowUtc(), (int)($pInput['alert_id'] ?? 0), $vId]);
            }
            return ['redirect' => $vBase . '/patients/' . $vId . '/alerts/'];
          }
          return [
            'template' => 'patients/alerts',
            'title' => 'clinical_alerts',
            'trail' => ['menu_patients', 'clinical_alerts'],
            'data' => ['patient' => $dPatient, 'balance' => $dBalance, 'alerts' => $ldAlerts],
          ];
        }

        if ($vRest === 'recalls/') {
          if ($pMethod === 'POST') {
            $vOp = (string)($pInput['op'] ?? 'add');
            $vNow = Clock::mNowUtc();
            if ($vOp === 'add') {
              $vType = trim((string)($pInput['recall_type'] ?? 'Check-up'));
              $vDate = trim((string)($pInput['scheduled_date'] ?? Clock::mTodayUtc()));
              $vStmt = $this->vDb->prepare(
                'INSERT INTO app_recalls (patient_id, center_id, recall_type, scheduled_date, channel_phone, channel_sms, channel_email, channel_letter, status, comment, created_utc, updated_utc) '
                . 'VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
              );
              $vStmt->execute([
                $vId, $pActor->vCenterId, $vType, $vDate,
                !empty($pInput['channel_phone']) ? 1 : 0, !empty($pInput['channel_sms']) ? 1 : 0,
                !empty($pInput['channel_email']) ? 1 : 0, !empty($pInput['channel_letter']) ? 1 : 0,
                'pending', trim((string)($pInput['comment'] ?? '')) ?: null, $vNow, $vNow,
              ]);
            } elseif ($vOp === 'complete') {
              $vStmt = $this->vDb->prepare('UPDATE app_recalls SET status = ?, completed_utc = ?, updated_utc = ? WHERE id = ? AND patient_id = ?');
              $vStmt->execute(['completed', $vNow, $vNow, (int)($pInput['recall_id'] ?? 0), $vId]);
            }
            return ['redirect' => $vBase . '/patients/' . $vId . '/recalls/'];
          }
          $vStmt = $this->vDb->prepare('SELECT * FROM app_recalls WHERE patient_id = ? ORDER BY status ASC, scheduled_date DESC');
          $vStmt->execute([$vId]);
          return [
            'template' => 'patients/recalls',
            'title' => 'menu_recalls',
            'trail' => ['menu_patients', 'menu_recalls'],
            'data' => ['patient' => $dPatient, 'balance' => $dBalance, 'alerts' => $ldAlerts, 'recalls' => $vStmt->fetchAll(PDO::FETCH_ASSOC)],
          ];
        }

        if ($vRest === 'orthodontics/') {
          if ($pMethod === 'POST') {
            $vNow = Clock::mNowUtc();
            $vStmt = $this->vDb->prepare(
              'INSERT INTO app_orthodontics (patient_id, start_date, end_date, retention_start_date, retention_end_date, appliance, diagnosis, treatment_plan, observations, updated_utc) '
              . 'VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE start_date = VALUES(start_date), end_date = VALUES(end_date), '
              . 'retention_start_date = VALUES(retention_start_date), retention_end_date = VALUES(retention_end_date), appliance = VALUES(appliance), '
              . 'diagnosis = VALUES(diagnosis), treatment_plan = VALUES(treatment_plan), observations = VALUES(observations), updated_utc = VALUES(updated_utc)'
            );
            $vStmt->execute([
              $vId,
              trim((string)($pInput['start_date'] ?? '')) ?: null,
              trim((string)($pInput['end_date'] ?? '')) ?: null,
              trim((string)($pInput['retention_start_date'] ?? '')) ?: null,
              trim((string)($pInput['retention_end_date'] ?? '')) ?: null,
              trim((string)($pInput['appliance'] ?? '')) ?: null,
              trim((string)($pInput['diagnosis'] ?? '')) ?: null,
              trim((string)($pInput['treatment_plan'] ?? '')) ?: null,
              trim((string)($pInput['observations'] ?? '')) ?: null,
              $vNow,
            ]);
            return ['redirect' => $vBase . '/patients/' . $vId . '/orthodontics/'];
          }
          $vStmt = $this->vDb->prepare('SELECT * FROM app_orthodontics WHERE patient_id = ? LIMIT 1');
          $vStmt->execute([$vId]);
          return [
            'template' => 'patients/orthodontics',
            'title' => 'orthodontics',
            'trail' => ['menu_patients', 'orthodontics'],
            'data' => ['patient' => $dPatient, 'balance' => $dBalance, 'alerts' => $ldAlerts, 'ortho' => $vStmt->fetch(PDO::FETCH_ASSOC) ?: []],
          ];
        }

        if ($vRest === 'documents/') {
          if ($pMethod === 'POST') {
            $vTitle = trim((string)($pInput['title'] ?? ''));
            $vBody = trim((string)($pInput['body'] ?? ''));
            if ($vTitle !== '') {
              $vStmt = $this->vDb->prepare(
                'INSERT INTO app_patient_documents (patient_id, center_id, doc_kind, title, body, created_by, active, created_utc) VALUES (?, ?, ?, ?, ?, ?, 1, ?)'
              );
              $vStmt->execute([$vId, $pActor->vCenterId, (string)($pInput['doc_kind'] ?? 'letter'), $vTitle, $vBody, $pActor->vUsername, Clock::mNowUtc()]);
            }
            return ['redirect' => $vBase . '/patients/' . $vId . '/documents/'];
          }
          $vStmt = $this->vDb->prepare('SELECT * FROM app_patient_documents WHERE patient_id = ? AND active = 1 ORDER BY id DESC');
          $vStmt->execute([$vId]);
          return [
            'template' => 'patients/documents',
            'title' => 'patient_documents',
            'trail' => ['menu_patients', 'patient_documents'],
            'data' => ['patient' => $dPatient, 'balance' => $dBalance, 'alerts' => $ldAlerts, 'documents' => $vStmt->fetchAll(PDO::FETCH_ASSOC)],
          ];
        }

        if ($vRest === 'lab-shipments/') {
          if ($pMethod === 'POST') {
            $vWork = trim((string)($pInput['work_description'] ?? ''));
            if ($vWork !== '') {
              $vNow = Clock::mNowUtc();
              $vStmt = $this->vDb->prepare(
                'INSERT INTO app_lab_shipments (patient_id, center_id, laboratory_id, work_description, serial_number, requested_date, planned_amount, final_amount, status, notes, created_utc, updated_utc) '
                . 'VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
              );
              $vStmt->execute([
                $vId, $pActor->vCenterId, !empty($pInput['laboratory_id']) ? (int)$pInput['laboratory_id'] : null,
                $vWork, trim((string)($pInput['serial_number'] ?? '')) ?: null,
                trim((string)($pInput['requested_date'] ?? Clock::mTodayUtc())),
                (float)($pInput['planned_amount'] ?? 0), (float)($pInput['final_amount'] ?? 0),
                'requested', trim((string)($pInput['notes'] ?? '')) ?: null, $vNow, $vNow,
              ]);
            }
            return ['redirect' => $vBase . '/patients/' . $vId . '/lab-shipments/'];
          }
          $vStmt = $this->vDb->prepare(
            'SELECT s.*, l.name AS lab_name FROM app_lab_shipments s LEFT JOIN app_laboratories l ON l.id = s.laboratory_id WHERE s.patient_id = ? ORDER BY s.requested_date DESC, s.id DESC'
          );
          $vStmt->execute([$vId]);
          $ldLabs = $this->vDb->query('SELECT id, name FROM app_laboratories WHERE active = 1 ORDER BY name ASC')->fetchAll(PDO::FETCH_ASSOC);
          return [
            'template' => 'patients/lab-shipments',
            'title' => 'menu_lab_shipments',
            'trail' => ['menu_patients', 'menu_lab_shipments'],
            'data' => ['patient' => $dPatient, 'balance' => $dBalance, 'alerts' => $ldAlerts, 'shipments' => $vStmt->fetchAll(PDO::FETCH_ASSOC), 'labs' => $ldLabs],
          ];
        }

        if ($vRest === '' || $vRest === '/') {
          $vStmtT = $this->vDb->prepare('SELECT * FROM app_clinical_entries WHERE patient_id = ? AND active = 1 ORDER BY clinical_date DESC, id DESC LIMIT 10');
          $vStmtT->execute([$vId]);
          $vStmtB = $this->vDb->prepare('SELECT * FROM app_budgets WHERE patient_id = ? AND active = 1 ORDER BY budget_date DESC, id DESC LIMIT 5');
          $vStmtB->execute([$vId]);
          return [
            'template' => 'patients/detail',
            'title' => 'patient_record',
            'trail' => ['menu_patients', 'patient_record'],
            'data' => [
              'patient' => $dPatient,
              'balance' => $dBalance,
              'alerts' => $ldAlerts,
              'recent_entries' => $vStmtT->fetchAll(PDO::FETCH_ASSOC),
              'recent_budgets' => $vStmtB->fetchAll(PDO::FETCH_ASSOC),
              'currency' => $this->vModules->mGetSetting('clinic.currency', 'EUR'),
            ],
          ];
        }
      }
      throw new DomainError('not_found', [], 404);
    } catch (\Throwable $vError) {
      throw $vError;
    } finally {
    }
  }

  private function mProvinces(): array {
    try {
      return $this->vDb->query("SELECT code, label FROM app_reference_items WHERE category = 'province' AND active = 1 ORDER BY label ASC")->fetchAll(PDO::FETCH_ASSOC);
    } catch (\Throwable $vError) {
      return [];
    } finally {
    }
  }
}
