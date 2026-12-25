<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Classroom;
use App\Models\Gate;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('DatabaseSeeder hanya diizinkan pada environment local atau testing.');
        }

        $defaultPassword = env('SEED_DEFAULT_PASSWORD');

        if (! is_string($defaultPassword) || trim($defaultPassword) === '') {
            throw new RuntimeException('SEED_DEFAULT_PASSWORD harus diset di .env sebelum menjalankan DatabaseSeeder.');
        }

        $hashedPassword = Hash::make($defaultPassword);

        $admin = User::updateOrCreate(
            ['email' => 'admin@min.sch.id'],
            [
                'name' => 'Admin Madrasah',
                'password' => $hashedPassword,
                'role' => UserRole::Admin,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'kepsek@min.sch.id'],
            [
                'name' => 'Kepala Madrasah',
                'password' => $hashedPassword,
                'role' => UserRole::Kepsek,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'gerbang1@min.sch.id'],
            [
                'name' => 'Operator Gerbang Depan',
                'password' => $hashedPassword,
                'role' => UserRole::OperatorGerbang,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'gerbang2@min.sch.id'],
            [
                'name' => 'Operator Gerbang Belakang',
                'password' => $hashedPassword,
                'role' => UserRole::OperatorGerbang,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $waliKelas1 = User::updateOrCreate(
            ['email' => 'walikelas1@min.sch.id'],
            [
                'name' => 'Siti Aminah, S.Pd.I',
                'password' => $hashedPassword,
                'role' => UserRole::WaliKelas,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $waliKelas2 = User::updateOrCreate(
            ['email' => 'walikelas2@min.sch.id'],
            [
                'name' => 'Ahmad Fauzi, S.Pd',
                'password' => $hashedPassword,
                'role' => UserRole::WaliKelas,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        Gate::updateOrCreate(
            ['code' => 'GERBANG-DEPAN'],
            ['name' => 'Gerbang Depan', 'is_active' => true]
        );

        Gate::updateOrCreate(
            ['code' => 'GERBANG-BELAKANG'],
            ['name' => 'Gerbang Belakang', 'is_active' => true]
        );

        // Satu wali kelas bisa mengampu lebih dari satu rombel (hasMany).
        $classroomSpecs = [
            ['name' => '1A', 'grade_level' => 1, 'homeroom_teacher_id' => $waliKelas1->id],
            ['name' => '2A', 'grade_level' => 2, 'homeroom_teacher_id' => $waliKelas1->id],
            ['name' => '3A', 'grade_level' => 3, 'homeroom_teacher_id' => $waliKelas2->id],
            ['name' => '4A', 'grade_level' => 4, 'homeroom_teacher_id' => $waliKelas2->id],
            ['name' => '5A', 'grade_level' => 5, 'homeroom_teacher_id' => null],
            ['name' => '6A', 'grade_level' => 6, 'homeroom_teacher_id' => null],
        ];

        $classrooms = [];
        foreach ($classroomSpecs as $spec) {
            $classrooms[$spec['name']] = Classroom::updateOrCreate(
                ['name' => $spec['name']],
                [
                    'grade_level' => $spec['grade_level'],
                    'homeroom_teacher_id' => $spec['homeroom_teacher_id'],
                ]
            );
        }

        $sampleStudents = [
            '1A' => ['Aisyah Putri', 'Muhammad Fatih', 'Zahra Nabila', 'Rafka Pratama', 'Khadijah Azzahra'],
            '2A' => ['Ibrahim Al-Faruq', 'Naila Safira', 'Rayyan Hakim', 'Salma Khairunnisa', 'Zayd Al-Ghifari'],
            '3A' => ['Hafizh Ramadhan', 'Aulia Rahma', 'Daffa Aditya', 'Maryam Salsabila', 'Fajar Nugroho'],
            '4A' => ['Naufal Rizky', 'Shafira Maulida', 'Ilham Maulana', 'Yasmin Amelia', 'Bilal Arsyad'],
            '5A' => ['Farhan Syahputra', 'Qonita Humaira', 'Rizki Hidayat', 'Alifah Nuraini', 'bagas Setiawan'],
            '6A' => ['Sulaiman Akbar', 'Nadia Kusuma', 'Dzaky Mubarak', 'Tsabita Hanifah', 'Hanif Wijaya'],
        ];

        $sequence = 1;
        foreach ($sampleStudents as $classroomName => $names) {
            $classroom = $classrooms[$classroomName];

            foreach ($names as $studentName) {
                $nisn = sprintf('015%07d', $sequence++);

                Student::firstOrCreate(
                    ['nisn' => $nisn],
                    [
                        'name' => Str::title($studentName),
                        'classroom_id' => $classroom->id,
                        'qr_token' => Str::random(32),
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
