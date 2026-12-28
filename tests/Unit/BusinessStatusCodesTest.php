<?php

namespace Tests\Unit;

use App\Enums\CashierSessionStatus;
use App\Enums\CashMovementType;
use App\Enums\DeliveryStatus;
use App\Enums\OfflineAllocationStatus;
use App\Enums\OrderPaymentCondition;
use App\Enums\OrderPaymentStatus;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\OtpPurpose;
use App\Enums\PaymentMethod;
use App\Enums\PaymentProvider;
use App\Enums\PaymentStatus;
use App\Enums\PaymentTransactionStatus;
use App\Enums\PosSyncOperationStatus;
use App\Enums\PosSyncOperationType;
use App\Enums\ProductDiscountType;
use App\Enums\RefundStatus;
use App\Enums\ReturnItemCondition;
use App\Enums\SalesReturnStatus;
use App\Enums\SalesReturnType;
use App\Enums\SettingType;
use App\Enums\StockMovementType;
use App\Enums\StockReceiptStatus;
use App\Enums\StockReservationStatus;
use PHPUnit\Framework\TestCase;

class BusinessStatusCodesTest extends TestCase
{
    public function test_codes_match_database_documentation(): void
    {
        $expected = [
            OrderSource::class => [1, 2, 3],
            OrderStatus::class => [1, 2, 3, 4, 5, 6, 7, 8],
            OrderPaymentCondition::class => [1, 2, 3],
            OrderPaymentStatus::class => [0, 1, 2, 3, 4, 5],
            PaymentMethod::class => [1, 2, 3, 4],
            PaymentStatus::class => [1, 2, 3, 4],
            PaymentProvider::class => [1, 2],
            PaymentTransactionStatus::class => [1, 2, 3, 4],
            RefundStatus::class => [1, 2, 3, 4],
            StockReceiptStatus::class => [1, 2, 3],
            StockMovementType::class => [1, 2, 3, 4, 5],
            StockReservationStatus::class => [1, 2, 3, 4],
            ProductDiscountType::class => [1, 2],
            CashierSessionStatus::class => [1, 2],
            CashMovementType::class => [1, 2],
            OfflineAllocationStatus::class => [1, 2],
            PosSyncOperationStatus::class => [1, 2, 3],
            PosSyncOperationType::class => [1, 2, 3, 4],
            DeliveryStatus::class => [1, 2, 3, 4, 5],
            SalesReturnType::class => [1, 2],
            SalesReturnStatus::class => [1, 2, 3],
            ReturnItemCondition::class => [1, 2],
            OtpPurpose::class => [1],
            SettingType::class => [1, 2, 3, 4, 5],
        ];

        foreach ($expected as $enum => $codes) {
            self::assertSame($codes, array_map(fn ($case) => $case->value, $enum::cases()), $enum);
        }
    }
}
