<?php

namespace App\Policies;

use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\User;

class AttendancePolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return $user->isKepsek() || $user->isWaliKelas() || $user->isOperatorGerbang();
    }

    public function view(User $user, Attendance $attendance): bool
    {
        if ($user->isKepsek() || $user->isOperatorGerbang()) {
            return true;
        }

        return $user->isWaliKelas()
            && $attendance->classroom?->homeroom_teacher_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isWaliKelas() || $user->isOperatorGerbang();
    }

    public function recordForClassroom(User $user, Classroom $classroom): bool
    {
        return $user->isWaliKelas() && $classroom->homeroom_teacher_id === $user->id;
    }

    public function update(User $user, Attendance $attendance): bool
    {
        return $user->isWaliKelas()
            && $attendance->classroom?->homeroom_teacher_id === $user->id;
    }

    public function delete(User $user, Attendance $attendance): bool
    {
        return false;
    }

    public function restore(User $user, Attendance $attendance): bool
    {
        return false;
    }

    public function forceDelete(User $user, Attendance $attendance): bool
    {
        return false;
    }
}
