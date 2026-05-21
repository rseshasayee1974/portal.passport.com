<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('application');
        return [
            'app_name' => 'required|string|max:255',
            'app_code' => 'required|string|max:100|unique:applications,app_code,' . ($id ?? 'NULL') . ',id',
            'domain' => 'required|url|max:255',
            'description' => 'nullable|string',
            'status' => 'nullable|in:active,inactive'
        ];
    }
}
