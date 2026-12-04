<?php

namespace Matcha\Api\Validator\Rules;

use Matcha\Api\Validator\RuleInterface;

final class Nullable implements RuleInterface
{
    // Jamais appelée : le Validator la traite à part.
    public function validate(string $field, mixed $value, array $data): ?string
    {
        return null;
    }
}