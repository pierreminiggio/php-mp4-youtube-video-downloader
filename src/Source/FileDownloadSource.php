<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Source;

use Exception;

/**
 * A source that writes the video file itself (instead of giving a link to download),
 * which allows to merge separate video and audio streams.
 */
interface FileDownloadSource
{
    public function getName(): string;

    /**
     * @throws Exception When the file could not be produced (nothing must be left at $saveTo)
     */
    public function download(string $youtubeLink, string $saveTo): void;
}
