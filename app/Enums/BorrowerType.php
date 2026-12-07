<?php

namespace App\Enums;

enum BorrowerType: string
{
    case Lecturer = 'lecturer';
    case Employee = 'employee';
    case Student = 'student';

    public function label(): string
    {
        return match ($this) {
            self::Lecturer => 'Dosen',
            self::Employee => 'Pegawai',
            self::Student => 'Mahasiswa',
        };
    }
}
