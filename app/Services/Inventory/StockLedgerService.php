<?php

namespace App\Services\Inventory;

use App\Models\Branch;
use App\Models\ProductVariant;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class StockLedgerService
{
    /**
     * Adjust stock for a single variant at a branch atomically and append a stock movement.
     */
    public function adjustStock(
        Branch $branch,
        ProductVariant $variant,
        string $quantityDelta,
        string $movementType,
        ?User $actor = null,
        ?string $unitCost = null,
        ?string $sourceType = null,
        ?int $sourceId = null,
        ?string $notes = null,
        bool $allowNegative = false,
    ): StockMovement {
        return DB::transaction(function () use (
            $branch,
            $variant,
            $quantityDelta,
            $movementType,
            $actor,
            $unitCost,
            $sourceType,
            $sourceId,
            $notes,
            $allowNegative
        ): StockMovement {
            $balance = StockBalance::query()
                ->where('branch_id', $branch->id)
                ->where('product_variant_id', $variant->id)
                ->lockForUpdate()
                ->first();

            if (! $balance) {
                $balance = StockBalance::query()->create([
                    'business_id' => $branch->business_id,
                    'branch_id' => $branch->id,
                    'product_variant_id' => $variant->id,
                    'quantity' => '0.0000',
                    'avg_cost' => $variant->cost_price ?? '0.00',
                ]);

                $balance = StockBalance::query()
                    ->whereKey($balance->id)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $currentQty = (string) $balance->quantity;
            $newQty = bcadd($currentQty, $quantityDelta, 4);

            if (! $allowNegative && bccomp($newQty, '0.0000', 4) < 0) {
                throw new InsufficientStockException(
                    "Insufficient stock for {$variant->displayName()} in {$branch->name}. Available: {$currentQty}."
                );
            }

            $effectiveUnitCost = $unitCost ?? (string) $balance->avg_cost;
            $newAvgCost = (string) $balance->avg_cost;

            if (bccomp($quantityDelta, '0.0000', 4) > 0 && $unitCost !== null) {
                if (bccomp($currentQty, '0.0000', 4) <= 0) {
                    $newAvgCost = number_format((float) $unitCost, 2, '.', '');
                } else {
                    $existingVal = bcmul($currentQty, (string) $balance->avg_cost, 6);
                    $incomingVal = bcmul($quantityDelta, $unitCost, 6);
                    $totalQty = bcadd($currentQty, $quantityDelta, 4);
                    if (bccomp($totalQty, '0.0000', 4) > 0) {
                        $rawAvg = bcdiv(bcadd($existingVal, $incomingVal, 6), $totalQty, 4);
                        $newAvgCost = $this->round2($rawAvg);
                    }
                }
            }

            $balance->update([
                'quantity' => $newQty,
                'avg_cost' => $newAvgCost,
            ]);

            return StockMovement::query()->create([
                'business_id' => $branch->business_id,
                'branch_id' => $branch->id,
                'product_variant_id' => $variant->id,
                'user_id' => $actor?->id,
                'movement_type' => $movementType,
                'quantity_delta' => $quantityDelta,
                'balance_after' => $newQty,
                'unit_cost' => $this->round2($effectiveUnitCost),
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'notes' => $notes,
                'occurred_at' => now('UTC'),
            ]);
        }, 3);
    }

    private function round2(string $value): string
    {
        $scaled = bcmul($value, '100', 4);
        $parts = explode('.', $scaled);
        $intPart = $parts[0];
        $fracPart = $parts[1] ?? '0000';

        if ((int) ($fracPart[0] ?? '0') >= 5) {
            $intPart = bcadd($intPart, '1', 0);
        }

        return bcdiv($intPart, '100', 2);
    }
}
