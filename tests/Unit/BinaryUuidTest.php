<?php

namespace Tests\Unit;

use App\Casts\BinaryUuid;
use App\Models\Product;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class BinaryUuidTest extends TestCase
{
    public function test_binary_round_trip_matches_mysql_uuid_to_bin_without_swapping(): void
    {
        $uuid = '12345678-1234-5678-9abc-0123456789ab';
        $bytes = BinaryUuid::encode($uuid);

        self::assertSame(16, strlen($bytes));
        self::assertSame('12345678123456789abc0123456789ab', bin2hex($bytes));
        self::assertSame($uuid, BinaryUuid::decode($bytes));
    }

    public function test_invalid_uuid_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        BinaryUuid::encode('invalid');
    }

    public function test_invalid_binary_length_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        BinaryUuid::decode('short');
    }

    public function test_nullable_value_remains_null(): void
    {
        $cast = new BinaryUuid;
        $model = new Product;

        self::assertNull($cast->get($model, 'uuid', null, []));
        self::assertNull($cast->set($model, 'uuid', null, []));
    }
}
