<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Tests\Source;

use Exception;
use PHPUnit\Framework\TestCase;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\YoutubeDownloaderSource;
use YouTube\DownloadOptions;
use YouTube\Exception\VideoNotFoundException;
use YouTube\Models\StreamFormat;
use YouTube\YouTubeDownloader;

class YoutubeDownloaderSourceTest extends TestCase
{
    private function format(array $data): StreamFormat
    {
        return new StreamFormat($data);
    }

    private function downloaderReturning(array $formats): YouTubeDownloader
    {
        return new class($formats) extends YouTubeDownloader {
            public function __construct(private array $formats)
            {
                parent::__construct();
            }

            public function getDownloadLinks(string $video_id, array $extra = []): DownloadOptions
            {
                return new DownloadOptions($this->formats);
            }
        };
    }

    public function testPicksTheTallestCombinedMp4(): void
    {
        $source = new YoutubeDownloaderSource($this->downloaderReturning([
            $this->format(['mimeType' => 'video/mp4; codecs="avc1"', 'audioQuality' => 'AUDIO_QUALITY_LOW', 'height' => 360, 'url' => 'https://v/360']),
            $this->format(['mimeType' => 'video/mp4; codecs="avc1"', 'audioQuality' => 'AUDIO_QUALITY_MEDIUM', 'height' => 720, 'url' => 'https://v/720']),
            // video only : must be ignored even if taller
            $this->format(['mimeType' => 'video/mp4; codecs="avc1"', 'height' => 1080, 'url' => 'https://v/1080-no-audio']),
            // webm : must be ignored
            $this->format(['mimeType' => 'video/webm; codecs="vp9"', 'audioQuality' => 'AUDIO_QUALITY_MEDIUM', 'height' => 1080, 'url' => 'https://v/webm']),
        ]));

        $this->assertSame('https://v/720', $source->find('https://www.youtube.com/watch?v=KIK3azN4w34'));
    }

    public function testFallsBackToTheQualityLabelWhenHeightIsMissing(): void
    {
        $source = new YoutubeDownloaderSource($this->downloaderReturning([
            $this->format(['mimeType' => 'video/mp4', 'audioQuality' => 'x', 'qualityLabel' => '360p', 'url' => 'https://v/360']),
            $this->format(['mimeType' => 'video/mp4', 'audioQuality' => 'x', 'qualityLabel' => '720p60', 'url' => 'https://v/720']),
        ]));

        $this->assertSame('https://v/720', $source->find('KIK3azN4w34'));
    }

    public function testIgnoresFormatsWithoutAUrl(): void
    {
        $source = new YoutubeDownloaderSource($this->downloaderReturning([
            $this->format(['mimeType' => 'video/mp4', 'audioQuality' => 'x', 'height' => 720, 'signatureCipher' => 's=abc']),
            $this->format(['mimeType' => 'video/mp4', 'audioQuality' => 'x', 'height' => 360, 'url' => 'https://v/360']),
        ]));

        $this->assertSame('https://v/360', $source->find('KIK3azN4w34'));
    }

    public function testThrowsWhenNoCombinedMp4Exists(): void
    {
        $source = new YoutubeDownloaderSource($this->downloaderReturning([
            $this->format(['mimeType' => 'audio/mp4', 'audioQuality' => 'x', 'url' => 'https://a']),
        ]));

        $this->expectException(Exception::class);
        $source->find('KIK3azN4w34');
    }

    public function testNameIsStable(): void
    {
        $this->assertSame('youtube-downloader', (new YoutubeDownloaderSource($this->downloaderReturning([])))->getName());
    }

    public function testVideoNotFoundIsExplainedAsAnEmptyPageFromYoutube(): void
    {
        $yt = new class extends YouTubeDownloader {
            public function getDownloadLinks(string $video_id, array $extra = []): DownloadOptions
            {
                throw new VideoNotFoundException();
            }
        };

        try {
            (new YoutubeDownloaderSource($yt))->find('KIK3azN4w34');
            $this->fail('An exception was expected');
        } catch (Exception $e) {
            $this->assertStringContainsString('empty page', $e->getMessage());
            $this->assertStringContainsString('blocking', $e->getMessage());
        }
    }
}
