<?php

namespace App\Rules;

use App\Support\Cnpj;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class CnpjValido implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! Cnpj::valido(is_string($value) ? $value : null)) {
            $fail('O CNPJ informado não é válido. Confira os dígitos.');
        }
    }
}
