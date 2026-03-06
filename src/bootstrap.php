<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/RotatorRepository.php';
require_once __DIR__ . '/RotatorService.php';
require_once __DIR__ . '/View.php';

function app_config(): array
{
    static $config;

    if (is_array($config)) {
        return $config;
    }

    $defaults = [
        'base_url' => null,
        'storage_path' => __DIR__ . '/../storage/text-rotator.sqlite',
        'cleanup_key' => 'change-this-cleanup-key',
        'inactivity_days' => 30,
    ];

    $customConfigPath = dirname(__DIR__) . '/config.php';
    $custom = file_exists($customConfigPath) ? require $customConfigPath : [];
    $config = is_array($custom) ? array_replace($defaults, $custom) : $defaults;

    return $config;
}

function app_base_path(): string
{
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $directory = str_replace('\\', '/', dirname($scriptName));

    if ($directory === '/' || $directory === '.') {
        return '';
    }

    return rtrim($directory, '/');
}

function app_base_url(array $config): string
{
    if (!empty($config['base_url'])) {
        return rtrim((string) $config['base_url'], '/');
    }

    $https = ($_SERVER['HTTPS'] ?? '') !== '' && ($_SERVER['HTTPS'] ?? '') !== 'off';
    $forwardedProto = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    $scheme = ($https || $forwardedProto === 'https') ? 'https' : 'http';
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');

    return $scheme . '://' . $host . app_base_path();
}

function app_url(array $config, string $path = ''): string
{
    $baseUrl = app_base_url($config);
    $normalizedPath = trim($path, '/');

    if ($normalizedPath === '') {
        return $baseUrl . '/';
    }

    return $baseUrl . '/' . $normalizedPath;
}

function request_path(): string
{
    $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
    $path = parse_url($requestUri, PHP_URL_PATH) ?: '/';
    $basePath = app_base_path();

    if ($basePath !== '' && str_starts_with($path, $basePath)) {
        $path = substr($path, strlen($basePath)) ?: '/';
    }

    return '/' . trim($path, '/');
}

function parse_items_from_request(): array
{
    $items = $_POST['items'] ?? [];

    return is_array($items) ? $items : [];
}

function respond_html(string $html, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: text/html; charset=UTF-8');
    echo $html;
    exit;
}

function respond_text(string $text, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: text/plain; charset=UTF-8');
    echo $text;
    exit;
}
