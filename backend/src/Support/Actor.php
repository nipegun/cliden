<?php

declare(strict_types=1);

namespace CliDen\Support;

final class Actor {
  public function __construct(
    public readonly int $vId,
    public readonly string $vUsername,
    public readonly string $vDisplayName,
    public readonly string $vRole,
    public readonly int $vCenterId,
    public readonly string $vLocale,
    public readonly string $vTheme
  ) {}

  public function mIsAdmin(): bool {
    return $this->vRole === 'admin';
  }

  public function mDashboardBase(): string {
    return $this->mIsAdmin() ? '/admin/dashboard' : '/user/dashboard';
  }
}
