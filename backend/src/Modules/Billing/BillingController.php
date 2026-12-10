<?php

declare(strict_types=1);

namespace CliDen\Modules\Billing;

use CliDen\Core\{AuditLogger, ModuleManager};
use CliDen\Modules\Patients\PatientService;
use CliDen\Support\{Actor, Clock, DomainError};
use PDO;

final class BillingController {
  public function __construct(private PDO $vDb, private ModuleManager $vModules) {}

  public function mHandleGlobal(Actor $pActor, string $pSubPath, string $pMethod, array $pQuery, array $pInput): array {
    $vBase = $pActor->mDashboardBase();
    try {
      if ($pSubPath === 'documents/' || $pSubPath === '') {
        $vType = trim((string)($pQuery['doc_type'] ?? ''));
        $vWhere = '1=1';
        $lArgs = [];
        if ($vType !== '') {
          $vWhere .= ' AND doc_type = ?';
          $lArgs[] = $vType;
        }
        $vStmt = $this->vDb->prepare('SELECT * FROM app_documents WHERE ' . $vWhere . ' ORDER BY issue_date DESC, id DESC LIMIT 100');
        $vStmt->execute($lArgs);
        return [
          'template' => 'billing/documents',
          'title' => 'menu_documents',
          'trail' => ['menu_administration', 'menu_documents'],
          'data' => [
            'documents' => $vStmt->fetchAll(PDO::FETCH_ASSOC),
            'doc_type' => $vType,
            'currency' => $this->vModules->mGetSetting('clinic.currency', 'EUR'),
          ],
        ];
      }

      if ($pSubPath === 'payments/') {
        $vStmt = $this->vDb->query(
          'SELECT py.*, pm.name AS method_name, p.record_number, TRIM(CONCAT(p.first_name, " ", p.last_name)) AS patient_name '
          . 'FROM app_payments py LEFT JOIN app_payment_methods pm ON pm.id = py.payment_method_id '
          . 'JOIN app_patients p ON p.id = py.patient_id WHERE py.annulled_utc IS NULL ORDER BY py.payment_date DESC, py.id DESC LIMIT 100'
        );
        return [
          'template' => 'billing/payments',
          'title' => 'menu_payments',
          'trail' => ['menu_administration', 'menu_payments'],
          'data' => [
            'payments' => $vStmt->fetchAll(PDO::FETCH_ASSOC),
            'currency' => $this->vModules->mGetSetting('clinic.currency', 'EUR'),
          ],
        ];
      }

      if ($pSubPath === 'end-of-day/') {
        $vDate = trim((string)($pQuery['date'] ?? Clock::mTodayUtc()));
        $vStProd = $this->vDb->prepare('SELECT COALESCE(SUM(amount), 0) FROM app_clinical_entries WHERE active = 1 AND clinical_date = ?');
        $vStProd->execute([$vDate]);
        $vStPay = $this->vDb->prepare(
          'SELECT COALESCE(pm.name, "Other") AS method_name, COUNT(*) AS cnt, COALESCE(SUM(py.amount - COALESCE(py.unavailable_amount, 0)), 0) AS total '
          . 'FROM app_payments py LEFT JOIN app_payment_methods pm ON pm.id = py.payment_method_id '
          . 'WHERE py.annulled_utc IS NULL AND py.payment_date = ? GROUP BY method_name ORDER BY total DESC'
        );
        $vStPay->execute([$vDate]);
        $ldMethods = $vStPay->fetchAll(PDO::FETCH_ASSOC);
        $vTotalPaid = array_sum(array_map(static fn(array $dR): float => (float)$dR['total'], $ldMethods));
        $vStDoc = $this->vDb->prepare('SELECT COUNT(*) FROM app_documents WHERE issue_date = ?');
        $vStDoc->execute([$vDate]);
        return [
          'template' => 'billing/end-of-day',
          'title' => 'menu_end_of_day',
          'trail' => ['menu_administration', 'menu_end_of_day'],
          'data' => [
            'date' => $vDate,
            'produced' => number_format((float)$vStProd->fetchColumn(), 2, '.', ''),
            'collected' => number_format($vTotalPaid, 2, '.', ''),
            'documents_count' => (int)$vStDoc->fetchColumn(),
            'methods' => $ldMethods,
            'currency' => $this->vModules->mGetSetting('clinic.currency', 'EUR'),
          ],
        ];
      }

      throw new DomainError('not_found', [], 404);
    } catch (\Throwable $vError) {
      throw $vError;
    } finally {
    }
  }

  public function mHandlePatient(Actor $pActor, int $pPatientId, string $pMethod, array $pInput): array {
    $vBase = $pActor->mDashboardBase();
    $vPatSvc = new PatientService($this->vDb, $this->vModules);
    $dPatient = $vPatSvc->mFind($pPatientId);
    try {
      if ($pMethod === 'POST') {
        $vOp = (string)($pInput['op'] ?? 'payment');
        $vNow = Clock::mNowUtc();
        if ($vOp === 'payment') {
          $vAmount = round((float)($pInput['amount'] ?? 0), 2);
          if ($vAmount > 0) {
            $vStmt = $this->vDb->prepare(
              'INSERT INTO app_payments (patient_id, center_id, payment_method_id, payment_date, amount, unavailable_amount, collection_kind, notes, created_utc, updated_utc) '
              . 'VALUES (?, ?, ?, ?, ?, 0, ?, ?, ?, ?)'
            );
            $vStmt->execute([
              $pPatientId, $pActor->vCenterId, !empty($pInput['payment_method_id']) ? (int)$pInput['payment_method_id'] : 1,
              trim((string)($pInput['payment_date'] ?? Clock::mTodayUtc())), $vAmount, 'collection',
              trim((string)($pInput['notes'] ?? '')) ?: null, $vNow, $vNow,
            ]);
            (new AuditLogger($this->vDb))->mLog($pActor, 'billing.payment_create', 'patient', (string)$pPatientId, ['amount' => $vAmount]);
          }
        } elseif ($vOp === 'issue_document') {
          $vDocType = in_array((string)($pInput['doc_type'] ?? 'invoice'), ['invoice', 'receipt', 'credit_note'], true)
            ? (string)$pInput['doc_type'] : 'invoice';
          $vSeries = strtoupper(trim((string)($pInput['series'] ?? ($vDocType === 'receipt' ? 'R' : 'F'))));
          $vAmount = round((float)($pInput['amount'] ?? 0), 2);
          $vConcept = trim((string)($pInput['concept'] ?? 'Dental clinical services'));
          if ($vAmount > 0) {
            $vToday = Clock::mTodayUtc();
            $vYear = (int)substr($vToday, 0, 4);
            $vStMax = $this->vDb->prepare('SELECT COALESCE(MAX(doc_number), 0) + 1 FROM app_documents WHERE center_id = ? AND doc_type = ? AND series = ? AND doc_year = ?');
            $vStMax->execute([$pActor->vCenterId, $vDocType, $vSeries, $vYear]);
            $vNum = (int)$vStMax->fetchColumn();
            $vPrevHash = (string)($this->vDb->query('SELECT chain_hash FROM app_documents WHERE chain_hash IS NOT NULL ORDER BY id DESC LIMIT 1')->fetchColumn() ?: '');
            $vIssuer = $this->vModules->mGetSetting('clinic.name', 'CliDen Dental Clinic');
            $vRecip = trim((string)$dPatient['first_name'] . ' ' . (string)$dPatient['last_name']);
            $vPayload = $vSeries . '|' . $vYear . '|' . $vNum . '|' . $vToday . '|' . number_format($vAmount, 2, '.', '') . '|' . $vPrevHash;
            $vHash = hash('sha256', $vPayload);

            $vStmt = $this->vDb->prepare(
              'INSERT INTO app_documents (patient_id, center_id, doc_type, series, doc_number, doc_year, issue_date, issuer_name, recipient_name, recipient_tax_id, subtotal, tax_amount, total_amount, status, chain_hash, prev_chain_hash, created_by, created_utc) '
              . 'VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?, ?, ?)'
            );
            $vStmt->execute([
              $pPatientId, $pActor->vCenterId, $vDocType, $vSeries, $vNum, $vYear, $vToday, $vIssuer, $vRecip,
              $dPatient['identity_document'] ?? null, $vAmount, $vAmount, 'issued', $vHash, $vPrevHash ?: null, $pActor->vUsername, $vNow,
            ]);
            $vDocId = (int)$this->vDb->lastInsertId();
            $this->vDb->prepare('INSERT INTO app_document_lines (document_id, line_no, concept, quantity, unit_price, tax_rate, line_total) VALUES (?, 1, ?, 1, ?, 0, ?)')
              ->execute([$vDocId, $vConcept, $vAmount, $vAmount]);
            (new AuditLogger($this->vDb))->mLog($pActor, 'billing.document_issue', 'document', (string)$vDocId, ['hash' => $vHash]);
          }
        }
        return ['redirect' => $vBase . '/patients/' . $pPatientId . '/billing/'];
      }

      $dBalance = $vPatSvc->mBalance($pPatientId);
      $ldAlerts = $vPatSvc->mAlerts($pPatientId);
      $vStChg = $this->vDb->prepare('SELECT * FROM app_charges WHERE patient_id = ? ORDER BY charge_date DESC, id DESC LIMIT 50');
      $vStChg->execute([$pPatientId]);
      $vStPay = $this->vDb->prepare(
        'SELECT py.*, pm.name AS method_name FROM app_payments py LEFT JOIN app_payment_methods pm ON pm.id = py.payment_method_id '
        . 'WHERE py.patient_id = ? AND py.annulled_utc IS NULL ORDER BY py.payment_date DESC, py.id DESC LIMIT 50'
      );
      $vStPay->execute([$pPatientId]);
      $vStDoc = $this->vDb->prepare('SELECT * FROM app_documents WHERE patient_id = ? ORDER BY issue_date DESC, id DESC LIMIT 50');
      $vStDoc->execute([$pPatientId]);
      $ldMethods = $this->vDb->query('SELECT id, name FROM app_payment_methods WHERE active = 1 ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);

      return [
        'template' => 'billing/patient',
        'title' => 'patient_billing',
        'trail' => ['menu_patients', 'patient_billing'],
        'data' => [
          'patient' => $dPatient, 'balance' => $dBalance, 'alerts' => $ldAlerts,
          'charges' => $vStChg->fetchAll(PDO::FETCH_ASSOC),
          'payments' => $vStPay->fetchAll(PDO::FETCH_ASSOC),
          'documents' => $vStDoc->fetchAll(PDO::FETCH_ASSOC),
          'methods' => $ldMethods,
          'currency' => $this->vModules->mGetSetting('clinic.currency', 'EUR'),
        ],
      ];
    } catch (\Throwable $vError) {
      throw $vError;
    } finally {
    }
  }
}
