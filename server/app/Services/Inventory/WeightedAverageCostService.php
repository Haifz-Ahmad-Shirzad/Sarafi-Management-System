<?php

namespace App\Services\Inventory;

use InvalidArgumentException;
use RuntimeException;

class WeightedAverageCostService
{
    public function receive(
        string $currentQuantity,
        string $currentValue,
        string $incomingQuantity,
        string $incomingUnitCost,
    ): array {
        $this->requireBcMath();
        $this->assertNonNegative($currentQuantity, 'Current quantity');
        $this->assertNonNegative($currentValue, 'Current inventory value');
        $this->assertPositive($incomingQuantity, 'Incoming quantity');
        $this->assertNonNegative($incomingUnitCost, 'Incoming unit cost');

        $incomingValue = $this->roundHalfUp(bcmul($incomingQuantity, $incomingUnitCost, 12), 2);
        $quantity = $this->roundHalfUp(bcadd($currentQuantity, $incomingQuantity, 8), 3);
        $value = $this->roundHalfUp(bcadd($currentValue, $incomingValue, 4), 2);
        $averageCost = $this->roundHalfUp(bcdiv($value, $quantity, 12), 2);

        return [
            'quantity_on_hand' => $quantity,
            'inventory_value' => $value,
            'average_unit_cost' => $averageCost,
            'incoming_value' => $incomingValue,
        ];
    }

    public function issue(
        string $currentQuantity,
        string $currentValue,
        string $averageUnitCost,
        string $outgoingQuantity,
    ): array {
        $this->requireBcMath();
        $this->assertPositive($currentQuantity, 'Current quantity');
        $this->assertNonNegative($currentValue, 'Current inventory value');
        $this->assertNonNegative($averageUnitCost, 'Average unit cost');
        $this->assertPositive($outgoingQuantity, 'Outgoing quantity');

        if (bccomp($outgoingQuantity, $currentQuantity, 3) === 1) {
            throw new InventoryPostingException('The issue quantity exceeds aggregate inventory.');
        }

        $remainingQuantity = $this->roundHalfUp(bcsub($currentQuantity, $outgoingQuantity, 8), 3);
        $cost = $this->roundHalfUp(bcmul($averageUnitCost, $outgoingQuantity, 12), 2);

        if (bccomp($remainingQuantity, '0', 3) === 0) {
            $cost = $this->roundHalfUp($currentValue, 2);
            $remainingValue = '0.00';
        } else {
            $remainingValue = $this->roundHalfUp(bcsub($currentValue, $cost, 4), 2);
            if (bccomp($remainingValue, '0', 2) === -1) {
                throw new InventoryPostingException('The issue would make inventory value negative.');
            }
        }

        return [
            'quantity_on_hand' => $remainingQuantity,
            'inventory_value' => $remainingValue,
            'average_unit_cost' => $remainingQuantity === '0.000'
                ? '0.00'
                : $this->roundHalfUp(bcdiv($remainingValue, $remainingQuantity, 12), 2),
            'cost' => $cost,
        ];
    }

    public function roundHalfUp(string $value, int $scale): string
    {
        $this->requireBcMath();
        if ($scale < 0 || $scale > 12) {
            throw new InvalidArgumentException('Decimal scale must be between 0 and 12.');
        }

        $increment = $scale === 0 ? '0.5' : '0.'.str_repeat('0', $scale).'5';
        $rounded = bccomp($value, '0', $scale + 1) < 0
            ? bcsub($value, $increment, $scale + 1)
            : bcadd($value, $increment, $scale + 1);

        return bcadd($rounded, '0', $scale);
    }

    public function multiply(string $left, string $right, int $scale = 8): string
    {
        $this->requireBcMath();

        return bcmul($left, $right, $scale);
    }

    public function divide(string $numerator, string $denominator, int $scale = 8): string
    {
        $this->requireBcMath();
        if (bccomp($denominator, '0', 8) === 0) {
            throw new InvalidArgumentException('Cannot divide by zero.');
        }

        return bcdiv($numerator, $denominator, $scale);
    }

    public function add(string $left, string $right, int $scale = 8): string
    {
        $this->requireBcMath();

        return bcadd($left, $right, $scale);
    }

    public function subtract(string $left, string $right, int $scale = 8): string
    {
        $this->requireBcMath();

        return bcsub($left, $right, $scale);
    }

    public function compare(string $left, string $right, int $scale = 8): int
    {
        $this->requireBcMath();

        return bccomp($left, $right, $scale);
    }

    private function assertNonNegative(string $value, string $label): void
    {
        if (! is_numeric($value) || $this->compare($value, '0', 8) < 0) {
            throw new InvalidArgumentException("{$label} must be a non-negative decimal.");
        }
    }

    private function assertPositive(string $value, string $label): void
    {
        if (! is_numeric($value) || $this->compare($value, '0', 8) <= 0) {
            throw new InvalidArgumentException("{$label} must be a positive decimal.");
        }
    }

    private function requireBcMath(): void
    {
        if (! extension_loaded('bcmath')) {
            throw new RuntimeException('Inventory posting requires the PHP BCMath extension.');
        }
    }
}
