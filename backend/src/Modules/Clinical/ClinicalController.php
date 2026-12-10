<?php

declare(strict_types=1);

namespace CliDen\Modules\Clinical;

use CliDen\Core\{AuditLogger, ModuleManager};
use CliDen\Modules\Patients\PatientService;
use CliDen\Support\{Actor, Clock, DomainError};
use PDO;

final class ClinicalController {
  private PatientService $vPatients;

  public function __construct(private PDO $vDb, private ModuleManager $vModules) {
    $this->vPatients = new PatientService($vDb, $vModules);
  }

  public function mHandle(Actor $pActor, int $pPatientId, string $pSubPath, string $pMethod, array $pQuery, array $pInput): array {
    $vBase = $pActor->mDashboardBase();
    $dPatient = $this->vPatients->mFind($pPatientId);
    $dBalance = $this->vPatients->mBalance($pPatientId);
    $ldAlerts = $this->vPatients->mAlerts($pPatientId);
    try {
      if ($pSubPath === 'entries/' || $pSubPath === '') {
        if ($pMethod === 'POST') {
          $vOp = (string)($pInput['op'] ?? 'add');
          $vNow = Clock::mNowUtc();
          if ($vOp === 'add') {
            $vDesc = trim((string)($pInput['description'] ?? ''));
            $vTreatId = (int)($pInput['treatment_id'] ?? 0);
            $vCode = trim((string)($pInput['treatment_code'] ?? ''));
            $vAmount = (float)($pInput['amount'] ?? 0);
            if ($vTreatId > 0) {
              $vStT = $this->vDb->prepare('SELECT code, name, default_price FROM app_treatments WHERE id = ? LIMIT 1');
              $vStT->execute([$vTreatId]);
              $dT = $vStT->fetch(PDO::FETCH_ASSOC);
              if ($dT) {
                if ($vDesc === '') $vDesc = (string)$dT['name'];
                if ($vCode === '') $vCode = (string)$dT['code'];
                if ($vAmount <= 0) $vAmount = (float)$dT['default_price'];
              }
            }
            if ($vDesc !== '') {
              $vStatus = in_array((string)($pInput['status'] ?? 'planned'), ['planned', 'in_progress', 'completed', 'previous', 'cancelled'], true)
                ? (string)$pInput['status'] : 'planned';
              $vDate = trim((string)($pInput['clinical_date'] ?? Clock::mTodayUtc()));
              $vStMax = $this->vDb->prepare('SELECT COALESCE(MAX(entry_number), 0) + 1 FROM app_clinical_entries WHERE patient_id = ?');
              $vStMax->execute([$pPatientId]);
              $vNextNo = (int)$vStMax->fetchColumn();
              $vTooth = trim((string)($pInput['tooth_fdi'] ?? '')) ?: null;

              $vStmt = $this->vDb->prepare(
                'INSERT INTO app_clinical_entries (patient_id, center_id, professional_id, entry_number, entry_kind, status, treatment_code, description, tooth_fdi, acts, amount, clinical_date, completed_date, notes, active, created_utc, updated_utc) '
                . 'VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?)'
              );
              $vStmt->execute([
                $pPatientId, $pActor->vCenterId, !empty($pInput['professional_id']) ? (int)$pInput['professional_id'] : null,
                $vNextNo, 'treatment', $vStatus, $vCode ?: null, $vDesc, $vTooth, 1, $vAmount, $vDate,
                $vStatus === 'completed' ? $vDate : null, trim((string)($pInput['notes'] ?? '')) ?: null, $vNow, $vNow,
              ]);
              $vEntryId = (int)$this->vDb->lastInsertId();
              if ($vStatus === 'completed' && $vAmount > 0) {
                $vStChg = $this->vDb->prepare(
                  'INSERT INTO app_charges (patient_id, center_id, entry_id, charge_date, description, amount, created_utc, updated_utc) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $vStChg->execute([$pPatientId, $pActor->vCenterId, $vEntryId, $vDate, $vDesc, $vAmount, $vNow, $vNow]);
              }
              if ($vTooth !== null) {
                $vCond = $vStatus === 'completed' ? 'treated' : 'planned';
                $vStOdg = $this->vDb->prepare(
                  'INSERT INTO app_odontogram_teeth (patient_id, tooth_fdi, condition_code, notes, updated_utc) VALUES (?, ?, ?, ?, ?) '
                  . 'ON DUPLICATE KEY UPDATE condition_code = VALUES(condition_code), notes = VALUES(notes), updated_utc = VALUES(updated_utc)'
                );
                $vStOdg->execute([$pPatientId, $vTooth, $vCond, $vDesc, $vNow]);
              }
              (new AuditLogger($this->vDb))->mLog($pActor, 'clinical.entry_create', 'clinical_entry', (string)$vEntryId);
            }
          } elseif ($vOp === 'complete') {
            $vEid = (int)($pInput['entry_id'] ?? 0);
            $vStFind = $this->vDb->prepare('SELECT * FROM app_clinical_entries WHERE id = ? AND patient_id = ? LIMIT 1');
            $vStFind->execute([$vEid, $pPatientId]);
            $dE = $vStFind->fetch(PDO::FETCH_ASSOC);
            if ($dE && $dE['status'] !== 'completed') {
              $vToday = Clock::mTodayUtc();
              $this->vDb->prepare('UPDATE app_clinical_entries SET status = ?, completed_date = ?, updated_utc = ? WHERE id = ?')
                ->execute(['completed', $vToday, $vNow, $vEid]);
              if ((float)$dE['amount'] > 0) {
                $this->vDb->prepare(
                  'INSERT INTO app_charges (patient_id, center_id, entry_id, charge_date, description, amount, created_utc, updated_utc) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([$pPatientId, $pActor->vCenterId, $vEid, $vToday, (string)$dE['description'], (float)$dE['amount'], $vNow, $vNow]);
              }
            }
          }
          return ['redirect' => $vBase . '/patients/' . $pPatientId . '/clinical/entries/'];
        }

        $vStmt = $this->vDb->prepare(
          'SELECT e.*, p.alias AS prof_alias FROM app_clinical_entries e LEFT JOIN app_professionals p ON p.id = e.professional_id '
          . 'WHERE e.patient_id = ? AND e.active = 1 ORDER BY e.entry_number DESC, e.id DESC LIMIT 200'
        );
        $vStmt->execute([$pPatientId]);
        $ldProfs = $this->vDb->query('SELECT id, alias, first_name, last_name FROM app_professionals WHERE active = 1 ORDER BY last_name ASC')->fetchAll(PDO::FETCH_ASSOC);
        $ldTreats = $this->vDb->query('SELECT id, code, name, default_price FROM app_treatments WHERE active = 1 ORDER BY name ASC LIMIT 200')->fetchAll(PDO::FETCH_ASSOC);
        return [
          'template' => 'clinical/entries',
          'title' => 'clinical_entries',
          'trail' => ['menu_patients', 'clinical_entries'],
          'data' => [
            'patient' => $dPatient, 'balance' => $dBalance, 'alerts' => $ldAlerts,
            'entries' => $vStmt->fetchAll(PDO::FETCH_ASSOC), 'professionals' => $ldProfs, 'treatments' => $ldTreats,
            'currency' => $this->vModules->mGetSetting('clinic.currency', 'EUR'),
          ],
        ];
      }

      if ($pSubPath === 'odontogram/') {
        if ($pMethod === 'POST') {
          $vTooth = trim((string)($pInput['tooth_fdi'] ?? ''));
          $vCond = trim((string)($pInput['condition_code'] ?? 'healthy'));
          $vNotes = trim((string)($pInput['notes'] ?? '')) ?: null;
          if (preg_match('/^[1-8][1-8]$/', $vTooth)) {
            $vStmt = $this->vDb->prepare(
              'INSERT INTO app_odontogram_teeth (patient_id, tooth_fdi, condition_code, notes, updated_utc) VALUES (?, ?, ?, ?, ?) '
              . 'ON DUPLICATE KEY UPDATE condition_code = VALUES(condition_code), notes = VALUES(notes), updated_utc = VALUES(updated_utc)'
            );
            $vStmt->execute([$pPatientId, $vTooth, $vCond, $vNotes, Clock::mNowUtc()]);
          }
          return ['redirect' => $vBase . '/patients/' . $pPatientId . '/clinical/odontogram/'];
        }
        $vStmt = $this->vDb->prepare('SELECT tooth_fdi, condition_code, surfaces, notes FROM app_odontogram_teeth WHERE patient_id = ?');
        $vStmt->execute([$pPatientId]);
        $dTeeth = [];
        foreach ($vStmt->fetchAll(PDO::FETCH_ASSOC) as $dRow) {
          $dTeeth[(string)$dRow['tooth_fdi']] = $dRow;
        }
        return [
          'template' => 'clinical/odontogram',
          'title' => 'clinical_odontogram',
          'trail' => ['menu_patients', 'clinical_odontogram'],
          'data' => ['patient' => $dPatient, 'balance' => $dBalance, 'alerts' => $ldAlerts, 'teeth' => $dTeeth],
        ];
      }

      if ($pSubPath === 'periodontal/') {
        if ($pMethod === 'POST') {
          $vNow = Clock::mNowUtc();
          $dMeasure = [
            'bleeding_pct' => (int)($pInput['bleeding_pct'] ?? 0),
            'plaque_pct' => (int)($pInput['plaque_pct'] ?? 0),
            'max_pocket_mm' => (int)($pInput['max_pocket_mm'] ?? 0),
          ];
          $vStmt = $this->vDb->prepare(
            'INSERT INTO app_periodontal_charts (patient_id, center_id, exam_date, measurements_json, notes, created_utc, updated_utc) VALUES (?, ?, ?, ?, ?, ?, ?)'
          );
          $vStmt->execute([$pPatientId, $pActor->vCenterId, trim((string)($pInput['exam_date'] ?? Clock::mTodayUtc())), json_encode($dMeasure), trim((string)($pInput['notes'] ?? '')) ?: null, $vNow, $vNow]);
          return ['redirect' => $vBase . '/patients/' . $pPatientId . '/clinical/periodontal/'];
        }
        $vStmt = $this->vDb->prepare('SELECT * FROM app_periodontal_charts WHERE patient_id = ? ORDER BY exam_date DESC, id DESC');
        $vStmt->execute([$pPatientId]);
        return [
          'template' => 'clinical/periodontal',
          'title' => 'periodontal_chart',
          'trail' => ['menu_patients', 'periodontal_chart'],
          'data' => ['patient' => $dPatient, 'balance' => $dBalance, 'alerts' => $ldAlerts, 'charts' => $vStmt->fetchAll(PDO::FETCH_ASSOC)],
        ];
      }

      if ($pSubPath === 'prescriptions/') {
        if ($pMethod === 'POST') {
          $vMed = trim((string)($pInput['medication'] ?? ''));
          if ($vMed !== '') {
            $vStmt = $this->vDb->prepare(
              'INSERT INTO app_prescriptions (patient_id, center_id, prescription_date, medication, dosage, units, instructions, status, created_utc) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $vStmt->execute([
              $pPatientId, $pActor->vCenterId, trim((string)($pInput['prescription_date'] ?? Clock::mTodayUtc())),
              $vMed, trim((string)($pInput['dosage'] ?? '')) ?: null, trim((string)($pInput['units'] ?? '')) ?: null,
              trim((string)($pInput['instructions'] ?? '')) ?: null, 'active', Clock::mNowUtc(),
            ]);
          }
          return ['redirect' => $vBase . '/patients/' . $pPatientId . '/clinical/prescriptions/'];
        }
        $vStmt = $this->vDb->prepare('SELECT * FROM app_prescriptions WHERE patient_id = ? ORDER BY prescription_date DESC, id DESC');
        $vStmt->execute([$pPatientId]);
        return [
          'template' => 'clinical/prescriptions',
          'title' => 'prescriptions',
          'trail' => ['menu_patients', 'prescriptions'],
          'data' => ['patient' => $dPatient, 'balance' => $dBalance, 'alerts' => $ldAlerts, 'prescriptions' => $vStmt->fetchAll(PDO::FETCH_ASSOC)],
        ];
      }

      throw new DomainError('not_found', [], 404);
    } catch (\Throwable $vError) {
      throw $vError;
    } finally {
    }
  }
}
