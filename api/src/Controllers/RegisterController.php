<?php

namespace Matcha\Api\Controllers;

use Exception;
use Flight;
use Matcha\Api\Model\Preference;
use Matcha\Api\Model\User;
use Matcha\Api\Resources\UserResource;
use Matcha\Api\Validator\Rule;
use Matcha\Api\Validator\Validator;
use Matcha\Api\Services\MailSender;

class RegisterController
{
    /**
     * Register new user
     */
    public function store(): void
    {
        $data = Validator::validate(
            (array) Flight::request()->data->getData(),
            [
                'username' => [Rule::required(), Rule::string(), Rule::regex('/^[a-zA-Z0-9.]{5,25}$/D', 'Username must be 5 to 25 characters (letters, digits, dots)')],
                'email' => [Rule::required(), Rule::string(), Rule::email()],
                'password' => [Rule::required(), Rule::string(), Rule::password()],
                'first_name' => [Rule::required(), Rule::string(), Rule::maxLength(50)],
                'last_name' => [Rule::required(), Rule::string(), Rule::maxLength(50)],
                'birthday' => [Rule::required(), Rule::date('Y-m-d'), Rule::adult(18)],
                'gender' => [Rule::required(), Rule::in(['M', 'F', 'O'])],
                'biography' => [Rule::required(), Rule::string(), Rule::maxLength(142)],
            ]
        );

        $usernameAlreadyExist = User::find(['username' => $data['username']]);
        $emailAlreadyExist = User::find(['email' => $data['email']]);

        $error = "";

        if ($usernameAlreadyExist)
            $error = "This username already exist";
        else if ($emailAlreadyExist)
            $error = "This email already exist";

        if ($usernameAlreadyExist || $emailAlreadyExist) {
            Flight::json([
                'success' => false,
                'message' => $error,
            ], 400);
            return;
        }

        $request = Flight::request();

        if (count($request->getUploadedFiles()) == 0) {
            Flight::json([
                'success' => false,
                'message' => "Photos is required.",
            ], 400);
            return;
        }


        $photos = $this->checkPhotos();

        if (!is_array($photos)) {
            Flight::json([
                'success' => 0,
                'message' => "Photos is not valid.",
            ], 400);
            return;
        }

        $user = new User();
        $user->username = $data['username'];
        $user->email = $data['email'];
        $user->password = password_hash($data['password'], PASSWORD_DEFAULT);
        $user->birthday = $data['birthday'];
        $user->first_name = $data['first_name'];
        $user->last_name = $data['last_name'];
        $user->gender = $data['gender'];
        $user->biography = $data['biography'];

        try {
            $saved = $user->save();

            if ($saved) {
                $this->createPreferences($saved);

                if (isset($request->data->tags) && !empty($request->data->tags)) {
                    $this->saveTags($saved, $request->data->tags);
                }

                if (!getenv("PHPUNIT_TEST")) {
                    $this->uploadPhotos($saved, $photos);
                }

                try {
                    $mailer = new MailSender($user);
                    $mailer->mailVerify()->send();
                } catch (\Throwable $e) {
                    error_log('Verification mail failed: ' . $e->getMessage());
                }

                Flight::json(new UserResource($saved), 201);
            }
        } catch (Exception $e) {
            Flight::json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    private function createPreferences(User $user): void
    {
        $preferences = new Preference();

        $preferences->user_id = $user->id;
        $preferences->age_maximum = $user->getAge() + 3;
        $preferences->age_minimum = max(18, $user->getAge() - 3);

        $preferences->save();
    }

    private function saveTags(User $user, string $tags): void
    {
        foreach (explode(",", $tags) as $tag) {
            $user->addTag($tag);
        }
    }

    private function checkPhotos(): array|false
    {
        if (getenv("PHPUNIT_TEST")) {
            return [];
        }

        $photos = Flight::request()->getUploadedFiles()['photos'];
        $uploadPhotos = [];

        if (!is_array($photos)) {
            $photos = [$photos];
        }

        foreach ($photos as $photo) {
            $service = \Matcha\Api\Services\Photo::new($photo);

            if (!$service->isValidExtension()) {
                return false;
            }

            $uploadPhotos[] = $service;
        }

        return $uploadPhotos;
    }

    /**
     * @param User $user
     * @param \Matcha\Api\Services\Photo[] $photos
     * @return void
     */
    private function uploadPhotos(User $user, array $photos): void
    {
        if (!is_dir(BASE_PATH . "/storage/photos")) {
            mkdir(BASE_PATH . "/storage/photos", recursive: true);
        }

        foreach ($photos as $photo) {
            $photo->save($user);
        }
    }

}
