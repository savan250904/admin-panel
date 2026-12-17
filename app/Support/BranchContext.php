<?php

namespace App\Support;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Support\Collection;

class BranchContext
{
    public const SESSION_KEY = 'retailnexa.active_branch_scope';

    /**
     * Resolve the active branch selection ('all' or numeric branch id string) authorized for user.
     */
    public function currentSelection(User $user): string
    {
        $accessible = $user->accessibleBranches();
        $stored = session(self::SESSION_KEY);

        if ($stored === 'all' && $user->hasPermission('branches.switch_any')) {
            return 'all';
        }

        if (is_numeric($stored)) {
            $branchId = (int) $stored;
            if ($accessible->contains('id', $branchId)) {
                return (string) $branchId;
            }
        }

        $defaultBranch = $user->branches()->wherePivot('is_default', true)->first()
            ?? $accessible->first();

        if (! $defaultBranch) {
            return 'none';
        }

        $selection = (string) $defaultBranch->id;
        session([self::SESSION_KEY => $selection]);

        return $selection;
    }

    /**
     * Return concrete Branch IDs authorized for current scope.
     *
     * @return array<int, int>
     */
    public function scopedBranchIds(User $user): array
    {
        $selection = $this->currentSelection($user);
        $accessible = $user->accessibleBranches();

        if ($selection === 'all' && $user->hasPermission('branches.switch_any')) {
            return $accessible->pluck('id')->map(fn ($id): int => (int) $id)->all();
        }

        if (is_numeric($selection)) {
            $branchId = (int) $selection;
            if ($accessible->contains('id', $branchId)) {
                return [$branchId];
            }
        }

        return [];
    }

    /**
     * Resolve a single concrete active Branch (required for POS, shifts, and stock adjustments).
     */
    public function activeBranch(User $user): ?Branch
    {
        $selection = $this->currentSelection($user);
        $accessible = $user->accessibleBranches();

        if (is_numeric($selection)) {
            $found = $accessible->firstWhere('id', (int) $selection);
            if ($found instanceof Branch) {
                return $found;
            }
        }

        /** @var Branch|null $fallback */
        $fallback = $user->branches()->wherePivot('is_default', true)->first() ?? $accessible->first();

        return $fallback;
    }

    public function switchScope(User $user, string $target): void
    {
        if ($target === 'all') {
            if (! $user->hasPermission('branches.switch_any')) {
                abort(403, 'You are not authorized to view all branches.');
            }
            session([self::SESSION_KEY => 'all']);

            return;
        }

        if (! ctype_digit($target)) {
            abort(422, 'Invalid branch identifier.');
        }

        $branchId = (int) $target;
        if (! $user->canAccessBranch($branchId)) {
            abort(403, 'You are not authorized to access the selected branch.');
        }

        session([self::SESSION_KEY => (string) $branchId]);
    }

    /**
     * @return Collection<int, Branch>
     */
    public function accessibleBranches(User $user): Collection
    {
        return $user->accessibleBranches();
    }
}
