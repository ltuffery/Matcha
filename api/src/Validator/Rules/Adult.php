<?php

namespace Matcha\Api\Validator\Rules;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Matcha\Api\Validator\RuleInterface;

final class Adult implements RuleInterface
{
    private const FORMAT = 'Y-m-d';

    public function __construct(
        private readonly int $minAge = 18,
        private readonly ?string $message = null,
        private readonly ?DateTimeImmutable $today = null,
    ) {
        if ($minAge < 0) {
            throw new InvalidArgumentException('Adult: minAge must be >= 0');
        }
    }

    public function validate(string $field, mixed $value, array $data): ?string
    {
        if (!is_string($value)) {
            return "$field must be a string";
        }

        $tz = new DateTimeZone('Europe/Paris');

        $date = DateTimeImmutable::createFromFormat('!' . self::FORMAT, $value, $tz);

        if ($date === false || $date->format(self::FORMAT) !== $value) {
            return "$field must be a valid date (" . self::FORMAT . ')';
        }

        $today = ($this->today ?? new DateTimeImmutable('today', $tz))->setTime(0, 0);

        if ($date > $today) {
            return "$field cannot be in the future";
        }

        if ($date->diff($today)->y < $this->minAge) {
            return $this->message ?? "You must be at least {$this->minAge} years old";
        }

        return null;
    }
}