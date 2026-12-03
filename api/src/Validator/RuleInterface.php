<?php

namespace Matcha\Api\Validator;

interface RuleInterface
{
    /**
     * @param array<string, mixed> $data all datas of the request
     * @return string|null errors message, or null if the value is ok
     */
    public function validate(string $field, mixed $value, array $data): ?string;
}