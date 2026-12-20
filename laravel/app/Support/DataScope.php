<?php

namespace App\Support;

enum DataScope: string
{
    case All = 'all';
    case School = 'school';
    case Assigned = 'assigned';
    case Own = 'own';
    case Children = 'children';
    case Position = 'position';

    public function label(): string
    {
        return match ($this) {
            self::All => 'Semua data',
            self::School => 'Satu sekolah',
            self::Assigned => 'Kelas/mapel yang ditugaskan',
            self::Own => 'Data sendiri',
            self::Children => 'Anak yang terverifikasi',
            self::Position => 'Sesuai jabatan/penugasan',
        };
    }

    /**
     * Scope yang sumber datanya belum tersedia tidak boleh memberi akses.
     * children: menunggu relasi orang tua-anak terverifikasi (FASE 4).
     * position: menunggu data employee_positions.
     */
    public function isEnforceable(): bool
    {
        return match ($this) {
            self::Children, self::Position => false,
            default => true,
        };
    }

    public static function values(): array
    {
        return array_map(fn (self $scope) => $scope->value, self::cases());
    }
}
