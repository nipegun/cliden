<?php

declare(strict_types=1);

namespace CliDen\Core;

use CliDen\Modules\Appointments\AppointmentController;
use CliDen\Modules\Auth\AuthService;
use CliDen\Modules\Billing\BillingController;
use CliDen\Modules\Budgets\BudgetController;
use CliDen\Modules\Catalog\CatalogController;
use CliDen\Modules\Clinical\ClinicalController;
use CliDen\Modules\Dashboard\DashboardController;
use CliDen\Modules\Patients\PatientController;
use CliDen\Modules\Reports\ReportController;
use CliDen\Modules\System\SystemController;
use CliDen\Support\{Actor, Csrf, Database, DomainError, Translator, Version};
use PDO;

final class Application {
  private PDO $vDb;
  private ModuleManager $vModules;
  private Translator $vTranslator;

  public function __construct(private string $vRoot) {
    $dConfig = Database::mLoadConfig($vRoot);
    $this->vDb = Database::mConnect($dConfig);
    $this->vModules = new ModuleManager($this->vDb, $vRoot);
    $this->vModules->mBootEnabledModules();
    $this->vTranslator = new Translator($vRoot);
  }

  public function mRun(): void {
    $this->mStartSession();
    $vMethod = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    $vUri = (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    $vPath = '/' . ltrim($vUri, '/');
    if ($vPath !== '/' && !str_ends_with($vPath, '/')) {
      header('Location: ' . $vPath . '/', true, 302);
      return;
    }
    $dQuery = $_GET;
    $dInput = $_POST;
    $dFiles = $_FILES;

    $vAuth = new AuthService($this->vDb);
    $vActor = $vAuth->mCurrentActor();
    $vDefaultLocale = $this->vModules->mGetSetting('clinic.default_locale', 'en-US');
    $this->vTranslator->mSetLocale($vActor ? $vActor->vLocale : $vDefaultLocale);

    try {
      if ($vMethod === 'POST' && !Csrf::mVerify(isset($dInput['csrf']) ? (string)$dInput['csrf'] : null)) {
        throw new DomainError('csrf_invalid', [], 403);
      }

      if ($vPath === '/auth/login/' || $vPath === '/login/') {
        if ($vActor !== null) {
          header('Location: ' . $vActor->mDashboardBase() . '/', true, 302);
          return;
        }
        $vErr = null;
        if ($vMethod === 'POST') {
          try {
            $vLogged = $vAuth->mAttemptLogin((string)($dInput['username'] ?? ''), (string)($dInput['password'] ?? ''));
            $vNext = (string)($_SESSION['cliden_return'] ?? '');
            unset($_SESSION['cliden_return']);
            if ($vNext === '' || !str_starts_with($vNext, '/')) {
              $vNext = $vLogged->mDashboardBase() . '/';
            }
            header('Location: ' . $vNext, true, 302);
            return;
          } catch (DomainError $vFail) {
            $vErr = $vFail->vMessageKey;
          }
        }
        $this->mRenderLogin($vErr);
        return;
      }

      if ($vPath === '/auth/logout/') {
        if ($vMethod === 'POST') {
          $vAuth->mLogout($vActor);
        }
        header('Location: /auth/login/', true, 302);
        return;
      }

      if ($vActor === null) {
        if ($vPath !== '/') {
          $_SESSION['cliden_return'] = $vPath . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');
        }
        header('Location: /auth/login/', true, 302);
        return;
      }

      if ($vPath === '/') {
        header('Location: ' . $vActor->mDashboardBase() . '/', true, 302);
        return;
      }

      $vBase = $vActor->mDashboardBase();
      if (str_starts_with($vPath, '/admin/dashboard/') && !$vActor->mIsAdmin()) {
        throw new DomainError('forbidden', [], 403);
      }
      if (!str_starts_with($vPath, $vBase . '/')) {
        header('Location: ' . $vBase . '/', true, 302);
        return;
      }

      $vRel = substr($vPath, strlen($vBase . '/'));
      $dResp = $this->mDispatch($vActor, $vRel, $vMethod, $dQuery, $dInput, $dFiles);

      if (!empty($dResp['redirect'])) {
        header('Location: ' . (string)$dResp['redirect'], true, 302);
        return;
      }
      if (!empty($dResp['download'])) {
        $dDl = $dResp['download'];
        header('Content-Type: ' . (string)($dDl['type'] ?? 'text/tab-separated-values; charset=UTF-8'));
        header('Content-Disposition: attachment; filename="' . basename((string)$dDl['name']) . '"');
        echo (string)$dDl['content'];
        return;
      }
      $this->mRenderPage($vActor, $dResp, $vPath);
    } catch (DomainError $vErr) {
      http_response_code($vErr->vStatus);
      $this->mRenderError($vActor, $vErr->vMessageKey, $vErr->vStatus);
    } catch (\Throwable $vFatal) {
      http_response_code(500);
      $this->mRenderError($vActor, 'unexpected_error', 500);
    } finally {
    }
  }

  private function mDispatch(Actor $pActor, string $pRel, string $pMethod, array $pQuery, array $pInput, array $pFiles): array {
    $vBase = $pActor->mDashboardBase();

    if ($pRel === '') {
      return (new DashboardController($this->vDb, $this->vModules))->mShow($pActor);
    }

    if (preg_match('#^patients/([1-9][0-9]*)/clinical/(.*)$#', $pRel, $lClin)) {
      return (new ClinicalController($this->vDb, $this->vModules))->mHandle($pActor, (int)$lClin[1], $lClin[2], $pMethod, $pQuery, $pInput);
    }
    if (preg_match('#^patients/([1-9][0-9]*)/budgets/(.*)$#', $pRel, $lBud)) {
      return (new BudgetController($this->vDb, $this->vModules))->mHandlePatient($pActor, (int)$lBud[1], $lBud[2], $pMethod, $pQuery, $pInput);
    }
    if (preg_match('#^patients/([1-9][0-9]*)/billing/$#', $pRel, $lBill)) {
      return (new BillingController($this->vDb, $this->vModules))->mHandlePatient($pActor, (int)$lBill[1], $pMethod, $pInput);
    }
    if (str_starts_with($pRel, 'patients/')) {
      return (new PatientController($this->vDb, $this->vModules))->mHandle($pActor, substr($pRel, strlen('patients/')), $pMethod, $pQuery, $pInput);
    }
    if (str_starts_with($pRel, 'appointments/')) {
      return (new AppointmentController($this->vDb, $this->vModules))->mHandle($pActor, substr($pRel, strlen('appointments/')), $pMethod, $pQuery, $pInput);
    }
    if (str_starts_with($pRel, 'budgets/')) {
      return (new BudgetController($this->vDb, $this->vModules))->mHandleGlobal($pActor, substr($pRel, strlen('budgets/')), $pMethod, $pQuery, $pInput);
    }
    if (str_starts_with($pRel, 'billing/')) {
      return (new BillingController($this->vDb, $this->vModules))->mHandleGlobal($pActor, substr($pRel, strlen('billing/')), $pMethod, $pQuery, $pInput);
    }
    if ($pRel === 'recalls/') {
      $ldRows = $this->vDb->query(
        'SELECT r.*, p.record_number, TRIM(CONCAT(p.first_name, " ", p.last_name)) AS patient_name '
        . 'FROM app_recalls r JOIN app_patients p ON p.id = r.patient_id ORDER BY r.status ASC, r.scheduled_date DESC LIMIT 100'
      )->fetchAll(PDO::FETCH_ASSOC);
      return ['template' => 'patients/recalls-global', 'title' => 'menu_recalls', 'trail' => ['menu_administration', 'menu_recalls'], 'data' => ['rows' => $ldRows]];
    }
    if ($pRel === 'lab-shipments/') {
      $ldRows = $this->vDb->query(
        'SELECT s.*, l.name AS lab_name, p.record_number, TRIM(CONCAT(p.first_name, " ", p.last_name)) AS patient_name '
        . 'FROM app_lab_shipments s LEFT JOIN app_laboratories l ON l.id = s.laboratory_id '
        . 'JOIN app_patients p ON p.id = s.patient_id ORDER BY s.requested_date DESC, s.id DESC LIMIT 100'
      )->fetchAll(PDO::FETCH_ASSOC);
      return ['template' => 'patients/lab-shipments-global', 'title' => 'menu_lab_shipments', 'trail' => ['menu_administration', 'menu_lab_shipments'], 'data' => ['rows' => $ldRows]];
    }
    if (str_starts_with($pRel, 'catalog/')) {
      return (new CatalogController($this->vDb, $this->vModules))->mHandle($pActor, substr($pRel, strlen('catalog/')), $pMethod, $pInput);
    }
    if (str_starts_with($pRel, 'reports/')) {
      return (new ReportController($this->vDb, $this->vModules))->mHandle($pActor, substr($pRel, strlen('reports/')), $pQuery);
    }

    $vSys = new SystemController($this->vDb, $this->vModules, $this->vTranslator);
    if ($pRel === 'account/') return $vSys->mAccount($pActor, $pMethod, $pInput);
    if ($pRel === 'preferences/') return $vSys->mPreferences($pActor, $pMethod, $pInput);
    if ($pRel === 'users/') return $vSys->mUsers($pActor, $pMethod, $pInput);
    if ($pRel === 'system/settings/') return $vSys->mSettings($pActor, $pMethod, $pInput);
    if ($pRel === 'system/modules/') return $vSys->mModules($pActor, $pMethod, $pInput);
    if ($pRel === 'system/audit/') return $vSys->mAuditLog($pActor);
    if ($pRel === 'help/about/') return $vSys->mAbout($pActor);

    if (preg_match('#^modules/([A-Za-z0-9-]+)/?(.*)$#', $pRel, $lMod)) {
      $dModResp = $this->vModules->mDispatchRoute($pActor, $lMod[1], $lMod[2], $pMethod, $pQuery, $pInput, $pFiles, $vBase);
      if ($dModResp !== null) {
        return $dModResp;
      }
    }

    throw new DomainError('not_found', [], 404);
  }

  private function mRenderLogin(?string $pError): void {
    $vTranslator = $this->vTranslator;
    $vRoot = $this->vRoot;
    $vError = $pError;
    require $vRoot . '/frontend/views/auth/login.php';
  }

  private function mRenderPage(Actor $pActor, array $pResponse, string $pCurrentPath): void {
    $vTranslator = $this->vTranslator;
    $vRoot = $this->vRoot;
    $vActor = $pActor;
    $vBase = $pActor->mDashboardBase();
    $vCurrentPath = $pCurrentPath;
    $lMenu = MenuRegistry::mBuild($pActor, $this->vModules);
    $vTitle = $vTranslator->mTranslate((string)($pResponse['title'] ?? 'app_name'));
    $lTrail = $pResponse['trail'] ?? [];
    $dData = $pResponse['data'] ?? [];
    $vTemplateFile = !empty($pResponse['absolute_template'])
      ? (string)$pResponse['absolute_template']
      : $vRoot . '/frontend/views/' . (string)$pResponse['template'] . '.php';
    $vVersion = Version::cVersion;
    require $vRoot . '/frontend/views/layout/shell.php';
  }

  private function mRenderError(?Actor $pActor, string $pKey, int $pStatus): void {
    $vTranslator = $this->vTranslator;
    $vRoot = $this->vRoot;
    $vErrorKey = $pKey;
    $vStatus = $pStatus;
    $vHome = $pActor ? ($pActor->mDashboardBase() . '/') : '/auth/login/';
    require $vRoot . '/frontend/views/layout/error.php';
  }

  private function mStartSession(): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
      return;
    }
    $vSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_name('CLIDENSESSID');
    session_set_cookie_params([
      'lifetime' => 0,
      'path' => '/',
      'secure' => $vSecure,
      'httponly' => true,
      'samesite' => 'Lax',
    ]);
    session_start();
  }
}
