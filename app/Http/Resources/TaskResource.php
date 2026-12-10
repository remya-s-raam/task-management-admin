<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaskResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'project_id' => $this->project_id,

            'title' => $this->title,

            'description' => $this->description,

            'status' => $this->status->value,

            'priority' => $this->priority->value,

            'due_date' => $this->due_date->toISOString(),

            'assigned_to' => $this->assigned_to,

            'is_past_due' => $this->isPastDue(),

            'project' => $this->whenLoaded(
                'project',
                fn () => [
                    'id' => $this->project->id,
                    'name' => $this->project->name,
                ]
            ),

            'assignee' => $this->whenLoaded(
                'assignee',
                fn () => [
                    'id' => $this->assignee->id,
                    'name' => $this->assignee->name,
                ]
            ),

            'creator' => $this->whenLoaded(
                'creator',
                fn () => [
                    'id' => $this->creator->id,
                    'name' => $this->creator->name,
                ]
            ),

            'created_at' => $this->created_at?->toISOString(),

            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}