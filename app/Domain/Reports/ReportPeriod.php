<?php

namespace App\Domain\Reports;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final readonly class ReportPeriod
{
    public const TIMEZONE = 'Asia/Tashkent';

    private function __construct(public CarbonImmutable $startUtc, public CarbonImmutable $endUtc) {}

    public static function fromDates(string $from, string $through): self
    {
        Validator::make(compact('from', 'through'), [
            'from' => 'required|date_format:Y-m-d|after_or_equal:2000-01-01',
            'through' => 'required|date_format:Y-m-d|after_or_equal:from',
        ])->validate();

        $start = CarbonImmutable::parse($from, self::TIMEZONE)->startOfDay();
        $end = CarbonImmutable::parse($through, self::TIMEZONE)->startOfDay()->addDay();
        if ($end > $start->addDays(366)) {
            throw ValidationException::withMessages(['through' => '366 kundan oshmaydigan davrni tanlang.']);
        }

        return new self($start->utc(), $end->utc());
    }
}
