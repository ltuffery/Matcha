<?php

namespace Matcha\Api\Validator\Rules;

use InvalidArgumentException;
use Matcha\Api\Validator\RuleInterface;

final class MaxLength implements RuleInterface
{
    public function __construct(
        private readonly int $max,
        private readonly ?string $message = null,
    ) {
        if ($max < 0) {
            throw new InvalidArgumentException('MaxLength: max must be >= 0');
        }
    }

    public function validate(string $field, mixed $value, array $data): ?string
    {
        if (!is_string($value)) {
            return "$field must be a string";
        }

        if (mb_strlen($value) > $this->max) {
            return $this->message ?? "$field must be at most {$this->max} characters";
        }

        return null;
    }
}