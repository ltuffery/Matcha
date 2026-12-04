<?php

namespace Matcha\Api\Controllers;

use Flight;
use Matcha\Api\Exceptions\InvalidDataException;
use Matcha\Api\Model\User;
use Matcha\Api\Validator\Rule;
use Matcha\Api\Validator\Validator;

class AuthenticatedSessionController
{
    /**
     * @throws InvalidDataException
     */
    public function store(): void
    {
        $data = Validator::validate(
            (array) Flight::request()->data->getData(),
            [
                'username' => [Rule::required(), Rule::string(), Rule::regex('/^[a-zA-Z0-9.]{5,25}$/D', 'Invalid username')],
                'password' => [Rule::required(), Rule::string()],
            ]
        );

        $user = User::authenticate($data['username'], $data['password']);

        if (is_object($user)) {
            if (!$user->email_verified) {
                Flight::json([
                    'success' => false,
                    'message' => "Your email is not verified",
                ], 403);

                return;
            }

            Flight::json([
                'success' => true,
                'token' => $user->generateJWT(),
                'refresh' => $user->generateRefreshJWT(Flight::request()->ip),
            ]);
        } else {
            Flight::json([
                'success' => false,
                'message' => "Invalid username or password",
            ], 400);
        }
    }
}
