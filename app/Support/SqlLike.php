<?php

namespace App\Support;

final class SqlLike
{
    public static function contains(string $term): string
    {
        return '%'.self::literal($term).'%';
    }

    public static function prefix(string $term): string
    {
        return self::literal($term).'%';
    }

    private static function literal(string $term): string
    {
        return addcslashes($term, '\\%_');
    }
}
