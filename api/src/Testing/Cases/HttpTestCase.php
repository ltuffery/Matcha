<?php

namespace Matcha\Api\Testing\Cases;

use Flight;
use flight\util\Collection;
use Matcha\Api\Testing\TestResponse;
require_once __DIR__ . '/../../bootstrap.php';

trait HttpTestCase
{
    /**
     * Add header in request
     *
     * @param array<string, string> $headers
     * @return static
     */
    public function withHeader(array $headers): self
    {
        foreach ($headers as $name => $value) {
            $header = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
            $_SERVER[$header] = $value;
        }

        return $this;
    }

    public function get(string $url, ?array $data = []): TestResponse
    {
        return $this->request('GET', $url, $data);
    }

    public function post(string $url, ?array $data = []): TestResponse
    {
        return $this->request('POST', $url, $data);
    }

    public function put(string $url, ?array $data = []): TestResponse
    {
        return $this->request('PUT', $url, $data);
    }

    public function patch(string $url, ?array $data = []): TestResponse
    {
        return $this->request('PATCH', $url, $data);
    }

    public function delete(string $url, ?array $data = []): TestResponse
    {
        return $this->request('DELETE', $url, $data);
    }

    public function request(string $method, string $url, array $data = []): TestResponse
    {
        $body = "";

        if ($method == 'GET') {
            $_GET = $data;
        } else {
            $_POST = $data;
            $body = json_encode($data);
        }

        $_SERVER['REQUEST_URI'] = $url;
        $_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'] = $method;
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';

        Flight::response()->clear();
        Flight::request()->init([
            'url' => $url,
            'method' => $method,
            'type' => 'application/json',
            'body' => $body,
            'ip' => $_SERVER['REMOTE_ADDR'],
            'files' => new Collection($_FILES),
        ]);

        $level = ob_get_level();
        ob_start();
        try {
            Flight::start();
        } finally {
            while (ob_get_level() > $level) ob_end_clean();
            restore_error_handler();
            restore_exception_handler();
        }

        Flight::router()->reset();

        return new TestResponse();
    }
}
