<?php

namespace Tests\Unit;

use App\Services\BillingService;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BillingServiceTest extends TestCase
{
    private array $rates = [
        'packages' => [1 => 50, 2 => 90, 4 => 150, 6 => 200],
        'pro_rata_per_hour' => 50,
        'overtime_per_hour' => 50,
    ];

    #[DataProvider('cases')]
    public function test_bill(int $seconds, int $hours, int $expectedCentavos): void
    {
        $bill = (new BillingService())->calculate($seconds, $hours, $this->rates);
        $this->assertSame($expectedCentavos, $bill['total_centavos']);
    }

    public static function cases(): array
    {
        $m = 60; $h = 3600;
        return [
            '0 seconds' => [0, 1, 0],
            '30 min, 1h pkg' => [30 * $m, 1, 2500],
            '40 min, 1h pkg' => [40 * $m, 1, 3333],
            '50 min, 2h pkg (pro-rata)' => [50 * $m, 2, 4167],
            '59m59s' => [59 * $m + 59, 1, 4999],
            'exactly 1h' => [$h, 1, 5000],
            '1h30, 2h pkg' => [90 * $m, 2, 9000],
            'exactly 2h' => [2 * $h, 2, 9000],
            '2h 1s' => [2 * $h + 1, 2, 9001],
            '1h30, 1h pkg' => [90 * $m, 1, 7500],
            '2h30, 2h pkg' => [150 * $m, 2, 11500],
            '7h, 6h pkg' => [7 * $h, 6, 25000],
        ];
    }

    public function test_unknown_package_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new BillingService())->calculate(100, 3, $this->rates);
    }
}