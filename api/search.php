<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';

function fif_openverse_request(string $url): array {
    $directory = sys_get_temp_dir() . '/hc-fif-openverse';
    if (!is_dir($directory)) @mkdir($directory, 0700, true);
    $cacheFile = $directory . '/' . hash('sha256', $url) . '.json';
    $backoffFile = $directory . '/backoff-until';
    $cached = is_file($cacheFile) ? json_decode((string) @file_get_contents($cacheFile), true) : null;
    if (is_array($cached) && filemtime($cacheFile) > time() - 900) return $cached;
    if ((int) @file_get_contents($backoffFile) > time()) {
        if (is_array($cached)) return $cached;
        throw new RuntimeException('Openverse is rate limited. Please try again in a minute.');
    }
    // Serialize identical searches so concurrent visitors reuse the first result.
    $lock = @fopen($cacheFile . '.lock', 'c');
    if ($lock) flock($lock, LOCK_EX);
    try {
        clearstatcache(true, $cacheFile);
        if (is_file($cacheFile) && filemtime($cacheFile) > time() - 900) {
            $fresh = json_decode((string) @file_get_contents($cacheFile), true);
            if (is_array($fresh)) return $fresh;
        }
        if ((int) @file_get_contents($backoffFile) > time()) {
            if (is_array($cached)) return $cached;
            throw new RuntimeException('Openverse is rate limited. Please try again in a minute.');
        }
        $data = fif_request($url, ['User-Agent: HARDCODE-Free-Image-Finder/1.0']);
        @file_put_contents($cacheFile, json_encode($data), LOCK_EX);
        return $data;
    } catch (Throwable $error) {
        if (str_contains($error->getMessage(), 'HTTP 429')) {
            @file_put_contents($backoffFile, (string) (time() + 60), LOCK_EX);
            if (is_array($cached)) return $cached;
            throw new RuntimeException('Openverse is rate limited. Please try again in a minute.');
        }
        throw $error;
    } finally {
        if ($lock) { flock($lock, LOCK_UN); fclose($lock); }
    }
}

$input = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$query = trim((string) ($input['q'] ?? ''));
if ($query === '' || mb_strlen($query) > 100) {
    fif_json(['error' => 'q is required and must be at most 100 characters.'], 422);
}

$page = max(1, min(100, (int) ($input['page'] ?? 1)));
$perPage = max(1, min(80, (int) ($input['per_page'] ?? 30)));
$sources = array_filter(array_map('trim', explode(',', (string) ($input['sources'] ?? 'unsplash,pexels,pixabay'))));
$sources = array_values(array_intersect(['unsplash', 'pexels', 'pixabay', 'openverse', 'wikimedia'], $sources));
if ($sources === []) fif_json(['error' => 'Select at least one valid source.'], 422);
$mediaType = in_array(($input['media_type'] ?? 'photos'), ['photos', 'videos', 'all'], true) ? $input['media_type'] : 'photos';

$orientation = (string) ($input['orientation'] ?? '');
$color = (string) ($input['color'] ?? '');
$size = (string) ($input['size'] ?? '');
$category = (string) ($input['category'] ?? '');
$orderBy = in_array(($input['order_by'] ?? ''), ['relevant', 'latest'], true) ? $input['order_by'] : '';
$contentFilter = in_array(($input['content_filter'] ?? ''), ['low', 'high'], true) ? $input['content_filter'] : '';
$locale = preg_match('/^[a-z]{2}-[A-Z]{2}$/', (string) ($input['locale'] ?? '')) ? $input['locale'] : '';
$language = preg_match('/^[a-z]{2}$/', (string) ($input['lang'] ?? '')) ? $input['lang'] : '';
$minWidth = max(0, min(10000, (int) ($input['min_width'] ?? 0)));
$minHeight = max(0, min(10000, (int) ($input['min_height'] ?? 0)));
$editorsChoice = in_array(($input['editors_choice'] ?? ''), ['true', 'false'], true) ? $input['editors_choice'] : '';
$safeSearch = in_array(($input['safesearch'] ?? ''), ['true', 'false'], true) ? $input['safesearch'] : '';
$pixabayOrder = in_array(($input['order'] ?? ''), ['popular', 'latest'], true) ? $input['order'] : '';
$photos = [];
$errors = [];
$totals = [];

foreach ($sources as $source) {
    try {
        if ($mediaType === 'videos' && !in_array($source, ['pexels', 'pixabay'], true)) continue;
        if ($source === 'openverse') {
            // CC0 and Public Domain Mark are the Openverse licences that do not require attribution.
            $data = fif_openverse_request(fif_url('https://api.openverse.org/v1/images/', [
                'q' => $query, 'page' => $page, 'page_size' => min(20, $perPage), 'license' => 'cc0,pdm', 'mature' => 'false',
            ]));
            $totals['openverse'] = $data['result_count'] ?? 0;
            foreach ($data['results'] ?? [] as $item) {
                $creator = (string) ($item['creator'] ?? 'Unknown');
                $license = strtoupper((string) ($item['license'] ?? ''));
                $photos[] = [
                    'id' => (string) ($item['id'] ?? ''), 'source' => 'openverse', 'media_type' => 'photo', 'description' => $item['title'] ?? '',
                    'thumbnail_url' => $item['thumbnail'] ?? '', 'image_url' => $item['url'] ?? '',
                    'download_url' => $item['url'] ?? '', 'photo_page_url' => $item['foreign_landing_url'] ?? '',
                    'photographer' => $creator, 'photographer_url' => $item['creator_url'] ?? '',
                    'width' => $item['width'] ?? null, 'height' => $item['height'] ?? null,
                    'license_url' => $item['license_url'] ?? '',
                    'credit' => $license === '' ? '' : "{$creator} — {$license} (credit optional; verify source page)",
                ];
            }
        }
        if ($source === 'wikimedia') {
            // Commons has no simple public-domain-only query parameter, so filter exact metadata after search.
            $data = fif_request(fif_url('https://commons.wikimedia.org/w/api.php', [
                'action' => 'query', 'format' => 'json', 'generator' => 'search', 'gsrsearch' => $query,
                'gsrnamespace' => 6, 'gsrlimit' => 20, 'prop' => 'imageinfo',
                'iiprop' => 'url|extmetadata', 'iiurlwidth' => 500,
                'iiextmetadatafilter' => 'Artist|LicenseShortName|LicenseUrl', 'iiextmetadatalanguage' => 'en',
            ]), ['User-Agent: HARDCODE-Free-Image-Finder/1.0']);
            $accepted = 0;
            foreach ($data['query']['pages'] ?? [] as $item) {
                $info = $item['imageinfo'][0] ?? [];
                $metadata = $info['extmetadata'] ?? [];
                $license = fif_plain_text((string) ($metadata['LicenseShortName']['value'] ?? ''));
                if (!preg_match('/^(CC0|Public domain|Public Domain Mark)/i', $license)) continue;
                $artist = fif_plain_text((string) ($metadata['Artist']['value'] ?? 'Unknown'));
                $accepted++;
                $photos[] = [
                    'id' => (string) ($item['pageid'] ?? ''), 'source' => 'wikimedia', 'media_type' => 'photo',
                    'description' => preg_replace('/^File:/', '', (string) ($item['title'] ?? '')),
                    'thumbnail_url' => $info['thumburl'] ?? '', 'image_url' => $info['url'] ?? '',
                    'download_url' => $info['url'] ?? '', 'photo_page_url' => $info['descriptionurl'] ?? '',
                    'photographer' => $artist, 'photographer_url' => $info['descriptionurl'] ?? '',
                    'width' => $info['width'] ?? null, 'height' => $info['height'] ?? null,
                    'license_url' => $metadata['LicenseUrl']['value'] ?? '',
                    'credit' => "{$artist} — {$license} (credit optional; retain licence record)",
                ];
                if ($accepted >= $perPage) break;
            }
            $totals['wikimedia'] = $accepted;
        }
        if ($source === 'unsplash' && $mediaType !== 'videos') {
            $key = fif_config('FIF_UNSPLASH_ACCESS_KEY');
            if ($key === '') throw new RuntimeException('Unsplash is not configured.');
            $data = fif_request(fif_url('https://api.unsplash.com/search/photos', [
                'query' => $query, 'client_id' => $key, 'page' => $page, 'per_page' => $perPage,
                'orientation' => $orientation, 'color' => $color, 'order_by' => $orderBy, 'content_filter' => $contentFilter,
            ]));
            $totals['unsplash'] = $data['total'] ?? 0;
            foreach ($data['results'] ?? [] as $item) {
                $id = (string) ($item['id'] ?? '');
                $photos[] = [
                    'id' => $id, 'source' => 'unsplash', 'media_type' => 'photo', 'description' => $item['alt_description'] ?? $item['description'] ?? '',
                    'thumbnail_url' => $item['urls']['thumb'] ?? '', 'image_url' => $item['urls']['regular'] ?? '',
                    'download_url' => $item['urls']['full'] ?? '', 'photo_page_url' => $item['links']['html'] ?? '',
                    'photographer' => $item['user']['name'] ?? '', 'photographer_url' => $item['user']['links']['html'] ?? '',
                    'width' => $item['width'] ?? null, 'height' => $item['height'] ?? null,
                    'license_url' => 'https://unsplash.com/license',
                    'credit' => 'Photo by ' . ($item['user']['name'] ?? 'Unknown') . ' on Unsplash',
                    'download_tracking_url' => 'download.php?source=unsplash&id=' . rawurlencode($id),
                ];
            }
        }
        if ($source === 'pexels' && $mediaType !== 'videos') {
            $key = fif_config('FIF_PEXELS_API_KEY');
            if ($key === '') throw new RuntimeException('Pexels is not configured.');
            $data = fif_request(fif_url('https://api.pexels.com/v1/search', [
                'query' => $query, 'page' => $page, 'per_page' => $perPage, 'orientation' => $orientation === 'squarish' ? 'square' : $orientation,
                'color' => $color, 'size' => $size, 'locale' => $locale,
            ]), ['Authorization: ' . $key]);
            $totals['pexels'] = $data['total_results'] ?? 0;
            foreach ($data['photos'] ?? [] as $item) {
                $photos[] = [
                    'id' => (string) ($item['id'] ?? ''), 'source' => 'pexels', 'media_type' => 'photo', 'description' => $item['alt'] ?? '',
                    'thumbnail_url' => $item['src']['small'] ?? '', 'image_url' => $item['src']['large'] ?? '',
                    'download_url' => $item['src']['original'] ?? '', 'photo_page_url' => $item['url'] ?? '',
                    'photographer' => $item['photographer'] ?? '', 'photographer_url' => $item['photographer_url'] ?? '',
                    'width' => $item['width'] ?? null, 'height' => $item['height'] ?? null,
                    'license_url' => 'https://www.pexels.com/license/',
                    'credit' => 'Photo by ' . ($item['photographer'] ?? 'Unknown') . ' on Pexels',
                ];
            }
        }
        if ($source === 'pexels' && $mediaType !== 'photos') {
            $key = fif_config('FIF_PEXELS_API_KEY');
            if ($key === '') throw new RuntimeException('Pexels is not configured.');
            $data = fif_request(fif_url('https://api.pexels.com/v1/videos/search', [
                'query' => $query, 'page' => $page, 'per_page' => $perPage,
                'orientation' => $orientation === 'squarish' ? 'square' : $orientation, 'size' => $size, 'locale' => $locale,
            ]), ['Authorization: ' . $key]);
            $totals['pexels_videos'] = $data['total_results'] ?? 0;
            foreach ($data['videos'] ?? [] as $item) {
                $files = array_values(array_filter($item['video_files'] ?? [], static fn ($file) => ($file['file_type'] ?? '') === 'video/mp4' && !empty($file['link'])));
                usort($files, static fn ($a, $b) => (($b['quality'] ?? '') === 'hd') <=> (($a['quality'] ?? '') === 'hd'));
                $videoUrl = $files[0]['link'] ?? '';
                if ($videoUrl === '') continue;
                $photos[] = [
                    'id' => (string) ($item['id'] ?? ''), 'source' => 'pexels', 'media_type' => 'video',
                    'description' => 'Pexels video (' . (int) ($item['duration'] ?? 0) . ' seconds)',
                    'thumbnail_url' => $item['image'] ?? ($item['video_pictures'][0]['picture'] ?? ''),
                    'image_url' => '', 'video_url' => $videoUrl, 'download_url' => $videoUrl,
                    'photo_page_url' => $item['url'] ?? '', 'photographer' => $item['user']['name'] ?? '',
                    'photographer_url' => $item['user']['url'] ?? '', 'width' => $item['width'] ?? null, 'height' => $item['height'] ?? null,
                    'duration' => $item['duration'] ?? null, 'license_url' => 'https://www.pexels.com/license/',
                    'credit' => 'Video by ' . ($item['user']['name'] ?? 'Unknown') . ' on Pexels',
                ];
            }
        }
        if ($source === 'pixabay' && $mediaType !== 'videos') {
            $key = fif_config('FIF_PIXABAY_API_KEY');
            if ($key === '') throw new RuntimeException('Pixabay is not configured.');
            $pixabayOrientation = $orientation === 'landscape' ? 'horizontal' : ($orientation === 'portrait' ? 'vertical' : '');
            $data = fif_request(fif_url('https://pixabay.com/api/', [
                'key' => $key, 'q' => $query, 'image_type' => 'photo', 'page' => $page, 'per_page' => $perPage,
                'orientation' => $pixabayOrientation, 'colors' => $color, 'category' => $category, 'lang' => $language,
                'min_width' => $minWidth ?: '', 'min_height' => $minHeight ?: '', 'editors_choice' => $editorsChoice,
                'safesearch' => $safeSearch, 'order' => $pixabayOrder,
            ]));
            $totals['pixabay'] = $data['total'] ?? 0;
            foreach ($data['hits'] ?? [] as $item) {
                $photos[] = [
                    'id' => (string) ($item['id'] ?? ''), 'source' => 'pixabay', 'media_type' => 'photo', 'description' => $item['tags'] ?? '',
                    'thumbnail_url' => $item['previewURL'] ?? '', 'image_url' => $item['webformatURL'] ?? '',
                    'download_url' => $item['largeImageURL'] ?? $item['webformatURL'] ?? '', 'photo_page_url' => $item['pageURL'] ?? '',
                    'photographer' => $item['user'] ?? '', 'photographer_url' => $item['pageURL'] ?? '',
                    'width' => $item['imageWidth'] ?? null, 'height' => $item['imageHeight'] ?? null,
                    'license_url' => 'https://pixabay.com/service/license-summary/',
                    'credit' => 'Photo by ' . ($item['user'] ?? 'Unknown') . ' on Pixabay',
                ];
            }
        }
        if ($source === 'pixabay' && $mediaType !== 'photos') {
            $key = fif_config('FIF_PIXABAY_API_KEY');
            if ($key === '') throw new RuntimeException('Pixabay is not configured.');
            $data = fif_request(fif_url('https://pixabay.com/api/videos/', [
                'key' => $key, 'q' => $query, 'page' => $page, 'per_page' => max(3, $perPage),
                'category' => $category, 'lang' => $language, 'min_width' => $minWidth ?: '', 'min_height' => $minHeight ?: '',
                'editors_choice' => $editorsChoice, 'safesearch' => $safeSearch, 'order' => $pixabayOrder,
            ]));
            $totals['pixabay_videos'] = $data['total'] ?? 0;
            foreach ($data['hits'] ?? [] as $item) {
                $rendition = $item['videos']['medium'] ?? $item['videos']['small'] ?? $item['videos']['large'] ?? [];
                $videoUrl = $rendition['url'] ?? '';
                if ($videoUrl === '') continue;
                $photos[] = [
                    'id' => (string) ($item['id'] ?? ''), 'source' => 'pixabay', 'media_type' => 'video',
                    'description' => $item['tags'] ?? 'Pixabay video', 'thumbnail_url' => $rendition['thumbnail'] ?? '',
                    'image_url' => '', 'video_url' => $videoUrl, 'download_url' => $videoUrl,
                    'photo_page_url' => $item['pageURL'] ?? '', 'photographer' => $item['user'] ?? '',
                    'photographer_url' => $item['pageURL'] ?? '', 'width' => $rendition['width'] ?? null,
                    'height' => $rendition['height'] ?? null, 'duration' => null,
                    'license_url' => 'https://pixabay.com/service/license-summary/',
                    'credit' => 'Video by ' . ($item['user'] ?? 'Unknown') . ' on Pixabay',
                ];
            }
        }
    } catch (Throwable $exception) {
        $errors[$source] = $exception->getMessage();
    }
}

fif_json(['query' => $query, 'page' => $page, 'per_page' => $perPage, 'photos' => $photos, 'totals' => $totals, 'errors' => $errors]);
