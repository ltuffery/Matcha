<?php

namespace Matcha\Api\Validator;

use Matcha\Api\Validator\Rules\Required;
use Matcha\Api\Validator\Rules\StringRule;
use Matcha\Api\Validator\Rules\Nullable;
use Matcha\Api\Validator\Rules\Regex;
use Matcha\Api\Validator\Rules\Email;
use Matcha\Api\Validator\Rules\Password;
use Matcha\Api\Validator\Rules\MaxLength;
use Matcha\Api\Validator\Rules\Date;
use Matcha\Api\Validator\Rules\Adult;
use Matcha\Api\Validator\Rules\In;

final class Rule
{
    public static function required(): RuleInterface
    {
        return new Required();
    }

    public static function string(): RuleInterface
    {
        return new StringRule();
    }

    public static function nullable(): RuleInterface
    {
        return new Nullable();
    }

    public static function regex(string $pattern, ?string $message = null): RuleInterface
    {
        return new Regex($pattern, $message);
    }

    public static function email(?string $message = null): RuleInterface
    {
        return new Email($message);
    }

    public static function password(): RuleInterface
    {
        return new Password();
    }

    public static function maxLength(int $max, ?string $message = null): RuleInterface
    {
        return new MaxLength($max, $message);
    }

    public static function date(string $format = 'Y-m-d', ?string $message = null): RuleInterface
    {
        return new Date($format, $message);
    }

    public static function adult(int $minAge = 18, ?string $message = null): RuleInterface
    {
        return new Adult($minAge, $message);
    }

    public static function in(array $allowed, ?string $message = null): RuleInterface
    {
        return new In($allowed, $message);
    }
}