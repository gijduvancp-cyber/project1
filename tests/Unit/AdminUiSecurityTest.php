<?php

namespace Tests\Unit;

use App\Filament\Support\AdminUi;
use Tests\TestCase;

class AdminUiSecurityTest extends TestCase
{
    public function test_date_filter_rejects_dynamic_sql_identifiers(): void
    {
        AdminUi::dates('orders.sold_at');
        AdminUi::dates('orders.created_at');

        $this->expectException(\InvalidArgumentException::class);
        AdminUi::dates('orders.sold_at) OR 1=1 --');
    }
}
