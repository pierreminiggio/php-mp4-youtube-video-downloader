<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader;

use PierreMiniggio\GithubActionRunStarterAndArtifactDownloader\GithubActionRunStarterAndArtifactDownloaderFactory;
use PierreMiniggio\MP4YoutubeVideoDownloader\Http\CurlHttpClient;
use PierreMiniggio\MP4YoutubeVideoDownloader\Http\HttpClient;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\CobaltSource;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\DownloadLinkSource;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\InvidiousSource;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\PipedSource;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\ProcCommandRunner;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\YoutubeDownloaderSource;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\YtDlpSource;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\Yt1dGithubActionSource;

class SourceFactory
{
    /** Public instances come and go and are often blocked by YouTube: configure your own when you can. */
    public const DEFAULT_PIPED_INSTANCES = ['https://pipedapi.kavin.rocks'];
    public const DEFAULT_INVIDIOUS_INSTANCES = ['https://yewtu.be', 'https://inv.nadeko.net'];

    /**
     * Options (all optional) :
     *  - 'youtube-downloader' => false          disable the athlon1600 library source
     *  - 'yt-dlp'             => false | ['binary' => '/path/to/yt-dlp', 'cookies' => '/path/cookies.txt', 'proxy' => 'http://host:port', 'args' => ['--extra', 'arg']]
     *  - 'cobalt'             => ['instance' => 'https://...', 'apiKey' => '...']  (disabled unless an instance is given)
     *  - 'piped'              => false | ['instances' => ['https://...']]
     *  - 'invidious'          => false | ['instances' => ['https://...']]
     *
     * @return DownloadLinkSource[] In the order they will be tried
     */
    public static function makeDefault(
        ?Repository $yt1dApiGithubRepository = null,
        array $options = [],
        ?HttpClient $http = null
    ): array {
        $http ??= new CurlHttpClient();
        $sources = [];

        if (($options['youtube-downloader'] ?? true) !== false) {
            $sources[] = new YoutubeDownloaderSource();
        }

        if (($options['yt-dlp'] ?? true) !== false) {
            $sources[] = new YtDlpSource(
                new ProcCommandRunner(),
                $options['yt-dlp']['binary'] ?? 'yt-dlp',
                YtDlpSource::argumentsFromOptions(is_array($options['yt-dlp'] ?? null) ? $options['yt-dlp'] : [])
            );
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
}
