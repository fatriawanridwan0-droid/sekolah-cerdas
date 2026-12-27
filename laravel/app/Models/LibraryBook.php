<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LibraryBook extends Model
{
    protected $table = 'library_books';

    protected $guarded = [];

    protected $casts = [
        'fine_enabled' => 'boolean',
        'fine_per_day' => 'decimal:2',
        'physical_copy_count' => 'integer',
        'digital_license_count' => 'integer',
        'digital_file_size' => 'integer',
    ];

    public function copies(): HasMany
    {
        return $this->hasMany(LibraryCopy::class, 'book_id');
    }

    public function loans(): HasMany
    {
        return $this->hasMany(LibraryLoan::class, 'book_id');
    }

    /**
     * Daftar target kelas dalam bentuk array (mis. ["all"] atau ["1","2"]).
     */
    public function targetClassList(): array
    {
        $raw = $this->target_classes;
        if ($raw === null || $raw === '' ) {
            return ['all'];
        }

        $decoded = json_decode((string) $raw, true);
        if (is_array($decoded)) {
            $list = array_values(array_filter(array_map(fn ($v) => is_scalar($v) ? trim((string) $v) : '', $decoded), fn ($v) => $v !== ''));
            return $list === [] ? ['all'] : $list;
        }

        $list = array_values(array_filter(array_map('trim', explode(',', (string) $raw)), fn ($v) => $v !== ''));
        return $list === [] ? ['all'] : $list;
    }

    public function isDigital(): bool
    {
        return $this->book_type === 'digital';
    }

    public function isPhysical(): bool
    {
        return $this->book_type === 'fisik';
    }
}
