<?php

namespace App\Support;

use DateTimeInterface;

class IndonesiaCalendar
{
    private const FIXED_CELEBRATIONS = [
        '01-01' => ['name' => 'Tahun Baru Masehi', 'theme' => 'new-year'],
        '04-21' => ['name' => 'Hari Kartini', 'theme' => 'kartini'],
        '05-02' => ['name' => 'Hari Pendidikan Nasional', 'theme' => 'education'],
        '05-20' => ['name' => 'Hari Kebangkitan Nasional', 'theme' => 'awakening'],
        '06-01' => ['name' => 'Hari Lahir Pancasila', 'theme' => 'pancasila'],
        '08-17' => ['name' => 'Hari Kemerdekaan Indonesia', 'theme' => 'independence'],
        '10-01' => ['name' => 'Hari Kesaktian Pancasila', 'theme' => 'pancasila'],
        '10-28' => ['name' => 'Hari Sumpah Pemuda', 'theme' => 'youth'],
        '11-10' => ['name' => 'Hari Pahlawan', 'theme' => 'heroes'],
        '11-25' => ['name' => 'Hari Guru Nasional', 'theme' => 'teachers'],
        '12-22' => ['name' => 'Hari Ibu', 'theme' => 'mothers'],
    ];

    public static function celebrationFor(DateTimeInterface $date): ?array
    {
        return self::FIXED_CELEBRATIONS[$date->format('m-d')] ?? null;
    }
}
