<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Http;

use Exception;

interface HttpClient
{
    /**
     * @param string[] $headers Raw header lines, e.g. "Accept: application/json"
     *
     * @throws Exception When the request could not be performed at all
     */
    public function request(string $method, string $url, array $headers = [], ?string $body = null): HttpResponse;
}
