<?php

declare(strict_types=1);

namespace CliDen\Support;

final class Autoloader {
  private static array $dPrefixes = [];

  public static function mRegister(string $pRoot): void {
    self::$dPrefixes['CliDen\\'] = rtrim($pRoot, '/') . '/backend/src/';
    spl_autoload_register([self::class, 'mLoad']);
  }

  public static function mAddNamespace(string $pPrefix, string $pDirectory): void {
    self::$dPrefixes[trim($pPrefix, '\\') . '\\'] = rtrim($pDirectory, '/') . '/';
  }

  public static function mLoad(string $pClass): void {
    try {
      foreach (self::$dPrefixes as $vPrefix => $vBaseDir) {
        if (!str_starts_with($pClass, $vPrefix)) {
          continue;
        }
        $vRelative = substr($pClass, strlen($vPrefix));
        $vPath = $vBaseDir . str_replace('\\', '/', $vRelative) . '.php';
        if (is_file($vPath)) {
          require_once $vPath;
          return;
        }
      }
    } catch (\Throwable $vError) {
      throw $vError;
    } finally {
    }
  }
}
