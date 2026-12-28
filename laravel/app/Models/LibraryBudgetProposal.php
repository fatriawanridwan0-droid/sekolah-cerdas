<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LibraryBudgetProposal extends Model
{
    protected $table = 'library_budget_proposals';

    protected $guarded = [];

    protected $casts = [
        'amount' => 'decimal:2',
        'verified_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    public function proposedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proposed_by');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(LibraryBudgetTransaction::class, 'proposal_id');
    }
}
