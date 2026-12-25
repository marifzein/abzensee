<?php

namespace App\Policies;

use App\Models\Classroom;
use App\Models\User;

class ClassroomPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return $user->isKepsek() || $user->isWaliKelas();
    }

    public function view(User $user, Classroom $classroom): bool
    {
        if ($user->isKepsek()) {
            return true;
        }

        return $user->isWaliKelas() && $classroom->homeroom_teacher_id === $user->id;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Classroom $classroom): bool
    {
        return false;
    }

    public function delete(User $user, Classroom $classroom): bool
    {
        return false;
    }

    public function restore(User $user, Classroom $classroom): bool
    {
        return false;
    }

    public function forceDelete(User $user, Classroom $classroom): bool
    {
        return false;
    }
}
