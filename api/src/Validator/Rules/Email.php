<?php

namespace Matcha\Api\Validator\Rules;

use Matcha\Api\Validator\RuleInterface;

final class Email implements RuleInterface
{
    private const MAX_LENGTH = 254; // limite RFC 5321 pour une adresse complète

    public function __construct(
        private readonly ?string $message = null,
    ) {
    }

    public function validate(string $field, mixed $value, array $data): ?string
    {
        if (!is_string($value)) {
            return "$field must be a string";
        }

        $message = $this->message ?? "$field must be a valid email address";

        if (strlen($value) > self::MAX_LENGTH) {
            return $message;
        }

        if (filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            return $message;
        }

        return null;
    }
}