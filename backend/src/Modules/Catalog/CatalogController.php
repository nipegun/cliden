<?php

declare(strict_types=1);

namespace CliDen\Modules\Catalog;

use CliDen\Core\ModuleManager;
use CliDen\Support\{Actor, Clock, DomainError};
use PDO;

final class CatalogController {
  public function __construct(private PDO $vDb, private ModuleManager $vModules) {}

  public function mHandle(Actor $pActor, string $pSubPath, string $pMethod, array $pInput): array {
    $vBase = $pActor->mDashboardBase();
    $vNow = Clock::mNowUtc();
    try {
      if ($pSubPath === 'professionals/') {
        if ($pMethod === 'POST') {
          $vFirst = trim((string)($pInput['first_name'] ?? ''));
          $vLast = trim((string)($pInput['last_name'] ?? ''));
          if ($vFirst !== '' && $vLast !== '') {
            $this->vDb->prepare(
              'INSERT INTO app_professionals (center_id, code, first_name, last_name, alias, specialty, license_number, active, created_utc, updated_utc) '
              . 'VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, ?)'
            )->execute([
              $pActor->vCenterId, trim((string)($pInput['code'] ?? '')) ?: null, $vFirst, $vLast,
              trim((string)($pInput['alias'] ?? ($vFirst . ' ' . $vLast))),
              trim((string)($pInput['specialty'] ?? '')) ?: null,
              trim((string)($pInput['license_number'] ?? '')) ?: null, $vNow, $vNow,
            ]);
          }
          return ['redirect' => $vBase . '/catalog/professionals/'];
        }
        return [
          'template' => 'catalog/professionals',
          'title' => 'menu_professionals',
          'trail' => ['menu_catalog', 'menu_professionals'],
          'data' => ['rows' => $this->vDb->query('SELECT * FROM app_professionals ORDER BY active DESC, last_name ASC')->fetchAll(PDO::FETCH_ASSOC)],
        ];
      }

      if ($pSubPath === 'treatments/') {
        if ($pMethod === 'POST') {
          $vCode = strtoupper(trim((string)($pInput['code'] ?? '')));
          $vName = trim((string)($pInput['name'] ?? ''));
          if ($vCode !== '' && $vName !== '') {
            $this->vDb->prepare(
              'INSERT INTO app_treatments (code, name, default_price, tax_rate, duration_minutes, active, created_utc, updated_utc) '
              . 'VALUES (?, ?, ?, ?, ?, 1, ?, ?) ON DUPLICATE KEY UPDATE name = VALUES(name), default_price = VALUES(default_price), updated_utc = VALUES(updated_utc)'
            )->execute([$vCode, $vName, (float)($pInput['default_price'] ?? 0), (float)($pInput['tax_rate'] ?? 0), max(5, (int)($pInput['duration_minutes'] ?? 30)), $vNow, $vNow]);
          }
          return ['redirect' => $vBase . '/catalog/treatments/'];
        }
        return [
          'template' => 'catalog/treatments',
          'title' => 'menu_tariffs_treatments',
          'trail' => ['menu_catalog', 'menu_tariffs_treatments'],
          'data' => [
            'rows' => $this->vDb->query('SELECT * FROM app_treatments ORDER BY active DESC, name ASC LIMIT 250')->fetchAll(PDO::FETCH_ASSOC),
            'tariffs' => $this->vDb->query('SELECT * FROM app_tariffs ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC),
            'currency' => $this->vModules->mGetSetting('clinic.currency', 'EUR'),
          ],
        ];
      }

      if ($pSubPath === 'laboratories/' || $pSubPath === 'suppliers/' || $pSubPath === 'products/') {
        $vKind = rtrim($pSubPath, '/');
        if ($pMethod === 'POST') {
          $vName = trim((string)($pInput['name'] ?? ''));
          if ($vName !== '') {
            if ($vKind === 'laboratories') {
              $this->vDb->prepare('INSERT INTO app_laboratories (center_id, name, tax_id, phone, email, active, created_utc, updated_utc) VALUES (?, ?, ?, ?, ?, 1, ?, ?)')
                ->execute([$pActor->vCenterId, $vName, trim((string)($pInput['tax_id'] ?? '')) ?: null, trim((string)($pInput['phone'] ?? '')) ?: null, trim((string)($pInput['email'] ?? '')) ?: null, $vNow, $vNow]);
            } elseif ($vKind === 'suppliers') {
              $this->vDb->prepare('INSERT INTO app_suppliers (center_id, name, tax_id, phone, email, active, created_utc, updated_utc) VALUES (?, ?, ?, ?, ?, 1, ?, ?)')
                ->execute([$pActor->vCenterId, $vName, trim((string)($pInput['tax_id'] ?? '')) ?: null, trim((string)($pInput['phone'] ?? '')) ?: null, trim((string)($pInput['email'] ?? '')) ?: null, $vNow, $vNow]);
            } else {
              $this->vDb->prepare('INSERT INTO app_products (center_id, code, name, stock_qty, min_stock, unit_cost, active, created_utc, updated_utc) VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?)')
                ->execute([$pActor->vCenterId, trim((string)($pInput['code'] ?? ('P' . time()))), $vName, (float)($pInput['stock_qty'] ?? 0), (float)($pInput['min_stock'] ?? 0), (float)($pInput['unit_cost'] ?? 0), $vNow, $vNow]);
            }
          }
          return ['redirect' => $vBase . '/catalog/' . $vKind . '/'];
        }
        $vTable = $vKind === 'laboratories' ? 'app_laboratories' : ($vKind === 'suppliers' ? 'app_suppliers' : 'app_products');
        return [
          'template' => 'catalog/directory',
          'title' => 'menu_' . $vKind,
          'trail' => ['menu_catalog', 'menu_' . $vKind],
          'data' => ['kind' => $vKind, 'rows' => $this->vDb->query('SELECT * FROM ' . $vTable . ' ORDER BY active DESC, name ASC LIMIT 200')->fetchAll(PDO::FETCH_ASSOC)],
        ];
      }

      throw new DomainError('not_found', [], 404);
    } catch (\Throwable $vError) {
      throw $vError;
    } finally {
    }
  }
}
