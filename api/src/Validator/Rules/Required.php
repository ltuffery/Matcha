<?php

namespace Matcha\Api\Validator\Rules;

use Matcha\Api\Validator\RuleInterface;

final class Required implements RuleInterface
{
    public function validate(string $field, mixed $value, array $data): ?string
    {
        $missing = $value === null
            || (is_string($value) && trim($value) === '')
            || $value === [];

        return $missing ? "$field is required" : null;
    }
}