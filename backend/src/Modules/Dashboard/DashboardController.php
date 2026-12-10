<?php

declare(strict_types=1);

namespace CliDen\Modules\Dashboard;

use CliDen\Core\ModuleManager;
use CliDen\Support\{Actor, Clock};
use PDO;

final class DashboardController {
  public function __construct(private PDO $vDb, private ModuleManager $vModules) {}

  public function mShow(Actor $pActor): array {
    try {
      $vToday = Clock::mTodayUtc();
      $vPatients = (int)$this->vDb->query('SELECT COUNT(*) FROM app_patients WHERE active = 1')->fetchColumn();
      $vStmtAppt = $this->vDb->prepare('SELECT COUNT(*) FROM app_appointments WHERE appointment_date = ?');
      $vStmtAppt->execute([$vToday]);
      $vTodayAppts = (int)$vStmtAppt->fetchColumn();
      $vTreatments = (int)$this->vDb->query('SELECT COUNT(*) FROM app_clinical_entries WHERE active = 1')->fetchColumn();
      $vBudgets = (int)$this->vDb->query('SELECT COUNT(*) FROM app_budgets WHERE active = 1')->fetchColumn();
      $ldModules = $this->vModules->mInstalled();
      $vStmtNext = $this->vDb->prepare(
        'SELECT a.id, a.appointment_date, a.start_time, a.status, a.reason, p.id AS patient_id, p.record_number, '
        . "TRIM(CONCAT(COALESCE(p.first_name,''), ' ', COALESCE(p.last_name,''))) AS patient_name "
        . 'FROM app_appointments a LEFT JOIN app_patients p ON p.id = a.patient_id '
        . 'WHERE a.appointment_date >= ? ORDER BY a.appointment_date ASC, a.start_time ASC LIMIT 8'
      );
      $vStmtNext->execute([$vToday]);
      $ldUpcoming = $vStmtNext->fetchAll(PDO::FETCH_ASSOC);

      return [
        'template' => 'dashboard/home',
        'title' => 'dashboard_title',
        'trail' => ['dashboard_title'],
        'data' => [
          'stats' => [
            'patients' => $vPatients,
            'appointments_today' => $vTodayAppts,
            'treatments' => $vTreatments,
            'budgets' => $vBudgets,
          ],
          'modules' => $ldModules,
          'upcoming' => $ldUpcoming,
          'currency' => $this->vModules->mGetSetting('clinic.currency', 'EUR'),
          'clinic_name' => $this->vModules->mGetSetting('clinic.name', 'CliDen'),
        ],
      ];
    } catch (\Throwable $vError) {
      throw $vError;
    } finally {
    }
  }
}
