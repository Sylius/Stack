<?php

/*
 * This file is part of the Sylius package.
 *
 * (c) Sylius Sp. z o.o.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

use Symfony\Component\ErrorHandler\Debug;
use Symfony\Component\HttpFoundation\Request;
use TestApplication\Sylius\ShowUi\Kernel;

require __DIR__ . '/../../../../vendor/autoload.php';

$env = $_SERVER['APP_ENV'] ?? $_ENV['APP_ENV'] ?? 'dev';
$debug = (bool) ($_SERVER['APP_DEBUG'] ?? $_ENV['APP_DEBUG'] ?? 'prod' !== $env);

if ($debug) {
    umask(0000);
    Debug::enable();
}

$request = Request::createFromGlobals();
$kernel = new Kernel($env, $debug, Kernel::getThemeForPath($request->getPathInfo()));
$response = $kernel->handle($request);
$response->send();
$kernel->terminate($request, $response);
