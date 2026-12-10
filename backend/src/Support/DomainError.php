<?php

declare(strict_types=1);

namespace CliDen\Support;

use RuntimeException;

final class DomainError extends RuntimeException {
  public function __construct(
    public readonly string $vMessageKey,
    public readonly array $dContext = [],
    public readonly int $vStatus = 422
  ) {
    parent::__construct($pMessage = $vMessageKey, $vStatus);
  }
}
