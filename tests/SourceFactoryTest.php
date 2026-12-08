<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Tests;

use PHPUnit\Framework\TestCase;
use PierreMiniggio\MP4YoutubeVideoDownloader\Repository;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\DownloadLinkSource;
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

        $this->assertSame(['youtube-downloader', 'yt-dlp', 'piped', 'invidious'], $this->names($sources));
    }

    public function testCobaltIsEnabledOnlyWhenAnInstanceIsConfigured(): void
    {
        $sources = SourceFactory::makeDefault(null, ['cobalt' => ['instance' => 'https://cobalt.example']], new FakeHttpClient());

        $this->assertSame(['youtube-downloader', 'yt-dlp', 'cobalt', 'piped', 'invidious'], $this->names($sources));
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
}
