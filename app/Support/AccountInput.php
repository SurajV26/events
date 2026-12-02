<?php

namespace App\Support;

use Closure;
use Illuminate\Validation\Rule;

class AccountInput
{
    public static function username(string $username): string
    {
        return strtolower(trim($username));
    }

    public static function rules(?int $companyId = null): array
    {
        $username = ['required', 'string', 'min:3', 'max:40', 'regex:/\A[a-z0-9][a-z0-9._-]*\z/'];

        if ($companyId !== null) {
            $username[] = Rule::unique('users', 'username')->where('company_id', $companyId);
        }

        return [
            'name' => ['required', 'string', 'max:120'],
            'username' => $username,
            'password' => [
                'required', 'string', 'min:12',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && strlen($value) > 72) {
                        $fail('The password must fit within 72 bytes.');
                    }
                },
            ],
        ];
    }
}
