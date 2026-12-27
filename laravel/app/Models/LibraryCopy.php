<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LibraryCopy extends Model
{
    protected $table = 'library_copies';

    protected $guarded = [];

    public function book(): BelongsTo
    {
        return $this->belongsTo(LibraryBook::class, 'book_id');
    }

    public function loans(): HasMany
    {
        return $this->hasMany(LibraryLoan::class, 'copy_id');
    }

    public function activeLoan(): ?LibraryLoan
    {
        return $this->loans()->whereIn('status', ['active', 'overdue'])->latest('id')->first();
    }
}
