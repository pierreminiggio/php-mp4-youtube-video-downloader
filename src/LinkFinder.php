<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader;

interface LinkFinder
{
    /**
     * Lazily yields candidate download links, best source first.
     *
     * @return iterable<string>
     */
    public function findAll(string $youtubeLink): iterable;

    /**
     * @return string[] "source: message" for every source that failed so far
     */
    public function getErrors(): array;
}
