<?php

namespace Matcha\Api\Controllers\Auth;

use Exception;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Flight;
use Matcha\Api\Validator\Rule;
use Matcha\Api\Validator\Validator;

class VerifyTokenController
{
    public function store(): void
    {
        $data = Validator::validate(
            (array) Flight::request()->data->getData(),
            [
                'token' => [
                    Rule::required(),
                    Rule::string(),
                    Rule::maxLength(2048),
                    Rule::regex('/^[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+$/D', 'Invalid token')],
            ]);
        try {
            JWT::decode($data['token'], new Key(getenv('SECRET_KEY'), 'HS256'));

            Flight::json([
                'success' => true,
            ]);
        } catch (Exception) {
            Flight::json([
                'success' => false,
            ]);
        }
    }
}
