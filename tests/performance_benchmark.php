<?php

/**
 * Repeatable, read-heavy application benchmark. Run only on the disposable CI database.
 * This script inserts synthetic rows and intentionally does not delete them.
 */

require __DIR__.'/../vendor/autoload.php';

use App\Domain\Orders\PlaceOrder;
use App\Enums\OrderPaymentCondition;
use App\Enums\OrderPaymentStatus;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Filament\Widgets\StoreOverview;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

if (getenv('APP_ENV') !== 'testing' || ! preg_match('/_(ci|test)$/', (string) getenv('DB_DATABASE'))) {
    fwrite(STDERR, "Refusing benchmark outside an isolated test database.\n");
    exit(1);
}

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(ConsoleKernel::class)->bootstrap();

if (($argv[1] ?? null) === '--worker') {
    $kernel = $app->make(HttpKernel::class);
    $current = null;
    DB::listen(function ($query) use (&$current): void {
        if ($current !== null) {
            $current['queries']++;
            $current['db_ms'] += $query->time;
        }
    });
    $samples = [];
    for ($i = 0; $i < (int) ($argv[3] ?? 12); $i++) {
        $samples[] = sample($kernel, (string) ($argv[2] ?? '/catalog'));
    }
    echo json_encode($samples, JSON_THROW_ON_ERROR);
    exit(0);
}

$tag = 'bench'.strtolower(Str::random(8));
$now = now('UTC');
$category = DB::table('categories')->insertGetId(['name' => 'Benchmark category', 'slug' => $tag]);
$color = DB::table('colors')->insertGetId(['name' => $tag]);
$size = DB::table('sizes')->insertGetId(['name' => $tag]);
$variants = [];
$slugs = [];

for ($i = 0; $i < 400; $i++) {
    $product = DB::table('products')->insertGetId([
        'category_id' => $category, 'name' => 'Benchmark coat '.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
        'slug' => $tag.'-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT), 'article' => $tag.'-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
        'base_price' => '100000.00', 'is_active' => true, 'is_published' => true,
    ]);
    $slugs[] = $tag.'-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT);
    $productColor = DB::table('product_colors')->insertGetId(['product_id' => $product, 'color_id' => $color]);
    $variant = DB::table('product_variants')->insertGetId([
        'product_color_id' => $productColor, 'size_id' => $size, 'sku' => $tag.'-sku-'.$i,
        'barcode' => $tag.'-bar-'.$i, 'is_active' => true,
    ]);
    DB::table('product_variants')->where('id', $variant)->update(['pool_variant_id' => $variant]);
    DB::table('inventory')->insert(['product_variant_id' => $variant, 'quantity' => 1000, 'average_cost' => '40000.000000']);
    $variants[] = $variant;
}

$orderRows = [];
for ($i = 0; $i < 3000; $i++) {
    $soldAt = $i % 2 ? $now->copy()->subMonth() : $now;
    $orderRows[] = [
        'uuid' => hex2bin(str_replace('-', '', (string) Str::uuid())), 'order_number' => strtoupper($tag).'-'.$i,
        'source' => $i % 2 ? OrderSource::Website->value : OrderSource::Pos->value,
        'status' => OrderStatus::Completed->value, 'payment_condition' => OrderPaymentCondition::InStore->value,
        'payment_status' => OrderPaymentStatus::Paid->value, 'subtotal' => '100000.00', 'discount_total' => '0.00',
        'total' => '100000.00', 'sold_at' => $soldAt, 'occurred_at' => $soldAt,
    ];
}
foreach (array_chunk($orderRows, 150) as $chunk) {
    DB::table('orders')->insert($chunk);
}
$orderIds = DB::table('orders')->where('order_number', 'like', strtoupper($tag).'-%')->pluck('id', 'order_number');
$itemRows = [];
$paymentRows = [];
for ($i = 0; $i < 3000; $i++) {
    $orderId = $orderIds[strtoupper($tag).'-'.$i];
    $variant = $variants[$i % count($variants)];
    $itemRows[] = [
        'order_id' => $orderId, 'line_number' => 1, 'product_variant_id' => $variant,
        'product_name' => 'Benchmark coat', 'color_name' => $tag, 'size_name' => $tag, 'sku' => $tag.'-sku-'.($i % count($variants)),
        'quantity' => 1, 'unit_price' => '100000.00', 'unit_cost' => '40000.000000', 'discount_amount' => '0.00', 'total' => '100000.00',
    ];
    $paymentRows[] = [
        'uuid' => hex2bin(str_replace('-', '', (string) Str::uuid())), 'order_id' => $orderId,
        'method' => $i % 2 ? PaymentMethod::Card->value : PaymentMethod::Cash->value,
        'amount' => '100000.00', 'status' => PaymentStatus::Succeeded->value, 'paid_at' => $orderRows[$i]['sold_at'],
    ];
}
foreach (array_chunk($itemRows, 150) as $chunk) {
    DB::table('order_items')->insert($chunk);
}
foreach (array_chunk($paymentRows, 150) as $chunk) {
    DB::table('payments')->insert($chunk);
}

$manager = User::factory()->create(['password' => 'Bench-Only-Password-42!']);
$manager->assignRole('super_admin');
$kernel = $app->make(HttpKernel::class);
$current = null;
DB::listen(function ($query) use (&$current): void {
    if ($current !== null) {
        $current['queries']++;
        $current['db_ms'] += $query->time;
        $current['slow'][] = ['ms' => round($query->time, 2), 'sql' => substr($query->sql, 0, 160)];
    }
});

function sample(HttpKernel $kernel, string $path, ?User $user = null): array
{
    global $current;
    if ($user) {
        Auth::guard('web')->setUser($user);
    }
    $request = Request::create($path, 'GET');
    $current = ['queries' => 0, 'db_ms' => 0.0, 'slow' => []];
    $start = hrtime(true);
    $response = $kernel->handle($request);
    $kernel->terminate($request, $response);
    $elapsed = (hrtime(true) - $start) / 1e6;
    usort($current['slow'], fn ($a, $b) => $b['ms'] <=> $a['ms']);
    $current['slow'] = array_slice($current['slow'], 0, 3);
    $result = $current + ['status' => $response->getStatusCode(), 'ms' => round($elapsed, 2)];
    $current = null;

    return $result;
}

$paths = [
    'home' => '/', 'catalog' => '/catalog', 'search' => '/catalog?q=Benchmark',
    'category_filter' => '/catalog?category='.$category, 'price_sort' => '/catalog?sort=low',
    'product' => '/products/'.$slugs[0], 'cart' => '/cart',
    'admin_products' => '/admin/catalog/products', 'cashier_form' => '/admin/sales/create',
    'dashboard' => '/admin', 'reports' => '/admin/management-reports',
];
$results = [];
foreach ($paths as $name => $path) {
    $samples = [];
    for ($i = 0; $i < 6; $i++) {
        $samples[] = sample($kernel, $path, str_starts_with($name, 'admin_') || in_array($name, ['cashier_form', 'dashboard'], true) ? $manager : null);
    }
    $times = array_column($samples, 'ms');
    sort($times);
    $results[$name] = [
        'status' => $samples[0]['status'], 'p50_ms' => $times[2], 'p95_ms' => $times[5],
        'queries' => $samples[5]['queries'], 'db_ms' => round($samples[5]['db_ms'], 2),
        'slow' => $samples[5]['slow'],
    ];
}

// Filament loads dashboard widgets separately; the GET /admin shell alone is not
// a valid measurement of its reporting queries.
Filament::setCurrentPanel(Filament::getPanel('admin'));
Auth::guard('web')->setUser($manager);
$widget = app(StoreOverview::class);
$viewData = new ReflectionMethod(StoreOverview::class, 'getViewData');
$widgetSamples = [];
for ($i = 0; $i < 6; $i++) {
    $current = ['queries' => 0, 'db_ms' => 0.0, 'slow' => []];
    $start = hrtime(true);
    $viewData->invoke($widget);
    $ms = round((hrtime(true) - $start) / 1e6, 2);
    $widgetSamples[] = ['ms' => $ms, 'queries' => $current['queries'], 'db_ms' => $current['db_ms']];
    $current = null;
}
$times = array_column($widgetSamples, 'ms');
sort($times);
$results['dashboard_widget'] = [
    'p50_ms' => $times[2], 'p95_ms' => $times[5],
    'queries' => $widgetSamples[5]['queries'], 'db_ms' => round($widgetSamples[5]['db_ms'], 2),
];

$checkoutTimes = [];
for ($i = 0; $i < 10; $i++) {
    $token = Str::random(64);
    $cart = DB::table('carts')->insertGetId(['session_token' => $token]);
    DB::table('cart_items')->insert(['cart_id' => $cart, 'product_variant_id' => $variants[$i], 'quantity' => 1]);
    $start = hrtime(true);
    app(PlaceOrder::class)->checkout($token, [
        'recipient_name' => 'Benchmark customer', 'phone' => '+998900000000',
        'region' => 'Benchmark', 'district' => 'Benchmark', 'address' => 'Benchmark address',
    ]);
    $checkoutTimes[] = round((hrtime(true) - $start) / 1e6, 2);
}
sort($checkoutTimes);
$results['checkout_service'] = ['p50_ms' => $checkoutTimes[4], 'p95_ms' => $checkoutTimes[9]];

// The cashier's searchable select runs the same indexed barcode lookup in the HTTP form.
$lookupTimes = [];
for ($i = 0; $i < 20; $i++) {
    $start = hrtime(true);
    DB::table('product_variants')->where('barcode', $tag.'-bar-'.$i)->first();
    $lookupTimes[] = round((hrtime(true) - $start) / 1e6, 2);
}
sort($lookupTimes);
$results['cashier_barcode_query'] = ['p50_ms' => $lookupTimes[9], 'p95_ms' => $lookupTimes[18]];

$workers = [];
for ($i = 0; $i < 4; $i++) {
    $process = proc_open([PHP_BINARY, __FILE__, '--worker', '/catalog?q=Benchmark', '12'],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, dirname(__DIR__));
    if (! is_resource($process)) {
        throw new RuntimeException('Could not start benchmark worker.');
    }
    fclose($pipes[0]);
    $workers[] = [$process, $pipes];
}
$parallel = [];
foreach ($workers as [$process, $pipes]) {
    $data = stream_get_contents($pipes[1]);
    $errors = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    if (proc_close($process) !== 0) {
        throw new RuntimeException('Benchmark worker failed: '.$errors);
    }
    array_push($parallel, ...json_decode($data, true, flags: JSON_THROW_ON_ERROR));
}
$parallelTimes = array_column($parallel, 'ms');
sort($parallelTimes);
$results['parallel_catalog_search'] = [
    'workers' => 4, 'requests' => count($parallel), 'p50_ms' => $parallelTimes[23],
    'p95_ms' => $parallelTimes[(int) ceil(count($parallel) * 0.95) - 1],
    'errors' => count(array_filter($parallel, fn ($sample) => $sample['status'] !== 200)),
    'db_queries' => array_sum(array_column($parallel, 'queries')),
    'db_ms_total' => round(array_sum(array_column($parallel, 'db_ms')), 2),
];

$report = [
    'environment' => 'disposable MySQL 8.4 CI database', 'commit' => trim((string) shell_exec('git rev-parse --short HEAD')),
    'cpu_count' => (int) trim((string) shell_exec('nproc')), 'memory_kb' => (int) (preg_match('/MemTotal:\s+(\d+)/', file_get_contents('/proc/meminfo'), $m) ? $m[1] : 0),
    'runner' => getenv('RUNNER_OS').' / '.getenv('RUNNER_ARCH'),
    'fixture' => ['products' => 400, 'variants' => 400, 'orders' => 3000, 'payments' => 3000],
    'requests' => $results,
];
echo json_encode($report, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;
foreach ($results as $name => $entry) {
    if (isset($entry['status']) && $entry['status'] !== 200) {
        fwrite(STDERR, "Benchmark route {$name} returned {$entry['status']}.\n");
        exit(1);
    }
}
if ($results['parallel_catalog_search']['errors'] > 0) {
    fwrite(STDERR, "Parallel catalog search returned an HTTP error.\n");
    exit(1);
}
