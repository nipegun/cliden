<?php

declare(strict_types=1);

use CliDen\Support\{Clock, Csrf, Translator};

function fEscape(mixed $pValue): string {
  return htmlspecialchars((string)($pValue ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function fCsrfField(): string {
  return '<input type="hidden" name="csrf" value="' . fEscape(Csrf::mToken()) . '">';
}

function fDateDisp(?string $pUtc): string {
  return Clock::mDisplayUtc($pUtc);
}

function fMoney(mixed $pAmount, string $pCurrency = 'EUR'): string {
  return number_format((float)$pAmount, 2, '.', ',') . ' ' . $pCurrency;
}
