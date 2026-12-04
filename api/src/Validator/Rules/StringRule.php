<?php

namespace Matcha\Api\Validator\Rules;

use Matcha\Api\Validator\RuleInterface;

final class StringRule implements RuleInterface
{
    public function validate(string $field, mixed $value, array $data): ?string
    {
        return is_string($value) ? null : "$field must be a string";
    }
}