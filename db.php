<?php

declare(strict_types=1);

/**
 * Project1 initial database installer. CLI only; uses mysqli exclusively.
 * Examples are seeded in local/development/testing by default. --no-demo skips them.
 * The installer never drops tables, disables foreign keys, or overwrites existing data.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

const BASELINE_VERSION = '2.2.0';
const BUSINESS_TABLE_COUNT = 44;
const INFRASTRUCTURE_TABLE_COUNT = 8;

function settingEnv(string $name, ?string $default = null): ?string
{
    $value = getenv($name);
    if ($value !== false) {
        return $value;
    }
    return $_ENV[$name] ?? $_SERVER[$name] ?? $default;
}

function sqlFile(string $name): string
{
    $path = __DIR__ . '/database/' . $name;
    $contents = file_get_contents($path);
    if ($contents === false || trim($contents) === '') {
        throw new RuntimeException("Missing or empty SQL file: {$name}");
    }
    return $contents;
}

/** Execute trusted repository SQL, consume every result, and surface any statement error. */
function executeSql(mysqli $db, string $sql): void
{
    $db->multi_query($sql);
    do {
        $result = $db->store_result();
        if ($result instanceof mysqli_result) {
            $result->free();
        }
        if (!$db->more_results()) {
            break;
        }
        $db->next_result();
    } while (true);
}

function identifier(string $name): string
{
    if (!preg_match('/\A[A-Za-z][A-Za-z0-9_]{0,63}\z/', $name)) {
        throw new InvalidArgumentException('Invalid database or table identifier.');
    }
    return chr(96) . $name . chr(96);
}

function currentTables(mysqli $db): array
{
    $result = $db->query('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()');
    $names = [];
    while ($row = $result->fetch_assoc()) {
        $names[] = $row['TABLE_NAME'];
    }
    $result->free();
    return $names;
}

function containsRows(mysqli $db, string $table): bool
{
    $result = $db->query('SELECT 1 FROM ' . identifier($table) . ' LIMIT 1');
    $exists = $result->num_rows > 0;
    $result->free();
    return $exists;
}

function readMarker(mysqli $db, string $key): ?string
{
    $statement = $db->prepare('SELECT value FROM settings WHERE ' . chr(96) . 'key' . chr(96) . ' = ?');
    $statement->bind_param('s', $key);
    $statement->execute();
    $statement->bind_result($value);
    $found = $statement->fetch();
    $statement->close();
    return $found ? (string) $value : null;
}

function writeMarker(mysqli $db, string $key, string $value): void
{
    $statement = $db->prepare('INSERT INTO settings (' . chr(96) . 'key' . chr(96) . ', value, type) VALUES (?, ?, 1)');
    $statement->bind_param('ss', $key, $value);
    $statement->execute();
    $statement->close();
}

/** Seed rows and their marker together: a failure rolls back both. */
function seedOnce(mysqli $db, string $key, string $file): bool
{
    if (readMarker($db, $key) !== null) {
        return false;
    }
    $db->begin_transaction();
    try {
        executeSql($db, sqlFile($file));
        writeMarker($db, $key, BASELINE_VERSION);
        $db->commit();
    } catch (Throwable $error) {
        $db->rollback();
        throw $error;
    }
    return true;
}

function installDatabase(array $args): int
{
    if (in_array('--help', $args, true)) {
        echo "Usage: php db.php [--demo | --no-demo]\n";
        echo "Set DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD in the environment or .env after composer install.\n";
        return 0;
    }

    if (!extension_loaded('mysqli')) {
        throw new RuntimeException('The PHP mysqli extension is required.');
    }
    foreach ($args as $arg) {
        if (!in_array($arg, ['--demo', '--no-demo'], true)) {
            throw new InvalidArgumentException("Unknown option: {$arg}");
        }
    }
    if (in_array('--demo', $args, true) && in_array('--no-demo', $args, true)) {
        throw new InvalidArgumentException('Choose only one demo option.');
    }

    $autoload = __DIR__ . '/vendor/autoload.php';
    if (is_file($autoload)) {
        require_once $autoload;
        if (class_exists(\Dotenv\Dotenv::class)) {
            \Dotenv\Dotenv::createImmutable(__DIR__)->safeLoad();
        }
    }

    $environment = settingEnv('APP_ENV', 'production');
    $development = in_array($environment, ['local', 'development', 'testing'], true);
    $demo = !in_array('--no-demo', $args, true) &&
        (in_array('--demo', $args, true) || $development);
    if ($demo && !$development) {
        throw new RuntimeException('Demo data is allowed only in APP_ENV local, development or testing.');
    }

    $host = settingEnv('DB_HOST', '127.0.0.1');
    $port = filter_var(settingEnv('DB_PORT', '3306'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
    $database = settingEnv('DB_DATABASE', 'project1');
    $username = settingEnv('DB_USERNAME');
    $password = settingEnv('DB_PASSWORD', '');
    $socket = settingEnv('DB_SOCKET');
    if ($port === false || $username === null || $username === '') {
        throw new RuntimeException('Set valid DB_PORT and DB_USERNAME values.');
    }
    $quotedDb = identifier($database);
    if (in_array(strtolower($database), ['mysql', 'sys', 'information_schema', 'performance_schema'], true)) {
        throw new RuntimeException('System databases cannot be initialized.');
    }

    $schema = sqlFile('schema.sql');
    preg_match_all('/CREATE TABLE IF NOT EXISTS \x60([a-z_]+)\x60/i', $schema, $matches);
    $expectedTables = $matches[1];
    if (count(array_unique($expectedTables)) !== BUSINESS_TABLE_COUNT + INFRASTRUCTURE_TABLE_COUNT ||
        count($expectedTables) !== BUSINESS_TABLE_COUNT + INFRASTRUCTURE_TABLE_COUNT) {
        throw new RuntimeException('Unexpected baseline table count. Check schema.sql.');
    }

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $db = new mysqli($host, $username, $password, null, (int) $port, $socket ?: null);
    $db->set_charset('utf8mb4');
    $db->query("SET SESSION time_zone = '+00:00'");
    $db->query("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,ONLY_FULL_GROUP_BY,NO_ENGINE_SUBSTITUTION'");

    $lockName = 'project1-install-' . substr(hash('sha256', $database), 0, 40);
    $locked = false;

    try {
        $lock = $db->prepare('SELECT GET_LOCK(?, 30)');
        $lock->bind_param('s', $lockName);
        $lock->execute();
        $lock->bind_result($lockResult);
        $lock->fetch();
        $lock->close();
        $locked = (int) $lockResult === 1;
        if (!$locked) {
            throw new RuntimeException('Another installer holds the database installation lock.');
        }

        executeSql($db, str_replace('__DATABASE_NAME__', $quotedDb, sqlFile('create.sql')));
        $db->select_db($database);

        $existing = currentTables($db);
        $version = in_array('settings', $existing, true) ? readMarker($db, 'schema.version') : null;

        if ($version === null) {
            // An interrupted DDL run is resumable. Refuse unrelated/nonempty databases.
            if (array_diff($existing, $expectedTables) !== []) {
                throw new RuntimeException('Target database contains unrelated tables; refusing initialization.');
            }
            foreach ($existing as $table) {
                if (containsRows($db, $table)) {
                    throw new RuntimeException("Target database contains unversioned data ({$table}); refusing initialization.");
                }
            }
            executeSql($db, $schema);
            $missing = array_diff($expectedTables, currentTables($db));
            if ($missing !== []) {
                throw new RuntimeException('Missing baseline tables: ' . implode(', ', $missing));
            }
            writeMarker($db, 'schema.version', BASELINE_VERSION);
            echo "Created baseline schema " . BASELINE_VERSION . " (52 tables).\n";
        } elseif ($version !== BASELINE_VERSION) {
            throw new RuntimeException("Existing schema version {$version} differs from " . BASELINE_VERSION . '; use a reviewed migration.');
        } else {
            $missing = array_diff($expectedTables, currentTables($db));
            if ($missing !== []) {
                throw new RuntimeException('Existing schema is incomplete: ' . implode(', ', $missing));
            }
            echo "Baseline schema already installed; no DDL changes.\n";
        }

        $baseInserted = seedOnce($db, 'seed.base.v1', 'seed-base.sql');
        echo $baseInserted ? "Base roles, permissions and settings inserted.\n" : "Base seed already installed.\n";

        if (seedOnce($db, 'seed.reports.v1', 'seed-reports.sql')) {
            echo "Management reports permission installed.\n";
        }

        if ($demo) {
            if (readMarker($db, 'seed.demo.v1') === null) {
                // Never mix examples with operational data.
                $baseTables = ['roles', 'permissions', 'role_has_permissions', 'settings'];
                foreach (array_slice($expectedTables, 0, BUSINESS_TABLE_COUNT) as $table) {
                    if (!in_array($table, $baseTables, true) && containsRows($db, $table)) {
                        throw new RuntimeException("Demo seed refused: operational data exists in {$table}.");
                    }
                }
            }
            $seeded = seedOnce($db, 'seed.demo.v1', 'seed.sql');
            echo $seeded ? "Fictional demo data inserted.\n" : "Demo seed already installed; no duplicate data.\n";
        } else {
            echo "Demo data skipped.\n";
        }

        echo "Database initialization successful: {$database}\n";
        return 0;
    } finally {
        if ($locked) {
            $release = $db->prepare('SELECT RELEASE_LOCK(?)');
            $release->bind_param('s', $lockName);
            $release->execute();
            $release->close();
        }
        $db->close();
    }
}

try {
    exit(installDatabase(array_slice($argv, 1)));
} catch (Throwable $error) {
    fwrite(STDERR, 'Database initialization failed: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
