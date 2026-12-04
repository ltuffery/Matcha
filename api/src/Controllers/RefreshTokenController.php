<?php

namespace Matcha\Api\Controllers;

use Exception;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Flight;
use Matcha\Api\Model\User;
use Matcha\Api\Validator\Rule;
use Matcha\Api\Validator\Validator;
use stdClass;

class RefreshTokenController
{
    public function store(): void
    {
        $data = Validator::validate(
            (array) Flight::request()->data->getData(),
            [
                'refresh' => [
                    Rule::required(),
                    Rule::string(),
                    Rule::maxLength(2048),
                    Rule::regex('/^[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+$/D', 'Invalid token')
                ],
            ]
        );

        try {
            $token = JWT::decode($data['refresh'], new Key(getenv('SECRET_KEY'), 'HS256'));

            if (!$this->validIp($token)) {
                Flight::json([
                    'success' => false,
                    'error' => 'Unauthorized',
                ], 401);

                return;
            }

            $user = User::morph([
                'username' => $token->username,
            ]);

            Flight::json([
                'success' => true,
                'token' => $user->generateJWT(),
            ]);
        } catch (Exception) {
            Flight::json([
                'success' => false,
                'error' => 'Unauthorized',
            ], 401);
        }
    }

    private function validIp(stdClass $token): bool
    {
        $ip = Flight::request()->ip;

        return $ip == $token->ip;
    }
}
