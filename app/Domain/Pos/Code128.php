<?php

namespace App\Domain\Pos;

use Illuminate\Validation\ValidationException;

final class Code128
{
    // Code 128 symbol widths, indexed by symbol value, including the stop symbol.
    private const WIDTHS = [
        '212222', '222122', '222221', '121223', '121322', '131222', '122213', '122312', '132212', '221213',
        '221312', '231212', '112232', '122132', '122231', '113222', '123122', '123221', '223211', '221132',
        '221231', '213212', '223112', '312131', '311222', '321122', '321221', '312212', '322112', '322211',
        '212123', '212321', '232121', '111323', '131123', '131321', '112313', '132113', '132311', '211313',
        '231113', '231311', '112133', '112331', '132131', '113123', '113321', '133121', '313121', '211331',
        '231131', '213113', '213311', '213131', '311123', '311321', '331121', '312113', '312311', '332111',
        '314111', '221411', '431111', '111224', '111422', '121124', '121421', '141122', '141221', '112214',
        '112412', '122114', '122411', '142112', '142211', '241211', '221114', '413111', '241112', '134111',
        '111242', '121142', '121241', '114212', '124112', '124211', '411212', '421112', '421211', '212141',
        '214121', '412121', '111143', '111341', '131141', '114113', '114311', '411113', '411311', '113141',
        '114131', '311141', '411131', '211412', '211214', '211232', '2331112',
    ];

    /** @return array{modules: int, bars: list<array{int, int}>} */
    public static function encode(string $barcode): array
    {
        if (! preg_match('/\A[\x20-\x7e]{1,64}\z/', $barcode)) {
            throw ValidationException::withMessages(['barcode' => 'Bu shtrix-kodda bosib chiqarish uchun mos bo‘lmagan belgilar bor.']);
        }

        if (strlen($barcode) % 2 === 0 && ctype_digit($barcode)) {
            $symbols = [105, ...array_map(intval(...), str_split($barcode, 2))];
        } else {
            $symbols = [104, ...array_map(fn (string $character) => ord($character) - 32, str_split($barcode))];
        }
        $checksum = $symbols[0];
        for ($index = 1; $index < count($symbols); $index++) {
            $checksum += $index * $symbols[$index];
        }
        $symbols[] = $checksum % 103;
        $symbols[] = 106;

        $x = 10;
        $bars = [];
        foreach ($symbols as $symbol) {
            foreach (str_split(self::WIDTHS[$symbol]) as $index => $width) {
                $width = (int) $width;
                if ($index % 2 === 0) {
                    $bars[] = [$x, $width];
                }
                $x += $width;
            }
        }

        return ['modules' => $x + 10, 'bars' => $bars];
    }
}
