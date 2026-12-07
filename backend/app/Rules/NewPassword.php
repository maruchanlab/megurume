<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class NewPassword implements ValidationRule
{
    public const GUIDANCE = 'パスワードは8文字以上で、半角英字・数字・記号をそれぞれ1文字以上含めてください。';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (mb_strlen($value) < 8
            || ! preg_match('/[A-Za-z]/', $value)
            || ! preg_match('/[0-9]/', $value)
            || ! preg_match('/[[:punct:]]/', $value)) {
            $fail(self::GUIDANCE);
        }
    }
}
