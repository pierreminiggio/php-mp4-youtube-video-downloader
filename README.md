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

| # | Source | Quality | Needs |
|---|---|---|---|
| 1 | `yt-dlp-merge` | up to 1080p (`max-height`) | [yt-dlp](https://github.com/yt-dlp/yt-dlp) + `ffmpeg`. Downloads the video and audio streams and merges them itself |
| 2 | `yt-dlp` | 360p (single file with sound) | yt-dlp. Fallback when `ffmpeg` is missing |
| 3 | `youtube-downloader` | up to 720p when YouTube still gives combined files | athlon1600/youtube-downloader (installed by composer) |
| 4 | `cobalt` | depends on the instance | a [cobalt](https://github.com/imputnet/cobalt) instance you host (disabled by default) |
| 5 | `piped` | depends on the instance | public or self-hosted [Piped](https://github.com/TeamPiped/Piped) API instances |
| 6 | `invidious` | depends on the instance | public or self-hosted [Invidious](https://github.com/iv-org/invidious) instances |
| 7 | `yt1d` | depends | a fork of [yt-dlp-api](https://github.com/pierreminiggio/yt1d-api) with a GitHub token (pass a `Repository`) |

Public Piped / Invidious instances are frequently blocked by YouTube: configure your own for reliability.

If you can't accept a 360p result, disable the low quality fallback with `'yt-dlp-link' => false`.

## Making yt-dlp work on a server

YouTube blocks most server IPs. Three things are needed, in this order of appearance:

1. **A recent yt-dlp.** Install the standalone binary (no Python needed) :
   `sudo curl -L https://github.com/yt-dlp/yt-dlp/releases/latest/download/yt-dlp_linux -o /usr/local/bin/yt-dlp && sudo chmod a+rx /usr/local/bin/yt-dlp`
2. **A JavaScript runtime**, to solve YouTube's challenges ([EJS wiki](https://github.com/yt-dlp/yt-dlp/wiki/EJS)).
   Deno 2.3+ is the recommended one. Under cron, give its full path with the `js-runtimes` option.
3. **Cookies**, against "Sign in to confirm you're not a bot"
   ([how to export them](https://github.com/yt-dlp/yt-dlp/wiki/FAQ#how-do-i-pass-cookies-to-yt-dlp)).
   Use a throwaway Google account. The file is a login: keep it out of git (`chmod 600`).
   yt-dlp rewrites the file when it runs, so it must be writable by the user running your job.
4. **ffmpeg** (`apt install ffmpeg`) for the `yt-dlp-merge` source.

### Cookie file

Without a `cookies` option, the package uses `youtube-cookies.txt` **at the root of the project that uses it**
(next to its `composer.json` and `vendor/`), when it exists and is not empty. Add it to that project's `.gitignore`.
Don't put it inside `vendor/` : `composer update` would delete it. An explicit `cookies` option (or
`MP4YT_YTDLP_COOKIES` for the CLI) always wins.

## Configuration

Everything is passed as the 4th argument of `Downloader` :

```php
use PierreMiniggio\MP4YoutubeVideoDownloader\Downloader;
use PierreMiniggio\MP4YoutubeVideoDownloader\Repository;

$downloader = new Downloader(
    null,                                   // Repository of your yt1d-api fork (enables yt1d), or null
    null,
    null,
    [
        'yt-dlp' => [
            'binary' => '/usr/local/bin/yt-dlp',
            'js-runtimes' => 'deno:/usr/local/bin/deno',   // needed under cron
            'cookies' => '/var/www/cron/youtube-cookies.txt', // optional, see "Cookie file"
            'proxy' => 'http://user:pass@host:port',       // optional
            'max-height' => 1080,                          // yt-dlp-merge, default 1080
            'args' => ['--sleep-requests', '2'],           // any other yt-dlp argument
        ],
        // 'yt-dlp-link' => false,        // forbid the 360p fallback
        // 'yt-dlp-merge' => false,       // no ffmpeg on this server
        // 'youtube-downloader' => false,
        'cobalt' => ['instance' => 'https://cobalt.example.com', 'apiKey' => '...'],
        'piped' => ['instances' => ['https://pipedapi.example.com']],
        'invidious' => ['instances' => ['https://invidious.example.com']],
    ]
);

$downloader->download('https://www.youtube.com/watch?v=KIK3azN4w34', __DIR__ . '/video.mp4');
```

## Command line (testing and debugging)

Tries each source separately and prints its result, duration and error:

```
vendor/bin/mp4-youtube-download 'https://www.youtube.com/watch?v=KIK3azN4w34'
vendor/bin/mp4-youtube-download KIK3azN4w34 --all -v          # every source, with stack traces
vendor/bin/mp4-youtube-download KIK3azN4w34 --only=youtube-downloader -v
vendor/bin/mp4-youtube-download KIK3azN4w34 --out=/tmp/video.mp4   # download the file (the yt-dlp-merge source needs --out)
vendor/bin/mp4-youtube-download --list-sources
vendor/bin/mp4-youtube-download --help
```

Example output :

```
[youtube-downloader] FAIL (223 ms) YouTube\Exception\YouTubeException: Page failed to load. HTTP error: ...
[yt-dlp] OK (1840 ms) https://rr1---sn-xxx.googlevideo.com/videoplayback?...
```

Sources are configured with `--yt-dlp-binary`, `--cobalt-instance`, `--cobalt-key`, `--piped`, `--invidious` and
`--yt1d=TOKEN:OWNER:REPO`. yt-dlp also accepts `--yt-dlp-cookies`, `--yt-dlp-proxy`, `--yt-dlp-js-runtimes`,
`--yt-dlp-max-height` and repeatable `--yt-dlp-arg`.
Secrets can come from the environment instead (`MP4YT_COBALT_INSTANCE`, `MP4YT_COBALT_KEY`, `MP4YT_YT1D`,
`MP4YT_YTDLP_COOKIES`, `MP4YT_YTDLP_PROXY`). Exit code: 0 success, 1 no source worked, 2 usage error.

## Tests

```
composer install
vendor/bin/phpunit
```
