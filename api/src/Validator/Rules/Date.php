<?php

namespace Matcha\Api\Validator\Rules;

use DateTimeImmutable;
use DateTimeZone;
use Matcha\Api\Validator\RuleInterface;

final class Date implements RuleInterface
{
    public function __construct(
        private readonly string $format = 'Y-m-d',
        private readonly ?string $message = null,
    ) {
    }

    public function validate(string $field, mixed $value, array $data): ?string
    {
        if (!is_string($value)) {
            return "$field must be a string";
        }

        $message = $this->message ?? "$field must be a valid date ({$this->format})";

        $date = DateTimeImmutable::createFromFormat(
            '!' . $this->format,
            $value,
            new DateTimeZone('UTC'),
        );

        if ($date === false) {
            return $message;
        }

        $errors = DateTimeImmutable::getLastErrors();
        if ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) {
            return $message;
        }

        if ($date->format($this->format) !== $value) {
            return $message;
        }

        return null;
    }
}