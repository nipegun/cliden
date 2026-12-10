<?php

declare(strict_types=1);

namespace CliDen\Support;

use DateTimeImmutable;
use DateTimeZone;

final class Clock {
  public static function mNowUtc(): string {
    try {
      $vNow = new DateTimeImmutable('now', new DateTimeZone('UTC'));
      return $vNow->format('Y-m-d@H-i-s.v');
    } catch (\Throwable $vError) {
      return gmdate('Y-m-d@H-i-s') . '.000';
    } finally {
    }
  }

  public static function mTodayUtc(): string {
    try {
      $vNow = new DateTimeImmutable('now', new DateTimeZone('UTC'));
      return $vNow->format('Y-m-d');
    } catch (\Throwable $vError) {
      return gmdate('Y-m-d');
    } finally {
    }
  }

  public static function mDisplayUtc(?string $pStored): string {
    if ($pStored === null || trim($pStored) === '') {
      return '—';
    }
    $vTrim = trim($pStored);
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})@(\d{2})-(\d{2})-(\d{2})\.(\d{3})$/', $vTrim, $lParts)) {
      return $lParts[1] . '/' . $lParts[2] . '/' . $lParts[3] . '@' . $lParts[4] . ':' . $lParts[5] . ':' . $lParts[6] . '.' . $lParts[7];
    }
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $vTrim, $lParts)) {
      return $lParts[1] . '/' . $lParts[2] . '/' . $lParts[3];
    }
    return $vTrim;
  }
}
