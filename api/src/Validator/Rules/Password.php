<?php

namespace Matcha\Api\Validator\Rules;

use Matcha\Api\Policies\PasswordPolicy;
use Matcha\Api\Validator\RuleInterface;

final class Password implements RuleInterface
{
    /**
     * @param string[] $contextFields fields whose content is forbidden in the password
     */
    public function __construct(
        private readonly array $contextFields = ['username', 'first_name', 'last_name', 'email'],
    ) {
    }

    public function validate(string $field, mixed $value, array $data): ?string
    {
        if (!is_string($value)) {
            return "$field must be a string";
        }

        return PasswordPolicy::validate($value, $this->buildContext($data));
    }

    /** @return string[] */
    private function buildContext(array $data): array
    {
        $context = [];

        foreach ($this->contextFields as $name) {
            $raw = $data[$name] ?? null;

            if (!is_string($raw)) {
                continue;
            }

            if ($name === 'email') {
                // "swotex21+tg212@gmail.com" devient "swotex21"
                $raw = explode('+', explode('@', $raw)[0])[0];
            }

            $context[] = $raw;
        }

        return $context;
    }
}