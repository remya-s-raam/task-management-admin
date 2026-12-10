<?php

declare(strict_types=1);

namespace App\Http\Requests\Task;

use App\Enums\TaskPriority;
use App\Enums\UserRole;
use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(
            'create',
            Task::class
        );
    }

    public function rules(): array
    {
        return [
            'title' => [
                'required',
                'string',
                'min:3',
                'max:255',
            ],

            'description' => [
                'required',
                'string',
                'max:5000',
            ],

            'priority' => [
                'required',
                Rule::enum(TaskPriority::class),
            ],

            'due_date' => [
                'bail',
                'required',
                'date_format:Y-m-d\TH:i:s\Z',
                'after:now',
            ],

            'assigned_to' => [
                'required',
                'integer',
                Rule::exists('users', 'id')
                    ->where('role', UserRole::USER->value),
            ],

            'status' => ['missing'],
            'project_id' => ['missing'],
            'created_by' => ['missing'],
            'id' => ['missing'],
            'created_at' => ['missing'],
            'updated_at' => ['missing'],
        ];
    }

    public function messages(): array
    {
        return [
            'assigned_to.exists' =>
                'The selected user is not available for task assignment.',

            'due_date.after' =>
                'The task deadline must be in the future.',

            'due_date.date_format' =>
                'The deadline must be a UTC ISO 8601 timestamp.',

            'status.missing' =>
                'New tasks automatically receive PENDING status.',
        ];
    }
}