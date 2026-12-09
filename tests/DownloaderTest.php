<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Tests;

use Exception;
use PHPUnit\Framework\TestCase;
use PierreMiniggio\MP4YoutubeVideoDownloader\BestDownloadLinkFinder;
use PierreMiniggio\MP4YoutubeVideoDownloader\Downloader;
use PierreMiniggio\MP4YoutubeVideoDownloader\FileFetcher;
use PierreMiniggio\MP4YoutubeVideoDownloader\Tests\Fakes\FakeFileSource;
use PierreMiniggio\MP4YoutubeVideoDownloader\Tests\Fakes\FakeSource;

class DownloaderTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'mp4dl_' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        $this->removeDir($this->dir);
    }

    private function removeDir(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }

        foreach (scandir($dir) as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $path = $dir . DIRECTORY_SEPARATOR . $entry;
            is_dir($path) ? $this->removeDir($path) : unlink($path);
        }

        rmdir($dir);
    }

    private function fetcher(array $failingUrls = []): FileFetcher
    {
        return new class($failingUrls) implements FileFetcher {
            public array $fetched = [];

            public function __construct(private array $failingUrls)
            {
            }

            public function fetch(string $url, string $saveTo): void
            {
                $this->fetched[] = $url;

                if (in_array($url, $this->failingUrls, true)) {
                    throw new Exception('Status Code: 403');
                }

                file_put_contents($saveTo, 'video from ' . $url);
            }
        };
    }

    public function testDownloadsFromTheFirstLinkThatWorks(): void
    {
        $fetcher = $this->fetcher(['https://a']);
        $finder = new BestDownloadLinkFinder([new FakeSource('a', 'https://a'), new FakeSource('b', 'https://b'), new FakeSource('c', 'https://c')]);
        $target = $this->dir . DIRECTORY_SEPARATOR . 'video.mp4';

        (new Downloader(null, $finder, $fetcher))->download('KIK3azN4w34', $target);

        $this->assertSame(['https://a', 'https://b'], $fetcher->fetched);
        $this->assertSame('video from https://b', file_get_contents($target));
    }

    public function testCreatesMissingFolders(): void
    {
        $finder = new BestDownloadLinkFinder([new FakeSource('a', 'https://a')]);
        $target = $this->dir . DIRECTORY_SEPARATOR . 'deep' . DIRECTORY_SEPARATOR . 'er' . DIRECTORY_SEPARATOR . 'video.mp4';

        (new Downloader(null, $finder, $this->fetcher()))->download('KIK3azN4w34', $target);

        $this->assertFileExists($target);
    }

    public function testThrowsWithDownloadAndSourceErrorsWhenEverythingFails(): void
    {
        $finder = new BestDownloadLinkFinder([new FakeSource('a', 'https://a'), new FakeSource('b', null, 'boom')]);
        $target = $this->dir . DIRECTORY_SEPARATOR . 'video.mp4';

        try {
            (new Downloader(null, $finder, $this->fetcher(['https://a'])))->download('KIK3azN4w34', $target);
            $this->fail('An exception was expected');
        } catch (Exception $e) {
            $this->assertStringContainsString('https://a', $e->getMessage());
            $this->assertStringContainsString('403', $e->getMessage());
            $this->assertStringContainsString('b: boom', $e->getMessage());
        }
    }

    public function testThrowsWhenNoSourceFoundAnyLink(): void
    {
        $finder = new BestDownloadLinkFinder([new FakeSource('a', null, 'boom')]);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('a: boom');
        (new Downloader(null, $finder, $this->fetcher()))->download('KIK3azN4w34', $this->dir . DIRECTORY_SEPARATOR . 'v.mp4');
    }

    public function testFileSourcesAreTriedBeforeTheLinkSources(): void
    {
        $fetcher = $this->fetcher();
        $finder = new BestDownloadLinkFinder([new FakeSource('a', 'https://a')]);
        $target = $this->dir . DIRECTORY_SEPARATOR . 'video.mp4';

        (new Downloader(null, $finder, $fetcher, [], [new FakeFileSource('merge')]))->download('KIK3azN4w34', $target);

        $this->assertSame('merged by merge', file_get_contents($target));
        $this->assertSame([], $fetcher->fetched);
    }

    public function testFallsBackToTheLinkSourcesWhenAFileSourceFails(): void
    {
        $fetcher = $this->fetcher();
        $finder = new BestDownloadLinkFinder([new FakeSource('a', 'https://a')]);
        $target = $this->dir . DIRECTORY_SEPARATOR . 'video.mp4';

        (new Downloader(null, $finder, $fetcher, [], [new FakeFileSource('merge', 'ffmpeg not found')]))->download('KIK3azN4w34', $target);

        $this->assertSame(['https://a'], $fetcher->fetched);
        $this->assertSame('video from https://a', file_get_contents($target));
    }

    public function testTheErrorListsFileSourceFailuresToo(): void
    {
        $finder = new BestDownloadLinkFinder([new FakeSource('a', null, 'boom')]);

        try {
            (new Downloader(null, $finder, $this->fetcher(), [], [new FakeFileSource('merge', 'ffmpeg not found')]))
                ->download('KIK3azN4w34', $this->dir . DIRECTORY_SEPARATOR . 'v.mp4');
            $this->fail('An exception was expected');
        } catch (Exception $e) {
            $this->assertStringContainsString('merge: ffmpeg not found', $e->getMessage());
            $this->assertStringContainsString('a: boom', $e->getMessage());
        }
    }
}
