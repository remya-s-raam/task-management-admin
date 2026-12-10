<?php

declare(strict_types=1);

namespace App\Http\Requests\Task;

use App\Enums\TaskPriority;
use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(
            'update',
            $this->route('task')
        );
    }

    public function rules(): array
    {
        return [
            'title' => [
                'sometimes',
                'required',
                'string',
                'min:3',
                'max:255',
            ],

            'description' => [
                'sometimes',
                'required',
                'string',
                'max:5000',
            ],

            'priority' => [
                'sometimes',
                'required',
                Rule::enum(TaskPriority::class),
            ],

            'due_date' => [
                'bail',
                'sometimes',
                'required',
                'date_format:Y-m-d\TH:i:s\Z',
                'after:now',
            ],

            'assigned_to' => [
                'sometimes',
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
}