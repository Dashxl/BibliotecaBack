<?php

declare(strict_types=1);

namespace Biblioteca;

final class Response
{
    /**
     * @param list<string> $allowedOrigins
     */
    public static function cors(array $allowedOrigins): void
    {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        $allowAll = in_array('*', $allowedOrigins, true);

        if ($allowAll || ($origin !== '' && in_array($origin, $allowedOrigins, true))) {
            header('Access-Control-Allow-Origin: ' . ($allowAll ? '*' : $origin));
        }

        header('Vary: Origin');
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
    }

    /**
     * @param mixed $data
     */
    public static function json($data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        exit;
    }

    /**
     * @param mixed $details
     */
    public static function error(string $message, int $status = 400, $details = null): never
    {
        $payload = [
            'ok' => false,
            'error' => [
                'message' => $message,
            ],
        ];

        if ($details !== null) {
            $payload['error']['details'] = $details;
        }

        self::json($payload, $status);
    }

    public static function empty(int $status = 204): never
    {
        http_response_code($status);
        exit;
    }
}
