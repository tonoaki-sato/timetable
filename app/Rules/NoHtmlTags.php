<?php

namespace App\Rules;

use App\Support\Csv\CsvCellSanitizer;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class NoHtmlTags implements ValidationRule
{
    /**
     * 入力値にHTMLタグが含まれていないかを検証する
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && CsvCellSanitizer::hasHtmlTag($value)) {
            $fail(':attributeにHTMLタグを含めることはできません。');
        }
    }
}
