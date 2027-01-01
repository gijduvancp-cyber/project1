<?php

/**
 * Actual parallel checkout versus cashier posting on the disposable CI database.
 */

require __DIR__.'/../vendor/autoload.php';

use App\Domain\Inventory\ReceiveNewProduct;
use App\Domain\Orders\PlaceOrder;
use App\Enums\StockMovementType;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Color;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Size;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

if (getenv('APP_ENV') !== 'testing' || ! preg_match('/_(ci|test)$/', (string) getenv('DB_DATABASE'))) {
    fwrite(STDERR, "Refusing parallel test outside an isolated test database.\n");
    exit(1);
}

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (($argv[1] ?? null) === '--worker') {
    $file = $argv[2];
    $mode = $argv[3];
    $data = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
    touch($file.'.'.$mode.'.ready');
    $deadline = microtime(true) + 15;
    while (! file_exists($file.'.go') && microtime(true) < $deadline) {
        usleep(1000);
    }
    if (! file_exists($file.'.go')) {
        fwrite(STDERR, "Worker barrier timed out.\n");
        exit(1);
    }
    try {
        if ($mode === 'cashier') {
            $order = app(PlaceOrder::class)->sell(User::findOrFail($data['cashier']), [
                'method' => 1, 'request_id' => $data['request_id'],
                'items' => [['product_variant_id' => $data['variants'][0], 'quantity' => 1]],
            ]);
        } else {
            $order = app(PlaceOrder::class)->checkout($data['token'], [
                'recipient_name' => 'Synthetic test', 'phone' => '+12025550123',
                'region' => 'Test', 'district' => 'Test', 'address' => 'Test address',
            ]);
        }
        echo json_encode(['outcome' => 'success', 'order_id' => $order->id], JSON_THROW_ON_ERROR);
    } catch (ValidationException $exception) {
        echo json_encode(['outcome' => 'stock_rejected'], JSON_THROW_ON_ERROR);
    }
    exit(0);
}

$manager = User::factory()->create(['password' => 'Synthetic-Only-Strong-42!']);
$manager->assignRole('manager');
$cashier = User::factory()->create(['password' => 'Synthetic-Only-Strong-42!']);
$cashier->assignRole('cashier');
$receipt = app(ReceiveNewProduct::class)->post($manager, [
    'request_id' => (string) Str::uuid(), 'name' => 'Parallel last unit '.Str::random(8),
    'category_id' => Category::factory()->create()->id,
    'sizes' => [Size::factory()->create()->id, Size::factory()->create()->id],
    'common_price' => '100000.00',
    'colors' => [['color_id' => Color::factory()->create()->id, 'quantity' => 1]],
]);
$variants = $receipt->items()->firstOrFail()->productVariant->productColor->variants()->pluck('id')->all();
$token = Str::random(64);
$cart = new Cart;
$cart->forceFill(['session_token' => $token])->save();
$cart->items()->create(['product_variant_id' => $variants[1], 'quantity' => 1]);
$file = tempnam(sys_get_temp_dir(), 'project1_parallel_');
file_put_contents($file, json_encode([
    'cashier' => $cashier->id, 'variants' => $variants, 'token' => $token, 'request_id' => (string) Str::uuid(),
], JSON_THROW_ON_ERROR));

$workers = [];
try {
    foreach (['cashier', 'checkout'] as $mode) {
        $process = proc_open([PHP_BINARY, __FILE__, '--worker', $file, $mode],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, dirname(__DIR__));
        if (! is_resource($process)) {
            throw new RuntimeException('Could not launch parallel worker.');
        }
        fclose($pipes[0]);
        $workers[] = [$mode, $process, $pipes];
    }
    $deadline = microtime(true) + 15;
    while ((! file_exists($file.'.cashier.ready') || ! file_exists($file.'.checkout.ready')) && microtime(true) < $deadline) {
        usleep(1000);
    }
    if (! file_exists($file.'.cashier.ready') || ! file_exists($file.'.checkout.ready')) {
        throw new RuntimeException('Parallel workers did not become ready.');
    }
    touch($file.'.go');
    $results = [];
    foreach ($workers as [$mode, $process, $pipes]) {
        $output = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        if (proc_close($process) !== 0) {
            throw new RuntimeException($mode.' worker failed: '.$error);
        }
        $results[$mode] = json_decode($output, true, flags: JSON_THROW_ON_ERROR);
    }
    $success = array_filter($results, fn ($result) => $result['outcome'] === 'success');
    $pool = $receipt->items()->firstOrFail()->productVariant->inventory()->firstOrFail()->fresh();
    $itemCount = OrderItem::whereIn('product_variant_id', $variants)->count();
    $orderIds = OrderItem::whereIn('product_variant_id', $variants)->pluck('order_id');
    $payments = Payment::whereIn('order_id', $orderIds)->count();
    $movements = StockMovement::whereIn('product_variant_id', $variants)->where('type', StockMovementType::Sale)->count();
    $expectedPostings = $results['cashier']['outcome'] === 'success' ? 1 : 0;
    if (count($success) !== 1 || $itemCount !== 1 || $pool->available_quantity !== 0
        || $payments !== $expectedPostings || $movements !== $expectedPostings) {
        throw new RuntimeException('Parallel last-unit invariant failed.');
    }
    echo json_encode([
        'workers' => 2, 'results' => $results, 'order_items' => $itemCount,
        'physical' => $pool->quantity, 'reserved' => $pool->reserved_quantity,
        'available' => $pool->available_quantity, 'payments' => $payments, 'stock_movements' => $movements,
    ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;
} finally {
    foreach (['', '.cashier.ready', '.checkout.ready', '.go'] as $suffix) {
        @unlink($file.$suffix);
    }
}
