<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Source;

use Exception;

interface DownloadLinkSource
{
    public function getName(): string;

    /**
     * @throws Exception When this source can't provide a link
     */
    public function find(string $youtubeLink): string;
}
