<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AssignRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id' => 'required|integer|exists:users,id',
            'application_id' => 'required|integer|exists:applications,id',
            'role' => 'required|string|exists:roles,role_name',
            'status' => 'nullable|in:active,inactive'
        ];
    }
}
