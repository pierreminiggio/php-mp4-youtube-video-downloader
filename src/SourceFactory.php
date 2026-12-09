<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader;

use PierreMiniggio\GithubActionRunStarterAndArtifactDownloader\GithubActionRunStarterAndArtifactDownloaderFactory;
use PierreMiniggio\MP4YoutubeVideoDownloader\Http\CurlHttpClient;
use PierreMiniggio\MP4YoutubeVideoDownloader\Http\HttpClient;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\CobaltSource;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\CookieLocator;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\DownloadLinkSource;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\FileDownloadSource;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\InvidiousSource;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\PipedSource;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\ProcCommandRunner;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\YoutubeDownloaderSource;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\YtDlpDownloadSource;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\YtDlpSource;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\Yt1dGithubActionSource;

class SourceFactory
{
    /** Public instances come and go and are often blocked by YouTube: configure your own when you can. */
    public const DEFAULT_PIPED_INSTANCES = ['https://pipedapi.kavin.rocks'];
    public const DEFAULT_INVIDIOUS_INSTANCES = ['https://yewtu.be', 'https://inv.nadeko.net'];

    /**
     * Options (all optional) :
     *  - 'yt-dlp'             => false | ['binary' => '/path/to/yt-dlp', 'cookies' => '/path/cookies.txt', 'proxy' => 'http://host:port',
     *                            'js-runtimes' => 'deno:/usr/local/bin/deno', 'max-height' => 1080, 'args' => ['--extra', 'arg']]
     *                            (false disables both yt-dlp sources; without 'cookies', youtube-cookies.txt at the root
     *                            of your project is used when it exists)
     *  - 'yt-dlp-merge'       => false          disable the yt-dlp source that merges video + audio (720p-1080p, needs ffmpeg)
     *  - 'yt-dlp-link'        => false          disable the yt-dlp source returning one 360p link
     *  - 'youtube-downloader' => false          disable the athlon1600 library source
     *  - 'cobalt'             => ['instance' => 'https://...', 'apiKey' => '...']  (disabled unless an instance is given)
     *  - 'piped'              => false | ['instances' => ['https://...']]
     *  - 'invidious'          => false | ['instances' => ['https://...']]
     *
     * @return DownloadLinkSource[] In the order they will be tried (after the sources of makeFileSources())
     */
    public static function makeDefault(
        ?Repository $yt1dApiGithubRepository = null,
        array $options = [],
        ?HttpClient $http = null
    ): array {
        $http ??= new CurlHttpClient();
        $sources = [];

        if (($options['yt-dlp'] ?? true) !== false && ($options['yt-dlp-link'] ?? true) !== false) {
            $ytDlp = self::resolveYtDlpOptions($options);
            $sources[] = new YtDlpSource(
                new ProcCommandRunner(),
                $ytDlp['binary'] ?? 'yt-dlp',
                YtDlpSource::argumentsFromOptions($ytDlp)
            );
        }

        if (($options['youtube-downloader'] ?? true) !== false) {
            $sources[] = new YoutubeDownloaderSource();
        }

        if (! empty($options['cobalt']['instance'])) {
            $sources[] = new CobaltSource($http, $options['cobalt']['instance'], $options['cobalt']['apiKey'] ?? null);
        }

        if (($options['piped'] ?? true) !== false) {
            $sources[] = new PipedSource($http, $options['piped']['instances'] ?? self::DEFAULT_PIPED_INSTANCES);
        }

        if (($options['invidious'] ?? true) !== false) {
            $sources[] = new InvidiousSource($http, $options['invidious']['instances'] ?? self::DEFAULT_INVIDIOUS_INSTANCES);
        }

        if ($yt1dApiGithubRepository !== null) {
            $sources[] = new Yt1dGithubActionSource(
                (new GithubActionRunStarterAndArtifactDownloaderFactory())->make(),
                $yt1dApiGithubRepository
            );
        }

        return $sources;
    }

    /**
     * Sources that write the file themselves, tried before the link sources.
     *
     * @return FileDownloadSource[]
     */
    public static function makeFileSources(array $options = []): array
    {
        if (($options['yt-dlp'] ?? true) === false || ($options['yt-dlp-merge'] ?? true) === false) {
            return [];
        }

        $ytDlp = self::resolveYtDlpOptions($options);

        return [new YtDlpDownloadSource(
            new ProcCommandRunner(1800),
            $ytDlp['binary'] ?? 'yt-dlp',
            YtDlpSource::argumentsFromOptions($ytDlp),
            (int) ($ytDlp['max-height'] ?? 1080)
        )];
    }

    /**
     * The yt-dlp options, with the cookie file of the project root added when none is configured.
     */
    public static function resolveYtDlpOptions(array $options, ?string $projectRoot = null): array
    {
        $ytDlp = is_array($options['yt-dlp'] ?? null) ? $options['yt-dlp'] : [];
        $cookies = CookieLocator::find($ytDlp['cookies'] ?? null, $projectRoot ?? self::detectProjectRoot());

        if ($cookies !== null) {
            $ytDlp['cookies'] = $cookies;
        }

        return $ytDlp;
    }

    /** Root of the project that uses this package (where composer.json and vendor/ are) */
    private static function detectProjectRoot(): ?string
    {
        if (! class_exists(\Composer\InstalledVersions::class)) {
            return null;
        }

        $path = \Composer\InstalledVersions::getRootPackage()['install_path'] ?? null;
        $real = $path !== null ? realpath($path) : false;

        return $real !== false ? $real : null;
    }
}
