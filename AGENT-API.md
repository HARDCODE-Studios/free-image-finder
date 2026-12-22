# Free Image Finder API

Set `FIF_UNSPLASH_ACCESS_KEY`, `FIF_PEXELS_API_KEY`, and `FIF_PIXABAY_API_KEY` in `.env` or as environment variables. Openverse and Wikimedia Commons need no service key.

`GET /api/search.php?q=modern+office&sources=unsplash,pexels,openverse,wikimedia&media_type=photos&per_page=20` returns a normalized `photos` array. Every result includes `media_type`, a provider page, direct download URL, creator, licence URL, and ready-to-use `credit` text. Treat `credit` and `license_url` as metadata to retain alongside the downloaded file. Openverse and Wikimedia Commons results are restricted to CC0/public-domain material so credit is optional; retain the licence record anyway.

Set `media_type` to `photos` (default), `videos`, or `all`. Video results come from Pexels and Pixabay. Unsplash, Openverse, and Wikimedia Commons currently return photos only.

For Unsplash, request `download_tracking_url` before using `download_url`; it records the provider-required download event and redirects to the asset. Pexels and Pixabay results can use `download_url` directly.

Example:

```powershell
php cli/fif.php search --base-url http://localhost --query "solar panels on a roof" --sources pexels --media-type videos
php cli/fif.php download --url "https://videos.example/video.mp4" --out solar-panels.mp4
```

The CLI prints JSON so an agent can choose a result, download `download_url`, and store its `credit` beside the file.