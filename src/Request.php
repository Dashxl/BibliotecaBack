<?php

declare(strict_types=1);

namespace Biblioteca;

final class Request
{
    /**
     * @return array<string,mixed>
     */
    public static function jsonBody(): array
    {
        $raw = file_get_contents('php://input');

        if ($raw === false || trim($raw) === '') {
            return $_POST;
        }

        $decoded = json_decode($raw, true);

        if (!is_array($decoded)) {
            Response::error('JSON inválido', 422);
        }

        return $decoded;
    }
}
