<?php

declare(strict_types=1);

namespace CliDen\Support;

final class Translator {
  private array $dCatalog = [];
  private array $dFallback = [];
  private array $dAvailableLocales = [];
  private string $vLocale = 'en-US';

  public function __construct(private string $vRoot) {
    $this->mDiscoverLocales();
    $this->dFallback = $this->mLoadLocaleDict('en-US');
    $this->dCatalog = $this->dFallback;
  }

  public function mSetLocale(string $pLocale): void {
    $this->mDiscoverLocales();
    $vSelected = isset($this->dAvailableLocales[$pLocale]) ? $pLocale : 'en-US';
    $this->vLocale = $vSelected;
    $this->dCatalog = array_merge($this->dFallback, $this->mLoadLocaleDict($vSelected));
  }

  public function mLocale(): string {
    return $this->vLocale;
  }

  public function mAvailableLocales(): array {
    $this->mDiscoverLocales();
    $aLocales = array_keys($this->dAvailableLocales);
    sort($aLocales);
    return $aLocales;
  }

  public function mTranslate(string $pKey, array $pParams = []): string {
    $vText = $this->dCatalog[$pKey] ?? $this->dFallback[$pKey] ?? $pKey;
    foreach ($pParams as $vName => $vVal) {
      $vText = str_replace('{' . $vName . '}', (string)$vVal, $vText);
    }
    return $vText;
  }

  private function mDiscoverLocales(): void {
    try {
      $this->dAvailableLocales = [];
      $lDirs = [rtrim($this->vRoot, '/') . '/frontend/locales'];
      $vModDir = rtrim($this->vRoot, '/') . '/modules';
      if (is_dir($vModDir)) {
        foreach (scandir($vModDir) ?: [] as $vEntry) {
          if ($vEntry === '.' || $vEntry === '..') {
            continue;
          }
          $vLocDir = $vModDir . '/' . $vEntry . '/locales';
          if (is_dir($vLocDir)) {
            $lDirs[] = $vLocDir;
          }
        }
      }
      foreach ($lDirs as $vDir) {
        if (!is_dir($vDir)) {
          continue;
        }
        foreach (glob($vDir . '/*.json') ?: [] as $vFile) {
          $vCode = basename($vFile, '.json');
          $this->dAvailableLocales[$vCode][] = $vFile;
        }
      }
    } catch (\Throwable $vError) {
      $this->dAvailableLocales = ['en-US' => [rtrim($this->vRoot, '/') . '/frontend/locales/en-US.json']];
    } finally {
    }
  }

  private function mLoadLocaleDict(string $pLocale): array {
    $dMerged = [];
    try {
      foreach ($this->dAvailableLocales[$pLocale] ?? [] as $vFile) {
        if (!is_file($vFile)) {
          continue;
        }
        $dJson = json_decode((string)file_get_contents($vFile), true);
        if (!is_array($dJson)) {
          continue;
        }
        $dWeb = isset($dJson['web']) && is_array($dJson['web']) ? $dJson['web'] : $dJson;
        foreach ($dWeb as $vK => $vV) {
          if (is_string($vV)) {
            $dMerged[(string)$vK] = $vV;
          }
        }
      }
    } catch (\Throwable $vError) {
      return $dMerged;
    } finally {
    }
    return $dMerged;
  }
}
