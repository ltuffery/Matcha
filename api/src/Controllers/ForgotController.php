<?php

namespace Matcha\Api\Controllers;

use Flight;
use Matcha\Api\Exceptions\InvalidDataException;
use Matcha\Api\Model\User;
use Matcha\Api\Services\MailSender;
use Matcha\Api\Validator\Rule;
use Matcha\Api\Validator\Validator;
use ReflectionException;
use Matcha\Api\Policies\PasswordPolicy;

class ForgotController
{
    /**
     * @throws ReflectionException
     */
    public function forgotCredencial(): void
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
        } elseif ($user->email_verified) {
            $mailer = new MailSender($user);
            $mailer->mailPasswordReset()->send();

            Flight::json([
                'success' => true,
            ], 200);
        } else {
            Flight::json([
                'success' => false,
                'error' => "This email is not verified",
            ], 400);
        }
    }

    /**
     * @throws InvalidDataException
     * @throws ReflectionException
     */
    public function tokenVerify(): void
    {
        $data = Validator::validate(
            (array) Flight::request()->data->getData(),
            [
                'username' => [
                    Rule::required(),
                    Rule::string(),
                    Rule::regex('/^[a-zA-Z0-9.]{5,25}$/D', 'Invalid username')],
                'token' => [
                    Rule::required(),
                    Rule::string(),
                ]
            ]
        );

        $request = Flight::request();

        $user = User::find([
            'username' => $data['username'],
        ]);

        if ($user == null) {
            Flight::json([
                'success' => false,
                'error' => "bad user",
            ], 404);
        } elseif ($user->temporary_email_token == $data['token'] && $data['token'] != "") {
            $changePwdToken = (string)rand();
            $user->temporary_email_token = $changePwdToken;
            $user->save();
            Flight::json([
                'success' => true,
                'token' => $changePwdToken,
            ], 200);
        } else {
            Flight::json([
                'success' => false,
                'error' => "Bad token, you don't have right",
            ], 403);
        }
    }

    /**
     * @throws InvalidDataException
     * @throws ReflectionException
     */
    public function changePwd(): void
    {
        $data = Validator::validate(
            (array) Flight::request()->data->getData(),
            [
                'username' => [Rule::required(), Rule::string(), Rule::regex('/^[a-zA-Z0-9.]{5,25}$/D', 'Invalid username')],
                'newPassword' => [Rule::required(), Rule::string(), Rule::password()],
                'confirmPassword' => [Rule::required(), Rule::string()],
                'token' => [Rule::required(), Rule::string()],
            ]
        );

        $user = User::find([
            'username' => $data['username'],
        ]);

        if ($user == null) {
            Flight::json([
                'success' => false,
                'error' => "bad user",
            ], 404);
        } elseif ($data['newPassword'] != $data['confirmPassword']) {
            Flight::json([
                'success' => false,
                'error' => "2 password are not same",
            ], 400);
        } elseif ($user->temporary_email_token == $data['token'] && $data['token'] != "") {
            $user->temporary_email_token = "";
            $user->password = password_hash($data['newPassword'], PASSWORD_DEFAULT);
            $user->save();
            Flight::json([
                'success' => true,
            ]);
        } else {
            Flight::json([
                'success' => false,
                'error' => "Bad token, you don't have right",
            ], 403);
        }
    }
}
