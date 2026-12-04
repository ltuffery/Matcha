<?php

namespace Matcha\Api\Validator\Rules;

use InvalidArgumentException;
use Matcha\Api\Validator\RuleInterface;

final class In implements RuleInterface
{
    /**
     * @param array<int, string|int> $allowed allowed values
     */
    public function __construct(
        private readonly array $allowed,
        private readonly ?string $message = null,
    ) {
        if ($allowed === []) {
            throw new InvalidArgumentException('In: allowed values cannot be empty');
        }
    }

    public function validate(string $field, mixed $value, array $data): ?string
    {
        if (!is_string($value) && !is_int($value)) {
            return $this->message ?? $this->defaultMessage($field);
        }

        if (!in_array($value, $this->allowed, true)) {
            return $this->message ?? $this->defaultMessage($field);
        }

        return null;
    }

    private function defaultMessage(string $field): string
    {
        return "$field must be one of: " . implode(', ', $this->allowed);
    }
}