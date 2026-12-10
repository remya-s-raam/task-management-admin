<?php

declare(strict_types=1);

namespace App\Enums;

enum TaskStatus: string
{
    case PENDING = 'PENDING';
    case IN_PROGRESS = 'IN_PROGRESS';
    case DONE = 'DONE';
    case OVERDUE = 'OVERDUE';
    case CLOSED = 'CLOSED';

    public function isTerminal(): bool
    {
        return match ($this) {
            self::DONE,
            self::CLOSED => true,

            default => false,
        };
    }

    public function canBecomeOverdue(): bool
    {
        return match ($this) {
            self::PENDING,
            self::IN_PROGRESS => true,

            default => false,
        };
    }

    public function allowedTransitions(): array
    {
        return match ($this) {
            self::PENDING => [
                self::IN_PROGRESS,
                self::DONE,
                self::OVERDUE,
            ],

            self::IN_PROGRESS => [
                self::DONE,
                self::OVERDUE,
            ],

            self::OVERDUE => [
                self::CLOSED,
            ],

            self::DONE,
            self::CLOSED => [],
        };
    }

    public function canTransitionTo(self $status): bool
    {
        return in_array(
            $status,
            $this->allowedTransitions(),
            true
        );
    }
}