<?php

namespace Matcha\Api\Validator;

use DateTimeImmutable;
use DateTimeZone;
use Flight;
use Matcha\Api\Exceptions\InvalidDataException;
use Matcha\Api\Policies\PasswordPolicy;

final class UserValidator
{
    private static function fail(string $message): never
    {
        Flight::json(['code' => 0, 'message' => $message], 422);

        throw new InvalidDataException(0, $message);
    }

    private static function birthdayFail(string $value, string $reason): never
    {
        $message = "$value $reason";

        Flight::json(['code' => 0, 'message' => $message], 422);

        throw new InvalidDataException(0, $message);
    }

    public static function username(): void
    {
        $data = Flight::request()->data;
        $username = $data->username;

        if (!is_string($username)) {
            self::fail('password must be a string');
        }

        if (!preg_match('/^[a-zA-Z0-9.]{5,25}$/', $username)) {
            self::fail('This username not following rules');
        }
    }

    public static function gender(): void
    {
        $gender = Flight::request()->data->gender;

        if (!is_string($gender) || !in_array($gender, ['M', 'F', 'O'], true)) {
            self::fail('gender must be one of: M, F, O');
        }
    }

    public static function biography(): void
    {
        $bio = Flight::request()->data->biography;

        if (!is_string($bio)) {
            self::fail('biography must be a string');
        }

        if (mb_strlen($bio) > 142) {
            self::fail('biography must be at most 142 characters');
        }
    }

    public static function password(): void
    {
        $data = Flight::request()->data;
        $password = $data->password;

        if (!is_string($password)) {
            self::fail('password must be a string');
        }

        $error = PasswordPolicy::validate($password, [
            $data->username ?? '',
            $data->first_name ?? '',
            $data->last_name ?? '',
            explode('@', (string) ($data->email ?? ''))[0],
        ]);

        if ($error !== null) {
            self::fail($error);
        }
    }

    public static function isAdult(int $minAge = 18): void
    {
        $birthDate = Flight::request()->data->birthday;
        $tz = new DateTimeZone('Europe/Paris');

        $date = is_string($birthDate)
            ? DateTimeImmutable::createFromFormat('!Y-m-d', $birthDate, $tz)
            : false;
        $errors = DateTimeImmutable::getLastErrors();

        if (
            $date === false
            || ($errors && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d') !== $birthDate
        ) {
            self::birthdayFail(is_string($birthDate) ? $birthDate : 'value', 'is not a valid birthdate');
        }

        $today = new DateTimeImmutable('today', $tz);

        if ($date > $today) {
            self::birthdayFail($birthDate, 'is not a valid birthdate');
        }

        if ($date->diff($today)->y < $minAge) {
            self::birthdayFail($birthDate, "must be at least $minAge years old");
        }
    }
}