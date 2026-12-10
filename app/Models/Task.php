<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Task extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'priority',
        'due_date',
    ];

    protected $attributes = [
        'status' => 'PENDING',
        'priority' => 'MEDIUM',
    ];

    protected function casts(): array
    {
        return [
            'status' => TaskStatus::class,
            'priority' => TaskPriority::class,
            'due_date' => 'immutable_datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'assigned_to'
        );
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }

    public function scopeAssignedTo(
        Builder $query,
        int $userId
    ): Builder {
        return $query->where(
            'assigned_to',
            $userId
        );
    }

    public function scopeOverdue(
        Builder $query
    ): Builder {
        return $query->where(
            'status',
            TaskStatus::OVERDUE->value
        );
    }

    public function scopePastDue(
        Builder $query
    ): Builder {
        return $query
            ->whereIn('status', [
                TaskStatus::PENDING->value,
                TaskStatus::IN_PROGRESS->value,
            ])
            ->where('due_date', '<', now());
    }

    public function isPastDue(): bool
    {
        return $this->due_date->isPast()
            && $this->status->canBecomeOverdue();
    }

    public function isClosed(): bool
    {
        return $this->status === TaskStatus::CLOSED;
    }
}