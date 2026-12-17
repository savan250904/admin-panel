<?php

namespace App\Services\Payments;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\CashMovement;
use App\Models\Register;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ShiftService
{
    public function activeShiftForBranch(int $branchId): ?Shift
    {
        return Shift::query()
            ->where('branch_id', $branchId)
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();
    }

    public function openShift(
        Branch $branch,
        Register $register,
        User $user,
        string $openingCash,
        ?string $notes = null,
    ): Shift {
        return DB::transaction(function () use ($branch, $register, $user, $openingCash, $notes): Shift {
            if ($register->branch_id !== $branch->id) {
                throw new RuntimeException('Register does not belong to the selected branch.');
            }

            $existing = Shift::query()
                ->where('register_id', $register->id)
                ->where('status', 'open')
                ->lockForUpdate()
                ->first();

            if ($existing) {
                throw new RuntimeException('An open shift already exists for this register.');
            }

            $openingAmount = bccomp($openingCash, '0', 2) < 0 ? '0.00' : bcadd($openingCash, '0', 2);

            $shift = Shift::query()->create([
                'business_id' => $branch->business_id,
                'branch_id' => $branch->id,
                'register_id' => $register->id,
                'user_id' => $user->id,
                'status' => 'open',
                'opening_cash' => $openingAmount,
                'opened_at' => now('UTC'),
                'opening_notes' => $notes,
            ]);

            CashMovement::query()->create([
                'shift_id' => $shift->id,
                'branch_id' => $branch->id,
                'user_id' => $user->id,
                'type' => 'opening',
                'amount' => $openingAmount,
                'reference_type' => Shift::class,
                'reference_id' => $shift->id,
                'notes' => $notes ?: 'Shift opening float',
                'occurred_at' => now('UTC'),
            ]);

            AuditLog::query()->create([
                'business_id' => $branch->business_id,
                'branch_id' => $branch->id,
                'user_id' => $user->id,
                'action' => 'shift.opened',
                'auditable_type' => Shift::class,
                'auditable_id' => $shift->id,
                'new_values' => ['opening_cash' => $openingAmount, 'register_id' => $register->id],
                'created_at' => now('UTC'),
            ]);

            return $shift;
        }, 3);
    }

    public function recordCashMovement(
        Shift $shift,
        User $user,
        string $type,
        string $amount,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $notes = null,
    ): CashMovement {
        if ($shift->status !== 'open') {
            throw new RuntimeException('Cannot record cash movement on a closed shift.');
        }

        return CashMovement::query()->create([
            'shift_id' => $shift->id,
            'branch_id' => $shift->branch_id,
            'user_id' => $user->id,
            'type' => $type,
            'amount' => bcadd($amount, '0', 2),
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'notes' => $notes,
            'occurred_at' => now('UTC'),
        ]);
    }

    public function expectedCashForShift(Shift $shift): string
    {
        $total = '0.00';

        $movements = CashMovement::query()
            ->where('shift_id', $shift->id)
            ->pluck('amount');

        foreach ($movements as $amount) {
            $total = bcadd($total, (string) $amount, 2);
        }

        return $total;
    }

    public function closeShift(
        Shift $shift,
        User $user,
        string $countedCash,
        ?string $notes = null,
    ): Shift {
        return DB::transaction(function () use ($shift, $user, $countedCash, $notes): Shift {
            $locked = Shift::query()->whereKey($shift->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'open') {
                throw new RuntimeException('This shift is already closed.');
            }

            $expected = $this->expectedCashForShift($locked);
            $counted = bcadd($countedCash, '0', 2);
            $variance = bcsub($counted, $expected, 2);

            $locked->update([
                'status' => 'closed',
                'expected_cash' => $expected,
                'counted_cash' => $counted,
                'variance' => $variance,
                'closing_notes' => $notes,
                'closed_at' => now('UTC'),
            ]);

            AuditLog::query()->create([
                'business_id' => $locked->business_id,
                'branch_id' => $locked->branch_id,
                'user_id' => $user->id,
                'action' => 'shift.closed',
                'auditable_type' => Shift::class,
                'auditable_id' => $locked->id,
                'new_values' => [
                    'expected_cash' => $expected,
                    'counted_cash' => $counted,
                    'variance' => $variance,
                ],
                'created_at' => now('UTC'),
            ]);

            return $locked->fresh();
        }, 3);
    }
}
