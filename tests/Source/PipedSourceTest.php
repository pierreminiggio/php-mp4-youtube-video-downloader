<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Tests\Source;

use Exception;
use PHPUnit\Framework\TestCase;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\PipedSource;
use PierreMiniggio\MP4YoutubeVideoDownloader\Tests\Fakes\FakeHttpClient;

class PipedSourceTest extends TestCase
{
    private function streams(): string
    {
        return json_encode(['videoStreams' => [
            ['url' => 'https://p/1080-video-only', 'format' => 'MPEG_4', 'mimeType' => 'video/mp4', 'videoOnly' => true, 'quality' => '1080p', 'height' => 1080],
            ['url' => 'https://p/360', 'format' => 'MPEG_4', 'mimeType' => 'video/mp4', 'videoOnly' => false, 'quality' => '360p', 'height' => 360],
            ['url' => 'https://p/720', 'format' => 'MPEG_4', 'mimeType' => 'video/mp4', 'videoOnly' => false, 'quality' => '720p', 'height' => 720],
            ['url' => 'https://p/webm', 'format' => 'WEBM', 'mimeType' => 'video/webm', 'videoOnly' => false, 'quality' => '1080p', 'height' => 1080],
        ]]);
    }

    public function testReturnsTheBestCombinedMp4Stream(): void
    {
        $http = (new FakeHttpClient())->respond('https://piped.one/streams/KIK3azN4w34', 200, $this->streams());
        $source = new PipedSource($http, ['https://piped.one']);

        $this->assertSame('https://p/720', $source->find('https://www.youtube.com/watch?v=KIK3azN4w34'));
        $this->assertSame('GET', $http->requests[0]['method']);
    }

    public function testFallsBackToTheNextInstance(): void
    {
        $http = (new FakeHttpClient())
            ->respond('https://down.example/', 500, 'oops')
            ->respond('https://piped.two/streams/KIK3azN4w34', 200, $this->streams());
        $source = new PipedSource($http, ['https://down.example', 'https://piped.two/']);

        $this->assertSame('https://p/720', $source->find('KIK3azN4w34'));
        $this->assertCount(2, $http->requests);
    }

    public function testThrowsWhenEveryInstanceFails(): void
    {
        $http = (new FakeHttpClient())->respond('https://down.example/', 503, '');
        $source = new PipedSource($http, ['https://down.example', 'https://unreachable.example']);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('down.example');
        $source->find('KIK3azN4w34');
    }

    public function testThrowsWhenNoCombinedMp4Stream(): void
    {
        $http = (new FakeHttpClient())->respond('https://piped.one/', 200, json_encode(['videoStreams' => []]));
        $source = new PipedSource($http, ['https://piped.one']);

        $this->expectException(Exception::class);
        $source->find('KIK3azN4w34');
    }

    public function testThrowsOnInvalidVideoLink(): void
    {
        $source = new PipedSource(new FakeHttpClient(), ['https://piped.one']);

        $this->expectException(Exception::class);
        $source->find('https://example.com');
    }
}
