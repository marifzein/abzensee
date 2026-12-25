<?php

namespace App\Policies;

use App\Models\Gate;
use App\Models\User;

class GatePolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return $user->isKepsek() || $user->isOperatorGerbang();
    }

    public function view(User $user, Gate $gate): bool
    {
        return $user->isKepsek() || $user->isOperatorGerbang();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Gate $gate): bool
    {
        return false;
    }

    public function delete(User $user, Gate $gate): bool
    {
        return false;
    }

    public function restore(User $user, Gate $gate): bool
    {
        return false;
    }

    public function forceDelete(User $user, Gate $gate): bool
    {
        return false;
    }
}
