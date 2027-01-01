<?php

namespace App\Support;

final class CatalogImagePath
{
    public static function valid(string $path): bool
    {
        return (bool) preg_match('~\Acatalog/colors/[A-Za-z0-9][A-Za-z0-9._-]*\.(?:jpg|jpeg|png|webp)\z~iD', $path)
            && ! str_contains($path, '..');
    }
}
