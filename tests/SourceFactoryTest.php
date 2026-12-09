<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Tests;

use PHPUnit\Framework\TestCase;
use PierreMiniggio\MP4YoutubeVideoDownloader\Repository;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\DownloadLinkSource;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\FileDownloadSource;
use PierreMiniggio\MP4YoutubeVideoDownloader\SourceFactory;
use PierreMiniggio\MP4YoutubeVideoDownloader\Tests\Fakes\FakeHttpClient;

class SourceFactoryTest extends TestCase
{
    private function names(array $sources): array
    {
        return array_map(fn (DownloadLinkSource $source): string => $source->getName(), $sources);
    }

    public function testDefaultSourcesWithoutOptionalConfiguration(): void
    {
        $sources = SourceFactory::makeDefault(null, [], new FakeHttpClient());

        $this->assertSame(['yt-dlp', 'youtube-downloader', 'piped', 'invidious'], $this->names($sources));
    }

    public function testCobaltIsEnabledOnlyWhenAnInstanceIsConfigured(): void
    {
        $sources = SourceFactory::makeDefault(null, ['cobalt' => ['instance' => 'https://cobalt.example']], new FakeHttpClient());

        $this->assertSame(['yt-dlp', 'youtube-downloader', 'cobalt', 'piped', 'invidious'], $this->names($sources));
    }

    public function testYt1dIsLastAndOnlyWhenARepositoryIsGiven(): void
    {
        $sources = SourceFactory::makeDefault(new Repository('token', 'owner', 'repo'), [], new FakeHttpClient());

        $this->assertSame('yt1d', $this->names($sources)[count($sources) - 1]);
    }

    public function testSourcesCanBeDisabled(): void
    {
        $sources = SourceFactory::makeDefault(null, ['yt-dlp' => false, 'piped' => false, 'invidious' => false], new FakeHttpClient());

        $this->assertSame(['youtube-downloader'], $this->names($sources));
    }

    public function testFileSourcesContainTheYtDlpMergeSourceByDefault(): void
    {
        $names = array_map(fn (FileDownloadSource $source): string => $source->getName(), SourceFactory::makeFileSources([]));

        $this->assertSame(['yt-dlp-merge'], $names);
    }

    public function testFileSourcesCanBeDisabled(): void
    {
        $this->assertSame([], SourceFactory::makeFileSources(['yt-dlp' => false]));
        $this->assertSame([], SourceFactory::makeFileSources(['yt-dlp-merge' => false]));
    }

    public function testTheLowQualityYtDlpLinkSourceCanBeDisabledAlone(): void
    {
        $sources = SourceFactory::makeDefault(null, ['yt-dlp-link' => false, 'piped' => false, 'invidious' => false], new FakeHttpClient());

        $this->assertSame(['youtube-downloader'], $this->names($sources));
        $this->assertSame(1, count(SourceFactory::makeFileSources(['yt-dlp-link' => false])));
    }

    public function testYtDlpOptionsGetTheCookiesOfTheProjectRoot(): void
    {
        $root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'factory_' . bin2hex(random_bytes(4));
        mkdir($root);
        file_put_contents($root . '/youtube-cookies.txt', 'x');

        $resolved = SourceFactory::resolveYtDlpOptions(['yt-dlp' => ['binary' => '/b']], $root);
        $explicit = SourceFactory::resolveYtDlpOptions(['yt-dlp' => ['cookies' => '/mine.txt']], $root);

        unlink($root . '/youtube-cookies.txt');
        rmdir($root);

        $this->assertSame(['binary' => '/b', 'cookies' => $root . '/youtube-cookies.txt'], $resolved);
        $this->assertSame('/mine.txt', $explicit['cookies']);
    }
}
