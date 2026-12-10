<?php

declare(strict_types=1);

namespace CliDen\Modules\Reports;

use CliDen\Core\ModuleManager;
use CliDen\Support\{Actor, DomainError};
use PDO;

final class ReportController {
  public function __construct(private PDO $vDb, private ModuleManager $vModules) {}

  public function mHandle(Actor $pActor, string $pSubPath, array $pQuery): array {
    $vCurrency = $this->vModules->mGetSetting('clinic.currency', 'EUR');
    try {
      if ($pSubPath === 'financial-suite/' || $pSubPath === '') {
        $vProd = round((float)$this->vDb->query('SELECT COALESCE(SUM(amount), 0) FROM app_clinical_entries WHERE active = 1')->fetchColumn(), 2);
        $vCharged = round((float)$this->vDb->query('SELECT COALESCE(SUM(amount - COALESCE(written_off_amount, 0)), 0) FROM app_charges')->fetchColumn(), 2);
        $vCollected = round((float)$this->vDb->query('SELECT COALESCE(SUM(amount - COALESCE(unavailable_amount, 0)), 0) FROM app_payments WHERE annulled_utc IS NULL')->fetchColumn(), 2);
        $ldMonthly = $this->vDb->query(
          'SELECT LEFT(payment_date, 7) AS ym, COUNT(*) AS cnt, ROUND(COALESCE(SUM(amount - COALESCE(unavailable_amount, 0)), 0), 2) AS collected '
          . 'FROM app_payments WHERE annulled_utc IS NULL GROUP BY ym ORDER BY ym DESC LIMIT 18'
        )->fetchAll(PDO::FETCH_ASSOC);
        return [
          'template' => 'reports/financial-suite',
          'title' => 'menu_report_financial_suite',
          'trail' => ['menu_reports', 'menu_report_financial_suite'],
          'data' => [
            'production' => number_format($vProd, 2, '.', ''),
            'charged' => number_format($vCharged, 2, '.', ''),
            'collected' => number_format($vCollected, 2, '.', ''),
            'pending' => number_format(max(0.0, $vCharged - $vCollected), 2, '.', ''),
            'monthly' => $ldMonthly,
            'currency' => $vCurrency,
          ],
        ];
      }

      if ($pSubPath === 'outstanding/') {
        $ldRows = $this->vDb->query(
          'SELECT p.id, p.record_number, TRIM(CONCAT(p.first_name, " ", p.last_name)) AS patient_name, '
          . 'COALESCE(c.charged, 0) AS charged, COALESCE(py.paid, 0) AS paid, '
          . 'ROUND(COALESCE(c.charged, 0) - COALESCE(py.paid, 0), 2) AS pending '
          . 'FROM app_patients p '
          . 'LEFT JOIN (SELECT patient_id, SUM(amount - COALESCE(written_off_amount, 0)) AS charged FROM app_charges GROUP BY patient_id) c ON c.patient_id = p.id '
          . 'LEFT JOIN (SELECT patient_id, SUM(amount - COALESCE(unavailable_amount, 0)) AS paid FROM app_payments WHERE annulled_utc IS NULL GROUP BY patient_id) py ON py.patient_id = p.id '
          . 'HAVING pending > 0.005 ORDER BY pending DESC LIMIT 100'
        )->fetchAll(PDO::FETCH_ASSOC);
        return [
          'template' => 'reports/outstanding',
          'title' => 'menu_report_outstanding',
          'trail' => ['menu_reports', 'menu_report_outstanding'],
          'data' => ['rows' => $ldRows, 'currency' => $vCurrency],
        ];
      }

      if ($pSubPath === 'collections/') {
        $vFrom = trim((string)($pQuery['from'] ?? date('Y-m-01')));
        $vUntil = trim((string)($pQuery['until'] ?? date('Y-m-d')));
        $vStmt = $this->vDb->prepare(
          'SELECT py.payment_date, COALESCE(pm.name, "Other") AS method_name, p.record_number, TRIM(CONCAT(p.first_name, " ", p.last_name)) AS patient_name, '
          . 'ROUND(py.amount - COALESCE(py.unavailable_amount, 0), 2) AS net_amount, py.notes '
          . 'FROM app_payments py LEFT JOIN app_payment_methods pm ON pm.id = py.payment_method_id '
          . 'JOIN app_patients p ON p.id = py.patient_id '
          . 'WHERE py.annulled_utc IS NULL AND py.payment_date BETWEEN ? AND ? ORDER BY py.payment_date DESC, py.id DESC LIMIT 200'
        );
        $vStmt->execute([$vFrom, $vUntil]);
        $ldRows = $vStmt->fetchAll(PDO::FETCH_ASSOC);
        $vSum = array_sum(array_map(static fn(array $dR): float => (float)$dR['net_amount'], $ldRows));
        return [
          'template' => 'reports/collections',
          'title' => 'menu_report_collections',
          'trail' => ['menu_reports', 'menu_report_collections'],
          'data' => ['rows' => $ldRows, 'from' => $vFrom, 'until' => $vUntil, 'total' => number_format($vSum, 2, '.', ''), 'currency' => $vCurrency],
        ];
      }

      if ($pSubPath === 'production/') {
        $ldRows = $this->vDb->query(
          'SELECT COALESCE(pr.alias, "Unassigned") AS prof_name, COUNT(*) AS entries, ROUND(COALESCE(SUM(e.amount), 0), 2) AS produced '
          . 'FROM app_clinical_entries e LEFT JOIN app_professionals pr ON pr.id = e.professional_id '
          . 'WHERE e.active = 1 GROUP BY prof_name ORDER BY produced DESC'
        )->fetchAll(PDO::FETCH_ASSOC);
        return [
          'template' => 'reports/production',
          'title' => 'menu_report_production',
          'trail' => ['menu_reports', 'menu_report_production'],
          'data' => ['rows' => $ldRows, 'currency' => $vCurrency],
        ];
      }

      throw new DomainError('not_found', [], 404);
    } catch (\Throwable $vError) {
      throw $vError;
    } finally {
    }
  }
}
