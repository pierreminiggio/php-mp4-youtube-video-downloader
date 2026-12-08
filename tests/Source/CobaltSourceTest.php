<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Tests\Source;

use Exception;
use PHPUnit\Framework\TestCase;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\CobaltSource;
use PierreMiniggio\MP4YoutubeVideoDownloader\Tests\Fakes\FakeHttpClient;

class CobaltSourceTest extends TestCase
{
    public function testPostsTheVideoUrlAndReturnsTheTunnelUrl(): void
    {
        $http = (new FakeHttpClient())->respond('https://cobalt.example', 200, json_encode([
            'status' => 'tunnel', 'url' => 'https://cobalt.example/tunnel?id=1', 'filename' => 'a.mp4',
        ]));
        $source = new CobaltSource($http, 'https://cobalt.example/');

        $this->assertSame('https://cobalt.example/tunnel?id=1', $source->find('https://www.youtube.com/watch?v=KIK3azN4w34'));

        $request = $http->requests[0];
        $this->assertSame('POST', $request['method']);
        $this->assertSame('https://cobalt.example/', $request['url']);
        $this->assertContains('Accept: application/json', $request['headers']);
        $this->assertContains('Content-Type: application/json', $request['headers']);

        $body = json_decode($request['body'], true);
        $this->assertSame('https://www.youtube.com/watch?v=KIK3azN4w34', $body['url']);
        $this->assertSame('h264', $body['youtubeVideoCodec']);
        $this->assertSame('auto', $body['downloadMode']);
    }

    public function testSendsTheApiKeyWhenConfigured(): void
    {
        $http = (new FakeHttpClient())->respond('https://cobalt.example', 200, json_encode(['status' => 'redirect', 'url' => 'https://r']));
        $source = new CobaltSource($http, 'https://cobalt.example', 'secret');

        $this->assertSame('https://r', $source->find('KIK3azN4w34'));
        $this->assertContains('Authorization: Api-Key secret', $http->requests[0]['headers']);
    }

    public function testPicksTheFirstVideoOfAPicker(): void
    {
        $http = (new FakeHttpClient())->respond('https://cobalt.example', 200, json_encode([
            'status' => 'picker',
            'picker' => [['type' => 'photo', 'url' => 'https://p/photo'], ['type' => 'video', 'url' => 'https://p/video']],
        ]));

        $this->assertSame('https://p/video', (new CobaltSource($http, 'https://cobalt.example'))->find('KIK3azN4w34'));
    }

    public function testThrowsWithTheCobaltErrorCode(): void
    {
        $http = (new FakeHttpClient())->respond('https://cobalt.example', 400, json_encode([
            'status' => 'error', 'error' => ['code' => 'error.api.auth.jwt.missing'],
        ]));

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('error.api.auth.jwt.missing');
        (new CobaltSource($http, 'https://cobalt.example'))->find('KIK3azN4w34');
    }

    public function testThrowsOnLocalProcessing(): void
    {
        $http = (new FakeHttpClient())->respond('https://cobalt.example', 200, json_encode(['status' => 'local-processing']));

        $this->expectException(Exception::class);
        (new CobaltSource($http, 'https://cobalt.example'))->find('KIK3azN4w34');
    }
}
