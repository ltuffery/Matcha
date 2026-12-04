<?php

namespace Matcha\Api\Controllers;

use Exception;
use Flight;
use Matcha\Api\Exceptions\InvalidDataException;
use Matcha\Api\Model\User;
use Matcha\Api\Services\MailSender;
use Matcha\Api\Validator\Rule;
use Matcha\Api\Validator\Validator;
use ReflectionException;

class EmailController
{
    /**
     * @throws ReflectionException
     */
    public function emailVerify(): void
    {
        $data = Validator::validate(
            (array) Flight::request()->data->getData(),
            [
                'email' => [Rule::required(), Rule::string(), Rule::email()],
            ]
        );

        $user = User::find([
            'email' => $data['email'],
        ]);

        if ($user == null) {
            Flight::json([
                'success' => false,
                'error' => "this email doesn't exist",
            ], 404);
        } elseif (!$user->email_verified) {
            $mailer = new MailSender($user);
            try {
                $mailer->mailVerify()->send();
            } catch (Exception $e) {
                Flight::json([
                    'success' => false,
                    'message' => "mail sending error",
                ], 422);
                return;
            }

            Flight::json([
                'success' => true,
            ]);
        } else {
            Flight::json([
                'success' => false,
                'message' => "This email is already verified",
            ], 409);
        }
    }

    /**
     * @throws InvalidDataException
     * @throws ReflectionException
     */
    public function verifyToken(): void
    {
        $data = Validator::validate(
            (array) Flight::request()->data->getData(),
            [
                'username' => [
                    Rule::required(),
                    Rule::string(),
                    Rule::regex('/^[a-zA-Z0-9.]{5,25}$/D', 'Invalid username')
                ],
                'token' => [
                    Rule::required(),
                    Rule::string(),
                    Rule::maxLength(2048),
                    Rule::regex('/^[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+$/D', 'Invalid token')
                ],
            ]
        );

        $user = User::find([
            'username' => $data['username'],
        ]);

        if ($user == null) {
            Flight::json([
                'success' => false,
                'message' => "Bad Link (user not found)",
            ], 404);
        } elseif (!$user->email_verified && $user->temporary_email_token == $data['token']) {
            $user->temporary_email_token = "";
            $user->email_verified = true;
            $user->save();
            Flight::json([
                'success' => true,
            ], 201);
        } else {
            Flight::json([
                'success' => false,
                'message' => "Bad Link (Token broken or already verify)",
            ], 400);
        }
    }
}
