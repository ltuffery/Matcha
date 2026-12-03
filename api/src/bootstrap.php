<?php

use Matcha\Api\Validator\ValidationException;

Flight::map('error', function (Throwable $e) {
    if ($e instanceof ValidationException) {
        Flight::json([
            'code'    => 0,
            'message' => 'Validation failed',
            'errors'  => $e->errors(),
        ], 422);
        return;
    }

    error_log((string) $e);
    Flight::json(['code' => 0, 'message' => 'Internal server error'], 500);
});

// ici : tes require de routes, ou ton code de routes actuel
// require __DIR__ . '/routes.php';