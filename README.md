# php-mp4-youtube-video-downloader

Downloads a YouTube video as an mp4 file, trying several sources one after the other until one works.

Install using composer :
```
composer require pierreminiggio/mp4-youtube-video-downloader
```

```php

use PierreMiniggio\MP4YoutubeVideoDownloader\Downloader;

$downloader = new Downloader();
$downloader->download(
    'https://www.youtube.com/watch?v=KIK3azN4w34',
    __DIR__ . DIRECTORY_SEPARATOR . 'video.mp4'
);

```

## Sources

Tried in this order. A source that fails (or whose link can't be downloaded, e.g. HTTP 403) is skipped
and the next one is tried.

| Source | Needs |
|---|---|
| `youtube-downloader` | athlon1600/youtube-downloader (installed by composer) |
| `yt-dlp` | the [yt-dlp](https://github.com/yt-dlp/yt-dlp) binary in the PATH (recommended: most reliable) |
| `cobalt` | a [cobalt](https://github.com/imputnet/cobalt) instance you host / may use (disabled by default) |
| `piped` | public or self-hosted [Piped](https://github.com/TeamPiped/Piped) API instances |
| `invidious` | public or self-hosted [Invidious](https://github.com/iv-org/invidious) instances |
| `yt1d` | a fork of [yt1d-api](https://github.com/pierreminiggio/yt1d-api) with a GitHub token (pass a `Repository`) |

Public Piped / Invidious instances are frequently blocked by YouTube: configure your own for reliability.

```php
use PierreMiniggio\MP4YoutubeVideoDownloader\Repository;

$downloader = new Downloader(
    new Repository('github-token', 'owner', 'yt1d-api'), // optional, enables yt1d
    null,
    null,
    [
        'yt-dlp' => ['binary' => '/usr/local/bin/yt-dlp'],
        'cobalt' => ['instance' => 'https://cobalt.example.com', 'apiKey' => '...'],
        'piped' => ['instances' => ['https://pipedapi.example.com']],
        'invidious' => ['instances' => ['https://invidious.example.com']],
        // 'youtube-downloader' => false, // any source can be disabled with false
    ]
);
```

## Tests

```
composer install
vendor/bin/phpunit
```
