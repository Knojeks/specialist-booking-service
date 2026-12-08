<?php

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

$started = hrtime(true);

require '/var/www/html/vendor/autoload.php';

$autoloaded = hrtime(true);

$app = require '/var/www/html/bootstrap/app.php';

$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$bootstrapped = hrtime(true);

$queryCount = 0;
$queryTime = 0.0;
$queries = [];

$connectionStarted = hrtime(true);
DB::connection()->getPdo();
$connected = hrtime(true);

DB::listen(function (QueryExecuted $query) use (
    &$queryCount,
    &$queryTime,
    &$queries,
): void {
    $queryCount++;
    $queryTime += $query->time;

    $queries[] = [
        'sql' => $query->sql,
        'ms' => $query->time,
    ];
});

$request = Request::create(
    'http://localhost:8001/doctors/1/schedule?date=2026-12-09',
);

$response = $kernel->handle($request);

$handled = hrtime(true);

$milliseconds = static fn (int $end, int $start): float => round(($end - $start) / 1_000_000, 3);

echo json_encode([
    'status' => $response->getStatusCode(),
    'autoload_ms' => $milliseconds($autoloaded, $started),
    'bootstrap_ms' => $milliseconds($bootstrapped, $autoloaded),
    'connect_ms' => $milliseconds($connected, $connectionStarted),
    'handle_ms' => $milliseconds($handled, $connected),
    'sql_count' => $queryCount,
    'sql_ms' => round($queryTime, 3),
    'queries' => $queries,
    'total_ms' => $milliseconds($handled, $started),
], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;
