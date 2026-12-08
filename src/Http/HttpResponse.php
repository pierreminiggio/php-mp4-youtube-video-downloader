<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Http;

class HttpResponse
{
    public function __construct(public int $status, public string $body)
    {
    }
}
