<?php

declare(strict_types=1);

namespace App\Http\Requests\User;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;

class UpdateUserRequest extends UserRequest
{
    public function authorize(): bool
    {
        $user = $this->target();

        return $user !== null && ($this->user()?->can('update', $user) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->profileRules();
    }

    /**
     * Prevent an admin from removing their own admin access.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $target = $this->target();
                $actor = $this->user();

                if ($target === null || $actor === null) {
                    return;
                }

                if ($this->input('role') !== $target->role->value && ! $actor->can('changeRole', $target)) {
                    $validator->errors()->add('role', 'Anda tidak dapat mengubah peran akun sendiri.');
                }
            },
        ];
    }
}
