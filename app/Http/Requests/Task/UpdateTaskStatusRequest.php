<?php

declare(strict_types=1);

namespace App\Http\Requests\Task;

use App\Enums\TaskStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateTaskStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize(
            'updateStatus',
            $this->route('task')
        );

        return true;
    }

    public function rules(): array
    {
        return [
            'status' => [
                'required',
                'string',
                Rule::in([
                    TaskStatus::IN_PROGRESS->value,
                    TaskStatus::DONE->value,
                ]),
            ],

            'title' => ['missing'],
            'description' => ['missing'],
            'priority' => ['missing'],
            'due_date' => ['missing'],
            'assigned_to' => ['missing'],
            'project_id' => ['missing'],
            'created_by' => ['missing'],
            'id' => ['missing'],
        ];
    }
}