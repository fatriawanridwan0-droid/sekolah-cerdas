<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LibraryLoan extends Model
{
    protected $table = 'library_loans';

    protected $guarded = [];

    protected $casts = [
        'loan_date' => 'date',
        'due_date' => 'date',
        'return_date' => 'date',
        'started_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function book(): BelongsTo
    {
        return $this->belongsTo(LibraryBook::class, 'book_id');
    }

    public function copy(): BelongsTo
    {
        return $this->belongsTo(LibraryCopy::class, 'copy_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_user_id');
    }

    public function fine(): HasOne
    {
        return $this->hasOne(LibraryFine::class, 'loan_id');
    }

    public function resolvedBook(): ?LibraryBook
    {
        return $this->book ?: $this->copy?->book;
    }

    public function isDigital(): bool
    {
        return $this->loan_type === 'digital';
    }

    public function isOverdue(): bool
    {
        if (! in_array($this->status, ['active', 'overdue'], true)) {
            return false;
        }
        if ($this->loan_type === 'digital') {
            return $this->expires_at !== null && $this->expires_at->isPast();
        }
        if ($this->status === 'overdue') {
            return true;
        }
        return $this->due_date !== null && $this->due_date->lt(now()->startOfDay());
    }
}
