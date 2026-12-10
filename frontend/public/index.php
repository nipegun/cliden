<?php

declare(strict_types=1);

$vRoot = dirname(__DIR__, 2);
require_once $vRoot . '/backend/src/Support/Autoloader.php';

\CliDen\Support\Autoloader::mRegister($vRoot);

$vApp = new \CliDen\Core\Application($vRoot);
$vApp->mRun();
