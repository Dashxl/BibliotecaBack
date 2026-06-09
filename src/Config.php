<?php

declare(strict_types=1);

namespace Biblioteca;

final class Config
{
    public static function load(string $path): void
    {
        if (!is_file($path)) {
            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }

            [$key, $value] = array_map('trim', explode('=', $line, 2));
            $value = trim($value, "\"'");

            if (getenv($key) === false) {
                putenv($key . '=' . $value);
                $_ENV[$key] = $value;
            }
        }
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $value = getenv($key);
        return $value === false ? $default : $value;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $value = self::get($key);

        if ($value === null) {
            return $default;
        }

        return in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true);
    }

    /**
     * @return array{host:string,port:string,database:string,user:string,password:string}
     */
    public static function database(): array
    {
        return [
            'host' => self::get('DB_HOST', '127.0.0.1') ?? '127.0.0.1',
            'port' => self::get('DB_PORT', '5432') ?? '5432',
            'database' => self::get('DB_NAME', 'biblioteca') ?? 'biblioteca',
            'user' => self::get('DB_USER', 'postgres') ?? 'postgres',
            'password' => self::get('DB_PASSWORD', '') ?? '',
        ];
    }

    /**
     * @return list<string>
     */
    public static function corsOrigins(): array
    {
        $origin = self::get('CORS_ORIGIN', 'http://localhost:4200,http://127.0.0.1:4200') ?? '';

        return array_values(array_filter(array_map('trim', explode(',', $origin))));
    }
}
