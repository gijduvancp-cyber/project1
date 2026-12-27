<?php

declare(strict_types=1);

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class BinaryUuid implements CastsAttributes
{
    public static function encode(string $uuid): string
    {
        if (! preg_match('/^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$/D', $uuid)) {
            throw new InvalidArgumentException('Invalid canonical UUID.');
        }

        return hex2bin(str_replace('-', '', $uuid));
    }

    public static function decode(string $bytes): string
    {
        if (strlen($bytes) !== 16) {
            throw new InvalidArgumentException('A binary UUID must contain exactly 16 bytes.');
        }

        $hex = bin2hex($bytes);

        return substr($hex, 0, 8).'-'.substr($hex, 8, 4).'-'.substr($hex, 12, 4).'-'.substr($hex, 16, 4).'-'.substr($hex, 20);
    }

    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : self::decode($value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : self::encode($value);
    }
}
