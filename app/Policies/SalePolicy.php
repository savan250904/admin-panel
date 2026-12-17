<?php

namespace App\Policies;

use App\Models\Sale;
use App\Models\User;

class SalePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('sales.view') || $user->hasPermission('pos.sell');
    }

    public function view(User $user, Sale $sale): bool
    {
        if (! $this->viewAny($user)) {
            return false;
        }

        if ($user->business_id !== $sale->business_id) {
            return false;
        }

        return $user->canAccessBranch((int) $sale->branch_id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('pos.sell');
    }
}
