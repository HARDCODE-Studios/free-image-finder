<?php
declare(strict_types=1);

function fail(string $message): never { fwrite(STDERR, $message . PHP_EOL); exit(1); }
function option(array $args, string $name, ?string $default = null): ?string {
    $index = array_search('--' . $name, $args, true);
    return $index === false ? $default : ($args[$index + 1] ?? fail("Missing value for --{$name}"));
}

$args = $_SERVER['argv'];
$command = $args[1] ?? '';
$baseUrl = rtrim((string) option($args, 'base-url', getenv('FIF_BASE_URL') ?: ''), '/');
if (!in_array($command, ['search', 'download'], true) || ($command === 'search' && $baseUrl === '')) {
    fail("Usage: php fif.php search --base-url https://example.com/free-image-finder --query \"city at night\" [--sources unsplash,pexels] [--media-type photos|videos|all]\n       php fif.php download --url URL --out file");
}
if ($command === 'search') {
    $query = option($args, 'query');
    if ($query === null) fail('Missing --query');
    $params = ['q' => $query, 'sources' => option($args, 'sources', 'unsplash,pexels,pixabay'), 'per_page' => option($args, 'per-page', '20')];
    foreach (['page', 'orientation', 'color', 'size', 'category', 'order_by', 'media_type', 'content_filter', 'locale', 'lang', 'min_width', 'min_height', 'editors_choice', 'safesearch', 'order'] as $name) {
        $value = option($args, str_replace('_', '-', $name));
        if ($value !== null) $params[$name] = $value;
    }
    $url = $baseUrl . '/api/search.php?' . http_build_query($params);
    $response = file_get_contents($url);
    if ($response === false) fail('Search request failed.');
    echo $response . PHP_EOL;
    exit(0);
}
$url = option($args, 'url'); $out = option($args, 'out');
if ($url === null || $out === null || !filter_var($url, FILTER_VALIDATE_URL)) fail('download requires a valid --url and --out.');
$data = file_get_contents($url);
if ($data === false || file_put_contents($out, $data) === false) fail('Download failed.');
fwrite(STDERR, "Saved {$out}. Keep the matching credit from the search JSON.\n");
