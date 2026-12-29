<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isGlobalRole = $this->isGlobalRole();

        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'unique:users,email'],
            'role' => ['required', 'exists:roles,name'],

            'branch_id' => $isGlobalRole
                ? ['nullable', 'integer', 'exists:branches,id']
                : ['required', 'integer', 'exists:branches,id'],
        ];
    }

    private function isGlobalRole(): bool
    {
        return in_array((string) $this->input('role'), ['Super Admin', 'Admin'], true);
    }
}
