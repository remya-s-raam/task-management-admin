<?php

declare(strict_types=1);

namespace App\Http\Requests\Project;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(
            'create',
            Project::class
        );
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'min:3',
                'max:255',
            ],

            'description' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'created_by' => ['missing'],

            'id' => ['missing'],

            'created_at' => ['missing'],

            'updated_at' => ['missing'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'The project name is required.',

            'name.min' => 'The project name must contain at least 3 characters.',

            'created_by.missing' => 'The project creator cannot be specified manually.',
        ];
    }
}