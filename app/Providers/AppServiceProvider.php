<?php

namespace App\Providers;

use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\Gate as GateModel;
use App\Models\Student;
use App\Models\User;
use App\Policies\AttendancePolicy;
use App\Policies\ClassroomPolicy;
use App\Policies\GatePolicy;
use App\Policies\StudentPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::before(function (User $user, string $ability): ?bool {
            return $user->isSuperAdmin() ? true : null;
        });

        Gate::policy(Classroom::class, ClassroomPolicy::class);
        Gate::policy(Student::class, StudentPolicy::class);
        Gate::policy(Attendance::class, AttendancePolicy::class);
        Gate::policy(GateModel::class, GatePolicy::class);

        Gate::define('access-gate-scanner', fn (User $user): bool => $user->isAdmin() || $user->isOperatorGerbang());
        Gate::define('view-reports', fn (User $user): bool => $user->isAdmin() || $user->isKepsek());
        Gate::define('manage-master-data', fn (User $user): bool => $user->isAdmin());
        Gate::define('input-failover-attendance', function (User $user, Classroom $classroom): bool {
            return $user->isAdmin()
                || ($user->isWaliKelas() && $classroom->homeroom_teacher_id === $user->id);
        });

    }
}
