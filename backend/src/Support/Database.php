<?php

declare(strict_types=1);

namespace CliDen\Support;

use PDO;

final class Database {
  public static function mConnect(array $pConfig): PDO {
    try {
      $vCharset = (string)($pConfig['charset'] ?? 'utf8mb4');
      if (!empty($pConfig['unix_socket'])) {
        $vDsn = 'mysql:unix_socket=' . $pConfig['unix_socket'] . ';dbname=' . $pConfig['database'] . ';charset=' . $vCharset;
      } else {
        $vHost = (string)($pConfig['host'] ?? '127.0.0.1');
        $vPort = (int)($pConfig['port'] ?? 3306);
        $vDsn = 'mysql:host=' . $vHost . ';port=' . $vPort . ';dbname=' . $pConfig['database'] . ';charset=' . $vCharset;
      }
      return new PDO(
        $vDsn,
        (string)$pConfig['username'],
        (string)$pConfig['password'],
        [
          PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
          PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
          PDO::ATTR_EMULATE_PREPARES => false,
        ]
      );
    } catch (\Throwable $vError) {
      throw new DomainError('database_connection_failed', ['detail' => $vError->getMessage()], 500);
    } finally {
    }
  }

  public static function mLoadConfig(string $pRoot): array {
    $lCandidates = [
      getenv('CLIDEN_DB_CONFIG') ?: '',
      rtrim($pRoot, '/') . '/backend/config/database.local.php',
      '/opt/cliden/webapp/backend/config/database.local.php',
    ];
    try {
      foreach ($lCandidates as $vFile) {
        if ($vFile !== '' && is_file($vFile)) {
          $dConfig = require $vFile;
          if (is_array($dConfig)) {
            return $dConfig;
          }
        }
      }
      throw new DomainError('database_config_missing', [], 500);
    } catch (\Throwable $vError) {
      throw $vError;
    } finally {
    }
  }
}
