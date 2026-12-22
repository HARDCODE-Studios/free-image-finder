<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';

if (($_GET['source'] ?? '') !== 'unsplash' || !preg_match('/^[A-Za-z0-9_-]+$/', (string) ($_GET['id'] ?? ''))) {
    fif_json(['error' => 'Only a valid Unsplash source and id are accepted.'], 422);
}
$key = fif_config('FIF_UNSPLASH_ACCESS_KEY');
if ($key === '') fif_json(['error' => 'Unsplash is not configured.'], 503);
try {
    $data = fif_request('https://api.unsplash.com/photos/' . rawurlencode($_GET['id']) . '/download?client_id=' . rawurlencode($key));
    $url = $data['url'] ?? '';
    if (!is_string($url) || !filter_var($url, FILTER_VALIDATE_URL)) throw new RuntimeException('Unsplash did not provide a download URL.');
    header('Location: ' . $url, true, 302);
    exit;
} catch (Throwable $exception) {
    fif_json(['error' => $exception->getMessage()], 502);
}
