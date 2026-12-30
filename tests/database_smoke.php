<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}
if (getenv('APP_ENV') !== 'testing' || ! preg_match('/_(ci|test)$/', (string) getenv('DB_DATABASE'))) {
    fwrite(STDERR, "Refusing to run outside a dedicated testing database.\n");
    exit(1);
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = new mysqli(
    getenv('DB_HOST') ?: '127.0.0.1',
    (string) getenv('DB_USERNAME'),
    (string) getenv('DB_PASSWORD'),
    (string) getenv('DB_DATABASE'),
    (int) (getenv('DB_PORT') ?: 3306)
);
$db->set_charset('utf8mb4');

function scalar(mysqli $db, string $sql): string
{
    $result = $db->query($sql);
    $row = $result->fetch_row();
    $result->free();

    return (string) $row[0];
}

function check(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
    echo "PASS: {$message}\n";
}

function rejects(mysqli $db, string $sql, int $code, string $message): void
{
    $db->begin_transaction();
    try {
        try {
            $db->query($sql);
            throw new RuntimeException("Unexpectedly accepted: {$message}");
        } catch (mysqli_sql_exception $error) {
            check($error->getCode() === $code, $message." (error {$error->getCode()})");
        }
    } finally {
        $db->rollback();
    }
}

$schema = file_get_contents(__DIR__.'/../database/schema.sql');
preg_match_all('/CREATE TABLE IF NOT EXISTS \x60([a-z_]+)\x60/i', $schema, $matches);
$expected = $matches[1];
check(count($expected) === 52 && count(array_unique($expected)) === 52, '44 business + 8 infrastructure tables in SQL');
check((int) scalar($db, 'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE="BASE TABLE"') === 52, 'All 52 tables installed');
foreach ($expected as $table) {
    $statement = $db->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND ENGINE="InnoDB"');
    $statement->bind_param('s', $table);
    $statement->execute();
    $statement->bind_result($count);
    $statement->fetch();
    $statement->close();
    if ((int) $count !== 1) {
        throw new RuntimeException("Missing/non-InnoDB table: {$table}");
    }
}
echo "PASS: All expected table names are present and InnoDB.\n";

check(scalar($db, 'SELECT COUNT(*) FROM settings WHERE '.chr(96).'key'.chr(96)." IN ('schema.version','seed.base.v1','seed.demo.v1')") === '3', 'Installation and seed version markers');
check(scalar($db, "SELECT COUNT(*) FROM permissions WHERE name='reports.view' AND guard_name='web'") === '1', 'Reports permission seeded once');
check(scalar($db, 'SELECT COUNT(*) FROM roles') === '6', 'Exactly six base roles');
check(scalar($db, 'SELECT COUNT(*) FROM users WHERE is_active<>0 OR password IS NOT NULL') === '0', 'Demo accounts inactive with no default password');
check(scalar($db, 'SELECT COUNT(*) FROM products') === '1', 'One demo product, even after repeat initialization');
check(scalar($db, 'SELECT COUNT(*) FROM product_variants') === '6', 'Six distinct color-size variants');
check(scalar($db, 'SELECT COUNT(*) FROM inventory WHERE is_legacy=0') === '2', 'One current inventory row per color');
check(scalar($db, 'SELECT SUM(quantity) FROM inventory WHERE is_legacy=0') === '33', '34 received minus one completed sale');
check(scalar($db, 'SELECT SUM(reserved_quantity) FROM inventory WHERE is_legacy=0') === '1', 'One reserved web item');
check(scalar($db, 'SELECT SUM(quantity-reserved_quantity-offline_allocated_quantity) FROM inventory WHERE is_legacy=0') === '32', '32 available units');
check(scalar($db, "SELECT i.quantity FROM inventory i JOIN product_variants v ON v.pool_variant_id=i.product_variant_id WHERE v.sku='DEMO-TS-BK-M'") === '16', 'All sizes of the black color share one pool');
check(scalar($db, 'SELECT COUNT(*) FROM orders') === '2', 'Both POS and website orders use same table');
check(scalar($db, 'SELECT SUM(amount) FROM payments WHERE status=2') === '135000.00', 'Actual settled payment total');
check(scalar($db, 'SELECT COUNT(*) FROM stock_receipts r WHERE r.total_cost <> (SELECT SUM(i.quantity*i.unit_cost) FROM stock_receipt_items i WHERE i.stock_receipt_id=r.id)') === '0', 'Receipt cost reconciles');
check(scalar($db, 'SELECT COUNT(*) FROM inventory i JOIN product_variants pv ON pv.id=i.product_variant_id LEFT JOIN (SELECT v.product_color_id,SUM(m.quantity_change) AS balance FROM stock_movements m JOIN product_variants v ON v.id=m.product_variant_id GROUP BY v.product_color_id) m ON m.product_color_id=pv.product_color_id WHERE i.is_legacy=0 AND i.quantity<>COALESCE(m.balance,0)') === '0', 'Color inventory reconciles with stock movement ledger');
check(scalar($db, 'SELECT COUNT(*) FROM inventory i JOIN product_variants pv ON pv.id=i.product_variant_id LEFT JOIN (SELECT v.product_color_id,SUM(r.quantity) AS balance FROM stock_reservations r JOIN product_variants v ON v.id=r.product_variant_id WHERE r.status=1 GROUP BY v.product_color_id) r ON r.product_color_id=pv.product_color_id WHERE i.is_legacy=0 AND i.reserved_quantity<>COALESCE(r.balance,0)') === '0', 'Active color reservations reconcile');

rejects($db, "UPDATE inventory SET reserved_quantity=quantity+1 WHERE product_variant_id=(SELECT id FROM product_variants WHERE sku='DEMO-TS-BK-S')", 3819, 'Stock over-allocation is rejected');
rejects($db, "UPDATE product_variants SET sku='DEMO-TS-BK-S' WHERE sku='DEMO-TS-BK-M'", 1062, 'Duplicate SKUs are rejected');
rejects($db, "UPDATE product_variants SET barcode='DEMO0001' WHERE sku='DEMO-TS-BK-M'", 1062, 'Duplicate barcodes are rejected');
rejects($db, "UPDATE stock_reservations SET product_variant_id=(SELECT id FROM product_variants WHERE sku='DEMO-TS-BK-M') WHERE status=1", 1452, 'Reservation cannot reference a different variant from the order item');
rejects($db, 'UPDATE order_items SET quantity=0 WHERE line_number=1', 3819, 'Zero-quantity sale items are rejected');
rejects($db, "DELETE FROM product_variants WHERE sku='DEMO-TS-BK-S'", 1451, 'Historical inventory and sales references cannot be deleted');
$db->close();
echo "Database smoke tests passed.\n";
