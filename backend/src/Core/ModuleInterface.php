<?php

declare(strict_types=1);

namespace CliDen\Core;

use CliDen\Support\Actor;
use PDO;

interface ModuleInterface {
  public function mId(): string;

  /** @return array<int, array{section:string, label_key:string, path:string, admin_only:bool}> */
  public function mMenuItems(): array;

  /** @return array<string, mixed>|null Returns null if path is not handled by this module */
  public function mHandleRoute(
    PDO $pDb,
    Actor $pActor,
    string $pSubPath,
    string $pMethod,
    array $pQuery,
    array $pInput,
    array $pFiles,
    string $pBase,
    string $pModuleDir
  ): ?array;

  /** Optional tax/national ID validation hook for country modules */
  public function mValidateTaxId(string $pValue): ?bool;
}
