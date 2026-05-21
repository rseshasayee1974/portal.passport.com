<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('user');
        $isCreate = $this->isMethod('post');

        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . ($id ?? 'NULL') . ',id',
            'phone' => 'nullable|string|max:20',
            'password' => $isCreate ? 'required|string|min:6' : 'nullable|string|min:6',
            'status' => 'nullable|in:active,inactive'
        ];
    }
}
