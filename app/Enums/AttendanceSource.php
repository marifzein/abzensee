<?php

namespace App\Enums;

enum AttendanceSource: string
{
    case GateScan = 'gate_scan';
    case TeacherFailover = 'teacher_failover';
    case AdminManual = 'admin_manual';

    public function label(): string
    {
        return match ($this) {
            self::GateScan => 'Scan Gerbang',
            self::TeacherFailover => 'Failover Wali Kelas',
            self::AdminManual => 'Input Manual Admin',
        };
    }
}
