<?php

namespace App\Support;

use UnitEnum;

final class Presentation
{
    public const TIMEZONE = 'Asia/Tashkent';

    public static function status(UnitEnum $value): string
    {
        $context = 'ui.status.'.class_basename($value).'.'.$value->name;
        $label = __($context, locale: 'uz');
        if ($label !== $context) {
            return $label;
        }

        $key = 'ui.labels.'.$value->name;
        $label = __($key, locale: 'uz');

        return $label === $key ? $value->name : $label;
    }

    public static function money(string|int $value): string
    {
        [$whole, $fraction] = array_pad(explode('.', (string) $value, 2), 2, '');
        $fraction = rtrim($fraction, '0');

        return preg_replace('/\B(?=(\d{3})+(?!\d))/', ' ', $whole).($fraction === '' ? '' : ','.$fraction).' UZS';
    }
}
