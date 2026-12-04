<?php

namespace Matcha\Api\Validator;

final class Validator
{
    /**
     * @param array<string, mixed>           $data  data to be validated
     * @param array<string, RuleInterface[]> $rules rules by field
     * @return array<string, mixed> the validated data
     * @throws ValidationException
     */
    public static function validate(array $data, array $rules): array
    {
        $errors = [];
        $validated = [];

        foreach ($rules as $field => $fieldRules) {
            $value = $data[$field] ?? null;

            foreach ($fieldRules as $rule) {
                // Nullable : if the value is absent, the following rules are skipped
                if ($rule instanceof Rules\Nullable) {
                    if (self::isAbsent($value)) {
                        break;
                    }
                    continue;
                }

                $error = $rule->validate($field, $value, $data);

                if ($error !== null) {
                    $errors[$field][] = $error;
                    break;
                }
            }

            if (!isset($errors[$field]) && array_key_exists($field, $data)) {
                $validated[$field] = $value;
            }
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return $validated;
    }

    private static function isAbsent(mixed $value): bool
    {
        return $value === null
            || (is_string($value) && trim($value) === '')
            || $value === [];
    }
}