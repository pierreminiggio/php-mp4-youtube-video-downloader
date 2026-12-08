<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Tests\Fakes;

use Exception;
use PierreMiniggio\MP4YoutubeVideoDownloader\Http\HttpClient;
use PierreMiniggio\MP4YoutubeVideoDownloader\Http\HttpResponse;

/**
 * Answers with the response registered for the first matching URL prefix, records every request.
 */
class FakeHttpClient implements HttpClient
{
    /** @var array<string, HttpResponse> */
    private array $responses = [];

    /** @var array<int, array{method: string, url: string, headers: array, body: ?string}> */
    public array $requests = [];

    public function respond(string $urlPrefix, int $status, string $body): self
    {
        $this->responses[$urlPrefix] = new HttpResponse($status, $body);

        return $this;
    }

    public function request(string $method, string $url, array $headers = [], ?string $body = null): HttpResponse
    {
        $this->requests[] = ['method' => $method, 'url' => $url, 'headers' => $headers, 'body' => $body];

        foreach ($this->responses as $prefix => $response) {
            if (strpos($url, $prefix) === 0) {
                return $response;
            }
        }

        throw new Exception('Connection failed: ' . $url);
    }
}
