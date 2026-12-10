<?php

declare(strict_types=1);

namespace CliDen\Modules\Patients;

use CliDen\Core\{AuditLogger, ModuleManager};
use CliDen\Support\{Actor, Clock, DomainError};
use PDO;

final class PatientService {
  public function __construct(private PDO $vDb, private ModuleManager $vModules) {}

  public function mSearch(string $pQuery, int $pPage, int $pPerPage = 25): array {
    try {
      $vOffset = max(0, ($pPage - 1) * $pPerPage);
      $vWhere = 'active = 1';
      $lArgs = [];
      $vClean = trim($pQuery);
      if ($vClean !== '') {
        $vLike = '%' . $vClean . '%';
        $vWhere .= ' AND (record_number LIKE ? OR first_name LIKE ? OR last_name LIKE ? OR identity_document LIKE ? OR mobile LIKE ? OR phone LIKE ?)';
        $lArgs = [$vLike, $vLike, $vLike, $vLike, $vLike, $vLike];
      }
      $vStmtCnt = $this->vDb->prepare('SELECT COUNT(*) FROM app_patients WHERE ' . $vWhere);
      $vStmtCnt->execute($lArgs);
      $vTotal = (int)$vStmtCnt->fetchColumn();

      $vSql = 'SELECT id, record_number, first_name, last_name, identity_document, birth_date, mobile, phone, email, city, active '
        . 'FROM app_patients WHERE ' . $vWhere . ' ORDER BY id DESC LIMIT ' . $pPerPage . ' OFFSET ' . $vOffset;
      $vStmt = $this->vDb->prepare($vSql);
      $vStmt->execute($lArgs);
      return [
        'rows' => $vStmt->fetchAll(PDO::FETCH_ASSOC),
        'total' => $vTotal,
        'page' => max(1, $pPage),
        'pages' => max(1, (int)ceil($vTotal / $pPerPage)),
      ];
    } catch (\Throwable $vError) {
      throw $vError;
    } finally {
    }
  }

  public function mFind(int $pId): array {
    try {
      $vStmt = $this->vDb->prepare('SELECT * FROM app_patients WHERE id = ? LIMIT 1');
      $vStmt->execute([$pId]);
      $dRow = $vStmt->fetch(PDO::FETCH_ASSOC);
      if (!$dRow) {
        throw new DomainError('patient_not_found', [], 404);
      }
      return $dRow;
    } catch (\Throwable $vError) {
      throw $vError;
    } finally {
    }
  }

  public function mBalance(int $pPatientId): array {
    try {
      $vStmtC = $this->vDb->prepare('SELECT COALESCE(SUM(amount - COALESCE(written_off_amount, 0)), 0) FROM app_charges WHERE patient_id = ?');
      $vStmtC->execute([$pPatientId]);
      $vCharged = round((float)$vStmtC->fetchColumn(), 2);

      $vStmtP = $this->vDb->prepare(
        'SELECT COALESCE(SUM(amount - COALESCE(unavailable_amount, 0)), 0) FROM app_payments WHERE patient_id = ? AND annulled_utc IS NULL'
      );
      $vStmtP->execute([$pPatientId]);
      $vPaid = round((float)$vStmtP->fetchColumn(), 2);

      $vGlobal = round($vPaid - $vCharged, 2);
      $vDebt = round(max(0.0, $vCharged - $vPaid), 2);
      return [
        'charged' => number_format($vCharged, 2, '.', ''),
        'paid' => number_format($vPaid, 2, '.', ''),
        'global_balance' => number_format($vGlobal, 2, '.', ''),
        'pending_debt' => number_format($vDebt, 2, '.', ''),
      ];
    } catch (\Throwable $vError) {
      return ['charged' => '0.00', 'paid' => '0.00', 'global_balance' => '0.00', 'pending_debt' => '0.00'];
    } finally {
    }
  }

  public function mAlerts(int $pPatientId): array {
    try {
      $vStmt = $this->vDb->prepare('SELECT * FROM app_patient_alerts WHERE patient_id = ? AND active = 1 ORDER BY id DESC');
      $vStmt->execute([$pPatientId]);
      return $vStmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (\Throwable $vError) {
      return [];
    } finally {
    }
  }

  public function mSave(?int $pId, array $pInput, Actor $pActor): int {
    try {
      $vFirst = trim((string)($pInput['first_name'] ?? ''));
      $vLast = trim((string)($pInput['last_name'] ?? ''));
      if ($vFirst === '' || $vLast === '') {
        throw new DomainError('patient_name_required', [], 422);
      }
      $vDoc = strtoupper(trim((string)($pInput['identity_document'] ?? '')));
      if ($vDoc !== '' && !$this->vModules->mValidateTaxId($vDoc)) {
        throw new DomainError('invalid_identity_document', [], 422);
      }
      $vBirth = trim((string)($pInput['birth_date'] ?? ''));
      if ($vBirth !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $vBirth)) {
        $vBirth = '';
      }
      $vNow = Clock::mNowUtc();
      $vRecord = trim((string)($pInput['record_number'] ?? ''));
      if ($pId === null) {
        if ($vRecord === '') {
          $vNext = (int)$this->vDb->query('SELECT COALESCE(MAX(id), 0) + 1 FROM app_patients')->fetchColumn();
          $vRecord = (string)$vNext;
        }
        $vStmt = $this->vDb->prepare(
          'INSERT INTO app_patients (center_id, record_number, first_name, last_name, document_type, identity_document, birth_date, sex, '
          . 'phone, mobile, email, address, postal_code, city, province, country_code, consent_privacy, consent_clinical_comms, consent_marketing, notes, active, created_utc, updated_utc) '
          . 'VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?)'
        );
        $vStmt->execute([
          $pActor->vCenterId,
          $vRecord,
          $vFirst,
          $vLast,
          trim((string)($pInput['document_type'] ?? '')) ?: null,
          $vDoc ?: null,
          $vBirth ?: null,
          trim((string)($pInput['sex'] ?? '')) ?: null,
          trim((string)($pInput['phone'] ?? '')) ?: null,
          trim((string)($pInput['mobile'] ?? '')) ?: null,
          trim((string)($pInput['email'] ?? '')) ?: null,
          trim((string)($pInput['address'] ?? '')) ?: null,
          trim((string)($pInput['postal_code'] ?? '')) ?: null,
          trim((string)($pInput['city'] ?? '')) ?: null,
          trim((string)($pInput['province'] ?? '')) ?: null,
          trim((string)($pInput['country_code'] ?? '')) ?: null,
          !empty($pInput['consent_privacy']) ? 1 : 0,
          !empty($pInput['consent_clinical_comms']) ? 1 : 0,
          !empty($pInput['consent_marketing']) ? 1 : 0,
          trim((string)($pInput['notes'] ?? '')) ?: null,
          $vNow,
          $vNow,
        ]);
        $vNewId = (int)$this->vDb->lastInsertId();
        (new AuditLogger($this->vDb))->mLog($pActor, 'patient.create', 'patient', (string)$vNewId);
        return $vNewId;
      }

      $vStmt = $this->vDb->prepare(
        'UPDATE app_patients SET first_name = ?, last_name = ?, document_type = ?, identity_document = ?, birth_date = ?, sex = ?, '
        . 'phone = ?, mobile = ?, email = ?, address = ?, postal_code = ?, city = ?, province = ?, country_code = ?, '
        . 'consent_privacy = ?, consent_clinical_comms = ?, consent_marketing = ?, notes = ?, row_version = row_version + 1, updated_utc = ? '
        . 'WHERE id = ?'
      );
      $vStmt->execute([
        $vFirst,
        $vLast,
        trim((string)($pInput['document_type'] ?? '')) ?: null,
        $vDoc ?: null,
        $vBirth ?: null,
        trim((string)($pInput['sex'] ?? '')) ?: null,
        trim((string)($pInput['phone'] ?? '')) ?: null,
        trim((string)($pInput['mobile'] ?? '')) ?: null,
        trim((string)($pInput['email'] ?? '')) ?: null,
        trim((string)($pInput['address'] ?? '')) ?: null,
        trim((string)($pInput['postal_code'] ?? '')) ?: null,
        trim((string)($pInput['city'] ?? '')) ?: null,
        trim((string)($pInput['province'] ?? '')) ?: null,
        trim((string)($pInput['country_code'] ?? '')) ?: null,
        !empty($pInput['consent_privacy']) ? 1 : 0,
        !empty($pInput['consent_clinical_comms']) ? 1 : 0,
        !empty($pInput['consent_marketing']) ? 1 : 0,
        trim((string)($pInput['notes'] ?? '')) ?: null,
        $vNow,
        $pId,
      ]);
      (new AuditLogger($this->vDb))->mLog($pActor, 'patient.update', 'patient', (string)$pId);
      return $pId;
    } catch (\Throwable $vError) {
      throw $vError;
    } finally {
    }
  }
}
