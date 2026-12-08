<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader;

use Exception;

interface FileFetcher
{
    /**
     * @throws Exception When the file could not be fully downloaded (partial file must be removed)
     */
    public function fetch(string $url, string $saveTo): void;
}
