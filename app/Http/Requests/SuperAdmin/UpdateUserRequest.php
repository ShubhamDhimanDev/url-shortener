<?php

namespace App\Http\Requests\SuperAdmin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole('super_admin');
    }

    public function rules(): array
    {
        return self::rulesFor($this->route('user'));
    }

    public static function rulesFor(User $user): array
    {
        return [
            'name'      => ['required', 'string', 'max:255'],
            'email'     => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password'  => ['nullable', 'string', 'min:8', 'confirmed'],
            'role'      => ['nullable', 'string', 'exists:roles,name'],
            'timezone'  => ['nullable', 'string', 'max:64'],
            'locale'    => ['nullable', 'string', 'max:10'],
            'is_active' => ['boolean'],
        ];
    }
}
