<?php

namespace Matcha\Api\Validator\Rules;

use Matcha\Api\Validator\RuleInterface;

final class Regex implements RuleInterface
{
    public function __construct(
        private readonly string $pattern,
        private readonly ?string $message = null,
    ) {
    }

    public function validate(string $field, mixed $value, array $data): ?string
    {
        if (!is_string($value)) {
            return "$field must be a string";
        }

        $result = preg_match($this->pattern, $value);

        if ($result === false) {
            throw new \LogicException("Invalid regex pattern for field $field: {$this->pattern}");
        }

        return $result === 1
            ? null
            : ($this->message ?? "$field has an invalid format");
    }
}