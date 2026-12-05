<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class FirmaPng implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $prefix = 'data:image/png;base64,';
        $image = is_string($value) && str_starts_with($value, $prefix)
            ? base64_decode(substr($value, strlen($prefix)), true)
            : false;

        if (! $image || (@getimagesizefromstring($image)[2] ?? null) !== IMAGETYPE_PNG) {
            $fail('La firma debe ser una imagen PNG válida.');
        }
    }
}
