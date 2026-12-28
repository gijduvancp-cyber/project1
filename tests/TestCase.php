<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Spatie\Permission\PermissionRegistrar;

abstract class TestCase extends BaseTestCase
{
    private ConnectionInterface $transactionConnection;

    public function createApplication(): Application
    {
        $app = require __DIR__.'/../bootstrap/app.php';
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    protected function setUp(): void
    {
        if (getenv('APP_ENV') !== 'testing' || ! preg_match('/_(ci|test)$/', (string) getenv('DB_DATABASE'))) {
            self::markTestSkipped('Requires a dedicated testing database.');
        }

        parent::setUp();
        $this->transactionConnection = $this->app->make('db')->connection();
        $this->transactionConnection->beginTransaction();
        $this->app->make(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    protected function tearDown(): void
    {
        if (isset($this->transactionConnection)) {
            $this->transactionConnection->rollBack();
        }

        parent::tearDown();
    }
}
