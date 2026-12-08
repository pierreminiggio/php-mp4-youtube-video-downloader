<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Tests\Source;

use Exception;
use PHPUnit\Framework\TestCase;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\InvidiousSource;
use PierreMiniggio\MP4YoutubeVideoDownloader\Tests\Fakes\FakeHttpClient;

class InvidiousSourceTest extends TestCase
{
    public function testReturnsTheBestMp4FormatStream(): void
    {
        $http = (new FakeHttpClient())->respond('https://inv.one/api/v1/videos/KIK3azN4w34', 200, json_encode([
            'formatStreams' => [
                ['url' => 'https://i/360', 'container' => 'mp4', 'type' => 'video/mp4; codecs="avc1"', 'resolution' => '360p'],
                ['url' => 'https://i/720', 'container' => 'mp4', 'type' => 'video/mp4; codecs="avc1"', 'resolution' => '720p'],
                ['url' => 'https://i/webm', 'container' => 'webm', 'type' => 'video/webm', 'resolution' => '1080p'],
            ],
        ]));
        $source = new InvidiousSource($http, ['https://inv.one']);

        $this->assertSame('https://i/720', $source->find('https://youtu.be/KIK3azN4w34'));
        $this->assertStringContainsString('local=true', $http->requests[0]['url']);
    }

    public function testResolvesRelativeUrlsAgainstTheInstance(): void
    {
        $http = (new FakeHttpClient())->respond('https://inv.one/api/v1/videos/', 200, json_encode([
            'formatStreams' => [
                ['url' => '/latest_version?id=KIK3azN4w34&itag=22', 'container' => 'mp4', 'type' => 'video/mp4', 'resolution' => '720p'],
            ],
        ]));
        $source = new InvidiousSource($http, ['https://inv.one/']);

        $this->assertSame('https://inv.one/latest_version?id=KIK3azN4w34&itag=22', $source->find('KIK3azN4w34'));
    }

    public function testFallsBackToTheNextInstance(): void
    {
        $http = (new FakeHttpClient())
            ->respond('https://bad.example/', 404, '{"error":"nope"}')
            ->respond('https://inv.two/api/v1/videos/', 200, json_encode([
                'formatStreams' => [['url' => 'https://i/360', 'container' => 'mp4', 'type' => 'video/mp4', 'resolution' => '360p']],
            ]));
        $source = new InvidiousSource($http, ['https://bad.example', 'https://inv.two']);

        $this->assertSame('https://i/360', $source->find('KIK3azN4w34'));
    }

    public function testThrowsWhenNothingIsUsable(): void
    {
        $http = (new FakeHttpClient())->respond('https://inv.one/', 200, json_encode(['formatStreams' => []]));
        $source = new InvidiousSource($http, ['https://inv.one']);

        $this->expectException(Exception::class);
        $source->find('KIK3azN4w34');
    }
}
