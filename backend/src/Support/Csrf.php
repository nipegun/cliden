<?php

declare(strict_types=1);

namespace CliDen\Support;

final class Csrf {
  public static function mToken(): string {
    try {
      if (empty($_SESSION['cliden_csrf']) || !is_string($_SESSION['cliden_csrf'])) {
        $_SESSION['cliden_csrf'] = bin2hex(random_bytes(32));
      }
      return $_SESSION['cliden_csrf'];
    } catch (\Throwable $vError) {
      throw new DomainError('csrf_generation_failed', [], 500);
    } finally {
    }
  }

  public static function mVerify(?string $pProvided): bool {
    try {
      if ($pProvided === null || $pProvided === '' || empty($_SESSION['cliden_csrf'])) {
        return false;
      }
      return hash_equals((string)$_SESSION['cliden_csrf'], $pProvided);
    } catch (\Throwable $vError) {
      return false;
    } finally {
    }
  }
}
