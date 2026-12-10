<?php

declare(strict_types=1);

namespace CliDen\Core;

use CliDen\Support\Actor;

final class MenuRegistry {
  public static function mBuild(Actor $pActor, ModuleManager $pModules): array {
    $vBase = $pActor->mDashboardBase();
    $vIsAdmin = $pActor->mIsAdmin();

    $dSections = [
      'patients' => [
        'id' => 'patients',
        'label' => 'menu_patients',
        'items' => [
          ['label' => 'menu_patient_list', 'path' => $vBase . '/patients/'],
          ['label' => 'menu_new_patient', 'path' => $vBase . '/patients/new/'],
        ],
      ],
      'appointments' => [
        'id' => 'appointments',
        'label' => 'menu_agenda',
        'items' => [
          ['label' => 'menu_daily_agenda', 'path' => $vBase . '/appointments/'],
          ['label' => 'menu_reception_board', 'path' => $vBase . '/appointments/board/'],
        ],
      ],
      'administration' => [
        'id' => 'administration',
        'label' => 'menu_administration',
        'items' => [
          ['label' => 'menu_budgets', 'path' => $vBase . '/budgets/'],
          ['label' => 'menu_documents', 'path' => $vBase . '/billing/documents/'],
          ['label' => 'menu_payments', 'path' => $vBase . '/billing/payments/'],
          ['label' => 'menu_recalls', 'path' => $vBase . '/recalls/'],
          ['label' => 'menu_lab_shipments', 'path' => $vBase . '/lab-shipments/'],
          ['label' => 'menu_end_of_day', 'path' => $vBase . '/billing/end-of-day/'],
        ],
      ],
      'catalog' => [
        'id' => 'catalog',
        'label' => 'menu_catalog',
        'items' => [
          ['label' => 'menu_professionals', 'path' => $vBase . '/catalog/professionals/'],
          ['label' => 'menu_tariffs_treatments', 'path' => $vBase . '/catalog/treatments/'],
          ['label' => 'menu_laboratories', 'path' => $vBase . '/catalog/laboratories/'],
          ['label' => 'menu_suppliers', 'path' => $vBase . '/catalog/suppliers/'],
          ['label' => 'menu_products', 'path' => $vBase . '/catalog/products/'],
        ],
      ],
      'reports' => [
        'id' => 'reports',
        'label' => 'menu_reports',
        'items' => [
          ['label' => 'menu_report_financial_suite', 'path' => $vBase . '/reports/financial-suite/'],
          ['label' => 'menu_report_outstanding', 'path' => $vBase . '/reports/outstanding/'],
          ['label' => 'menu_report_collections', 'path' => $vBase . '/reports/collections/'],
          ['label' => 'menu_report_production', 'path' => $vBase . '/reports/production/'],
        ],
      ],
      'system' => [
        'id' => 'system',
        'label' => 'menu_system',
        'items' => array_values(array_filter([
          ['label' => 'menu_account', 'path' => $vBase . '/account/'],
          ['label' => 'menu_preferences', 'path' => $vBase . '/preferences/'],
          $vIsAdmin ? ['label' => 'menu_users', 'path' => $vBase . '/users/'] : null,
          $vIsAdmin ? ['label' => 'menu_clinic_settings', 'path' => $vBase . '/system/settings/'] : null,
          $vIsAdmin ? ['label' => 'menu_modules', 'path' => $vBase . '/system/modules/'] : null,
          $vIsAdmin ? ['label' => 'menu_audit_log', 'path' => $vBase . '/system/audit/'] : null,
        ])),
      ],
      'help' => [
        'id' => 'help',
        'label' => 'menu_help',
        'items' => [
          ['label' => 'menu_about', 'path' => $vBase . '/help/about/'],
        ],
      ],
    ];

    foreach ($pModules->mCollectMenuItems() as $dItem) {
      if (!empty($dItem['admin_only']) && !$vIsAdmin) {
        continue;
      }
      $vSection = (string)($dItem['section'] ?? 'system');
      if (!isset($dSections[$vSection])) {
        $vSection = 'system';
      }
      $dSections[$vSection]['items'][] = [
        'label' => (string)$dItem['label_key'],
        'path' => $vBase . '/modules/' . $dItem['module_id'] . '/' . ltrim((string)$dItem['path'], '/'),
      ];
    }

    return array_values($dSections);
  }
}
