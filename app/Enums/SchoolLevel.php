<?php

namespace App\Enums;

enum SchoolLevel: string
{
    case MiSd = 'mi_sd';
    case MtsSmp = 'mts_smp';
    case MaSmaSmk = 'ma_sma_smk';

    public function label(): string
    {
        return match ($this) {
            self::MiSd => 'MI / SD (Kelas 1–6)',
            self::MtsSmp => 'MTs / SMP (Kelas 7–9)',
            self::MaSmaSmk => 'MA / SMA / SMK (Kelas 10–12)',
        };
    }

    public function minGrade(): int
    {
        return match ($this) {
            self::MiSd => 1,
            self::MtsSmp => 7,
            self::MaSmaSmk => 10,
        };
    }

    public function maxGrade(): int
    {
        return match ($this) {
            self::MiSd => 6,
            self::MtsSmp => 9,
            self::MaSmaSmk => 12,
        };
    }

    /**
     * @return list<int>
     */
    public function grades(): array
    {
        return range($this->minGrade(), $this->maxGrade());
    }
}
