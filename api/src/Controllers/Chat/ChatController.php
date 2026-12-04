<?php

namespace Matcha\Api\Controllers\Chat;

use Flight;
use Matcha\Api\Enums\NotificationType;
use Matcha\Api\Model\Message;
use Matcha\Api\Model\User;
use Matcha\Api\Resources\MatchUserResource;
use Matcha\Api\Resources\MessageResource;
use Matcha\Api\Validator\Rule;
use Matcha\Api\Validator\Validator;
use Predis\Client;

class ChatController
{
    public function index(): void
    {
        $matches = Flight::user()->matches();

        Flight::json(
            MatchUserResource::collection($matches)
        );
    }

    public function show(string $username): void
    {
        if (!Flight::user()->hasMatch($username)) {
            Flight::json([
                "message" => "Forbidden.",
            ], 403);
            return;
        }

        $receiver = User::find([
            'username' => $username,
        ]);

        $messages = Message::allOf(Flight::user(), $receiver);

        usort($messages, fn(Message $a, Message $b) => strtotime($a->created_at) <=> strtotime($b->created_at));

        $this->updateMessageViews($messages);

        Flight::json([
            "avatar" => $receiver->getAvatar(),
            "username" => $username,
            "first_name" => $receiver->first_name,
            "last_name" => $receiver->last_name,
            "messages" => MessageResource::collection($messages),
        ]);
    }

    /**
     * @param Message[] $messages
     */
    private function updateMessageViews(array &$messages): void
    {
        $updates = [];

        foreach ($messages as $message) {
            if ($message->receiver_id == Flight::user()->id && !$message->view) {
                $updates[] = $message->id;
                $message->view = true;
            }
        }

        if (!empty($updates)) {
            $sql = "UPDATE messages SET view=1 WHERE id IN (" . implode(",", $updates) . ")";

            $stmt = Flight::db()->prepare($sql);
            $stmt->execute();
        }
    }

    public function store(string $username): void
    {
        $data = Validator::validate(
            (array) Flight::request()->data->getData(),
            [
                'content' => [Rule::required(), Rule::string(), Rule::maxLength(1000)],
            ]
        );
        $receiver = User::find([
            'username' => $username,
        ]);
        /** @var User $user */
        $user = Flight::user();

        if ($receiver->isBlocking($user)) {
            Flight::json([
                "success" => false,
                "message" => "Forbidden.",
            ], 403);
            return;
        }

        $message = new Message();

        $message->sender_id = $user->id;
        $message->receiver_id = $receiver->id;
        $message->content = htmlspecialchars($data['content']);

        $saved = $message->save();

        /** @var Client $redis */
        $redis = Flight::redis();

        try {
            $redis->publish('app_events', json_encode([
                'type' => 'create_message',
                'target_username' => $receiver->username,
                'payload' => [
                    'id' => $saved->id,
                    'sender' => $user->username,
                    'receiver' => $receiver->username,
                    'content' => $message->content,
                    'created_at' => $saved->created_at,
                ],
            ]));

            Flight::notifier()->notify($receiver, [
                'type' => NotificationType::MESSAGE,
                'message' => "Vous avez recus un message de " . ucfirst($user->first_name),
            ], private: false);
        } catch (\Exception $e) {
            error_log('Redis publish failed: ' . $e->getMessage());
        }

        Flight::json(new MessageResource($saved), 201);
    }

    public function delete(string $username, string $id): void
    {
        $message = Message::find([
            'id' => (int)$id,
        ]);

        if (is_null($message)) {
            Flight::json([
                'message' => 'Not Found',
            ], 404);
            return;
        }

        if (Flight::user()->id != $message->sender_id) {
            Flight::json([
                'message' => 'Forbiden',
            ], 403);
            return;
        }

        Flight::redis()->publish('app_events', json_encode([
            'type' => 'delete_message',
            'target_username' => $username,
            'payload' => [
                'id' => $message->id,
            ],
        ]));
        $message->delete();

        Flight::json([], 203);
    }
}
