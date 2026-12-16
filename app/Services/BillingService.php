<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Same rules as src/utils/billing.js (the frontend preview).
 * The server result is the real bill. All money is in centavos (integers).
 *  1. Under 1 hour        -> pro-rata per second
 *  2. 1 hour to package   -> package price
 *  3. Past package time   -> package + overtime per second
 */
class BillingService
{
    private const HOUR = 3600;

    /** @param array{packages: array<int|string,float|int>, pro_rata_per_hour: float|int, overtime_per_hour: float|int} $rates pesos */
    public function calculate(int $elapsedSeconds, int $packageHours, array $rates): array
    {
        if ($elapsedSeconds < 0) {
            throw new InvalidArgumentException('Elapsed time cannot be negative');
        }
        $price = $rates['packages'][$packageHours] ?? null;
        if ($price === null) {
            throw new InvalidArgumentException("Unknown package: {$packageHours} hour(s)");
        }

        $packageSeconds = $packageHours * self::HOUR;
        $packageCentavos = $this->centavos($price);

        if ($elapsedSeconds < self::HOUR) {
            $total = $this->charge($elapsedSeconds, $rates['pro_rata_per_hour']);
            return $this->result('prorata', 0, 0, 0, $total);
        }
        if ($elapsedSeconds <= $packageSeconds) {
            return $this->result('package', $packageCentavos, 0, 0, $packageCentavos);
        }

        $overSeconds = $elapsedSeconds - $packageSeconds;
        $overCentavos = $this->charge($overSeconds, $rates['overtime_per_hour']);
        return $this->result('package+overtime', $packageCentavos, $overSeconds, $overCentavos, $packageCentavos + $overCentavos);
    }

    private function result(string $mode, int $package, int $overSeconds, int $overCentavos, int $total): array
    {
        return [
            'mode' => $mode,
            'package_centavos' => $package,
            'overtime_seconds' => $overSeconds,
            'overtime_centavos' => $overCentavos,
            'total_centavos' => $total,
        ];
    }

    private function centavos(float|int|string $pesos): int
    {
        return (int) round((float) $pesos * 100);
    }

    private function charge(int $seconds, float|int|string $perHourPesos): int
    {
        return (int) round($seconds * $this->centavos($perHourPesos) / self::HOUR);
    }
}