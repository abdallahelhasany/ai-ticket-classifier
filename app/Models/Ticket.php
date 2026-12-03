<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'subject', 'body', 'requester', 'source', 'status',
    'category', 'priority', 'team', 'routed_team',
    'predicted_category', 'predicted_priority', 'predicted_team',
    'category_confidence', 'priority_confidence', 'team_confidence',
    'classifier', 'explanation', 'reviewed_by', 'reviewed_at',
])]
class Ticket extends Model
{
    public const ROUTED = 'routed';

    public const NEEDS_REVIEW = 'needs_review';

    public const REVIEWED = 'reviewed';

    protected function casts(): array
    {
        return [
            'explanation' => 'array',
            'reviewed_at' => 'datetime',
            'category_confidence' => 'float',
            'priority_confidence' => 'float',
            'team_confidence' => 'float',
        ];
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(Correction::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function text(): string
    {
        return $this->subject."\n".$this->body;
    }

    public function isReviewed(): bool
    {
        return $this->status === self::REVIEWED;
    }

    public function needsReview(): bool
    {
        return $this->status === self::NEEDS_REVIEW;
    }

    public function confidenceFor(string $dimension): float
    {
        return $this->{$dimension.'_confidence'};
    }
}
