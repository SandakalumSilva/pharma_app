<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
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
        $boundUser = $this->route('user');
        $userId = $boundUser instanceof User ? $boundUser->id : $boundUser;
        $isGlobalRole = $this->isGlobalRole();

        return [
            'name' => ['required', 'string', 'max:255'],

            'email' => [
                'required',
                'email',
                Rule::unique('users', 'email')->ignore($userId),
            ],

            'role' => [
                'required',
                'exists:roles,name',
            ],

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
