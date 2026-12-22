<?php
declare(strict_types=1);

function fif_json(array $payload, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function fif_dotenv(): array {
    static $values = null;
    if (is_array($values)) return $values;

    $values = [];
    $path = dirname(__DIR__) . '/.env';
    if (!is_readable($path)) return $values;

    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) continue;
        [$key, $value] = array_pad(explode('=', $line, 2), 2, '');
        $key = trim($key);
        if (!preg_match('/^[A-Z][A-Z0-9_]*$/', $key)) continue;
        $values[$key] = trim($value, " \t\n\r\0\x0B\"'");
    }
    return $values;
}

function fif_config(string $name): string {
    $value = getenv($name);
    if (is_string($value) && $value !== '') {
        return $value;
    }
    $dotenv = fif_dotenv();
    if (isset($dotenv[$name]) && $dotenv[$name] !== '') {
        return $dotenv[$name];
    }
    $localConfig = __DIR__ . '/config.php';
    if (is_file($localConfig)) {
        $config = require $localConfig;
        if (is_array($config) && isset($config[$name]) && is_string($config[$name])) {
            return $config[$name];
        }
    }
    return '';
}

function fif_request(string $url, array $headers = []): array {
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_USERAGENT => 'HARDCODE-Free-Image-Finder/1.0',
    ]);
    $body = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $error = curl_error($curl);
    curl_close($curl);
    if (!is_string($body) || $status < 200 || $status >= 300) {
        throw new RuntimeException($error !== '' ? $error : "Provider returned HTTP {$status}");
    }
    $decoded = json_decode($body, true);
    if (!is_array($decoded)) {
        throw new RuntimeException('Provider returned invalid JSON.');
    }
    return $decoded;
}

function fif_url(string $base, array $params): string {
    return $base . (str_contains($base, '?') ? '&' : '?') . http_build_query(array_filter(
        $params,
        static fn ($value) => $value !== '' && $value !== null
    ));
}

function fif_plain_text(string $value): string {
    return trim(html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
}
